<?php

namespace Tests\Feature;

use App\Concerns\ValidatesTenantForms;
use App\Enums\CompanyRole;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Onboarding\CreateCompany;
use App\Livewire\Roles\FormModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class ValidationRulesAndMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_validates_tenant_forms_concern_enforces_standard_rules_messages_and_attributes(): void
    {
        $component = new class extends Component
        {
            use ValidatesTenantForms;

            public string $name = '';

            public string $email = 'not-an-email';

            public string $phone = 'bad@phone!';

            public string $asset_code = 'bad code!';

            public string $unit_price = '-5';

            public string $quantity = '0';

            public string $tax_rate = '150';

            public string $status = 'unknown';

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'name' => $this->shortTextRules(max: 120),
                    'email' => $this->emailFieldRules(required: true),
                    'phone' => $this->phoneFieldRules(),
                    'asset_code' => $this->codeIdentifierRules(),
                    'unit_price' => $this->moneyRules(),
                    'quantity' => $this->quantityRules(),
                    'tax_rate' => $this->percentageRules(),
                    'status' => $this->statusRules(['active', 'inactive']),
                ];
            }

            public function submit(): void
            {
                $this->validate();
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        $probeTest = Livewire::test($component::class)
            ->call('submit')
            ->assertHasErrors([
                'name' => ['required'],
                'email' => ['email'],
                'phone' => ['regex'],
                'asset_code' => ['regex'],
                'unit_price' => ['min'],
                'quantity' => ['min'],
                'tax_rate' => ['max'],
                'status' => ['in'],
            ]);

        $errors = $probeTest->errors();
        $this->assertSame('Please enter a valid email address.', $errors->first('email'));
        $this->assertSame('The unit price field must be at least 0.', $errors->first('unit_price'));
        $this->assertSame('The selected status is invalid.', $errors->first('status'));
    }

    public function test_onboarding_role_and_membership_forms_surface_human_friendly_attributes_and_messages(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Validation Co', 'status' => 'active']);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Onboarding company invalid email/phone -> friendly attribute names
        Livewire::test(CreateCompany::class)
            ->set('name', '')
            ->set('email', 'bad-email')
            ->set('phone', 'invalid$$phone')
            ->call('createCompany')
            ->assertHasErrors(['name', 'email', 'phone'])
            ->assertSee('The company name field is required.')
            ->assertSee('Please enter a valid company email address.');

        // Role FormModal duplicate slug -> clean 'role slug' attribute message
        Livewire::test(FormModal::class)
            ->call('openModal')
            ->set('name', 'Duplicate Owner')
            ->set('slug', 'owner')
            ->call('saveRole')
            ->assertHasErrors(['slug' => ['unique']])
            ->assertSee('This role slug is already in use.');

        // Memberships invalid role -> clean 'role' attribute instead of 'selectedRoles.<id>'
        $membershipTest = Livewire::test(MembershipsIndex::class)
            ->set("selectedRoles.{$membership->id}", 999999)
            ->call('assignRole', $membership->id)
            ->assertHasErrors(["selectedRoles.{$membership->id}" => ['exists']]);

        $this->assertSame(
            'The selected role could not be found in this workspace.',
            $membershipTest->errors()->first("selectedRoles.{$membership->id}"),
        );
    }
}
