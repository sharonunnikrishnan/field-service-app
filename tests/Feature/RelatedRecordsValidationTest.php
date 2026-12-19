<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\ValidatesTenantForms;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceLocation;
use App\Models\User;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class RelatedRecordsValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_related_and_child_record_rules_block_cross_tenant_and_mismatched_parent_ids(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $customerA1 = Customer::create(['company_id' => $companyA->id, 'name' => 'Alpha Customer One']);
        $customerA2 = Customer::create(['company_id' => $companyA->id, 'name' => 'Alpha Customer Two']);
        $customerB1 = Customer::create(['company_id' => $companyB->id, 'name' => 'Beta Customer One']);

        $locationA1 = ServiceLocation::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerA1->id,
            'name' => 'Alpha Plant 1',
        ]);

        $locationA2 = ServiceLocation::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerA2->id,
            'name' => 'Alpha Plant 2',
        ]);

        $locationB1 = ServiceLocation::create([
            'company_id' => $companyB->id,
            'customer_id' => $customerB1->id,
            'name' => 'Beta Plant 1',
        ]);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;
            use ValidatesTenantForms;

            public ?int $customer_id = null;

            public ?int $service_location_id = null;

            public ?int $optional_location_id = null;

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'customer_id' => $this->companyRelatedRecordRules('customers'),
                    'service_location_id' => $this->companyChildRecordRules(
                        table: 'service_locations',
                        parentColumn: 'customer_id',
                        parentId: $this->customer_id,
                    ),
                    'optional_location_id' => $this->companyChildRecordRules(
                        table: 'service_locations',
                        parentColumn: 'customer_id',
                        parentId: $this->customer_id,
                        required: false,
                    ),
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

        $this->actingAs($owner);
        app(CompanyContextService::class)->switchCompany($companyA->id, $owner);

        // Matching same-company customer and child service location (nullable optional child left null).
        Livewire::test($component::class)
            ->set('customer_id', $customerA1->id)
            ->set('service_location_id', $locationA1->id)
            ->call('submit')
            ->assertHasNoErrors();

        // Cross-tenant customer and cross-tenant location must both fail.
        $crossTenantTest = Livewire::test($component::class)
            ->set('customer_id', $customerB1->id)
            ->set('service_location_id', $locationB1->id)
            ->call('submit')
            ->assertHasErrors([
                'customer_id' => ['exists'],
                'service_location_id' => ['exists'],
            ]);

        $this->assertSame(
            'The selected customer could not be found in this workspace.',
            $crossTenantTest->errors()->first('customer_id'),
        );
        $this->assertSame(
            'The selected service location could not be found in this workspace.',
            $crossTenantTest->errors()->first('service_location_id'),
        );

        // Same-company location belonging to another customer must also fail parent consistency check.
        Livewire::test($component::class)
            ->set('customer_id', $customerA1->id)
            ->set('service_location_id', $locationA2->id)
            ->set('optional_location_id', $locationA2->id)
            ->call('submit')
            ->assertHasErrors([
                'service_location_id' => ['exists'],
                'optional_location_id' => ['exists'],
            ]);
    }

    public function test_company_member_user_rules_require_active_membership_and_active_user_account_in_active_company(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $activeTech = User::factory()->create(['status' => 'active']);
        $inactiveMembershipUser = User::factory()->create(['status' => 'active']);
        $inactiveUser = User::factory()->create(['status' => 'inactive']);
        $otherCompanyUser = User::factory()->create(['status' => 'active']);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $activeTech->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $inactiveMembershipUser->id,
            'role_id' => $techRole->id,
            'status' => 'inactive',
        ]);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $inactiveUser->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $otherCompanyUser->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;
            use ValidatesTenantForms;

            public ?int $technician_user_id = null;

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'technician_user_id' => $this->companyMemberUserRules(),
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

        $this->actingAs($owner);
        app(CompanyContextService::class)->switchCompany($companyA->id, $owner);

        // Active user + active membership in Company A passes.
        Livewire::test($component::class)
            ->set('technician_user_id', $activeTech->id)
            ->call('submit')
            ->assertHasNoErrors();

        // Inactive membership, inactive user account, and member of another company all fail.
        foreach ([$inactiveMembershipUser->id, $inactiveUser->id, $otherCompanyUser->id] as $disallowedUserId) {
            $failure = Livewire::test($component::class)
                ->set('technician_user_id', $disallowedUserId)
                ->call('submit')
                ->assertHasErrors(['technician_user_id' => ['exists']]);

            $this->assertSame(
                'The selected technician could not be found in this workspace.',
                $failure->errors()->first('technician_user_id'),
            );
        }

        // Fail closed when no authenticated user or active company context exists.
        auth()->logout();
        app(CompanyContextService::class)->clear();

        $this->expectException(RuntimeException::class);

        Livewire::test($component::class)
            ->set('technician_user_id', $activeTech->id)
            ->call('submit');
    }
}
