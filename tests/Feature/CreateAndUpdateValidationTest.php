<?php

namespace Tests\Feature;

use App\Concerns\ValidatesTenantForms;
use App\Enums\CompanyRole;
use App\Livewire\Roles\FormModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class CreateAndUpdateValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_update_mode_helpers_switch_requirements_cleanly(): void
    {
        $component = new class extends Component
        {
            use ValidatesTenantForms;

            #[Locked]
            public ?int $recordId = null;

            public string $name = '';

            public string $initial_pin = '';

            public string $update_reason = '';

            /**
             * @return array<string, mixed>
             */
            protected function rules(): array
            {
                return $this->mergeModeRules(
                    $this->recordId,
                    shared: [
                        'name' => $this->shortTextRules(),
                    ],
                    createOnly: [
                        'initial_pin' => [$this->requiredOnCreate($this->recordId), 'string', 'size:4'],
                        'update_reason' => ['nullable', 'string'],
                    ],
                    updateOnly: [
                        'initial_pin' => [$this->requiredOnCreate($this->recordId), 'string', 'size:4'],
                        'update_reason' => ['required', 'string', 'min:5'],
                    ],
                );
            }

            public function open(?int $id = null): void
            {
                if ($this->beginFormValidation($id, ['recordId', 'name', 'initial_pin', 'update_reason'])) {
                    $this->recordId = $id;
                    $this->name = 'Loaded Record';
                }
            }

            public function submit(): void
            {
                $this->validate();
                $this->finishFormValidation(['recordId', 'name', 'initial_pin', 'update_reason']);
            }

            public function render(): string
            {
                return '<div>mode-test</div>';
            }
        };

        // Create mode requires initial_pin, does not require update_reason
        Livewire::test($component::class)
            ->call('open')
            ->set('name', 'Item One')
            ->call('submit')
            ->assertHasErrors(['initial_pin' => ['required']])
            ->assertHasNoErrors(['name', 'update_reason']);

        // Update mode relaxes initial_pin and requires update_reason
        Livewire::test($component::class)
            ->call('open', 10)
            ->call('submit')
            ->assertHasErrors(['update_reason' => ['required']])
            ->assertHasNoErrors(['name', 'initial_pin']);
    }

    public function test_role_modal_handles_update_uniqueness_ignore_and_resets_errors_between_modes(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Mode Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $customRole = Role::create(['name' => 'Coordinator', 'slug' => 'coordinator']);

        $this->actingAs($owner);

        // 1. Editing existing role ignores its own slug on save, while still rejecting another role's slug
        Livewire::test(FormModal::class)
            ->call('openModal', $customRole->id)
            ->set('name', 'Senior Coordinator')
            ->call('saveRole')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('roles', [
            'id' => $customRole->id,
            'name' => 'Senior Coordinator',
            'slug' => 'coordinator',
        ]);

        // 2. Failing validation in Edit mode then switching to Create clears stale values and error bag
        Livewire::test(FormModal::class)
            ->call('openModal', $customRole->id)
            ->set('name', '')
            ->set('slug', 'owner')
            ->call('saveRole')
            ->assertHasErrors(['name', 'slug'])
            ->call('openModal')
            ->assertHasNoErrors()
            ->assertSet('roleId', null)
            ->assertSet('name', '')
            ->assertSet('slug', '')
            ->assertSet('isSystemRole', false);
    }
}
