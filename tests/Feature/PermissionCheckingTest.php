<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class PermissionCheckingTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_context_service_and_gate_check_permissions_scoped_by_active_company(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Owner Workspace', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Technician Workspace', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        // Active in Company A (Owner)
        $this->assertTrue($context->hasPermission(SystemPermission::RolesManage));
        $this->assertTrue($context->hasPermission(SystemPermission::InvoicesManage));
        $this->assertTrue($context->hasAllPermissions([
            SystemPermission::RolesManage,
            SystemPermission::WorkOrdersAssign,
        ]));
        $this->assertTrue($user->can(SystemPermission::RolesManage->value));

        // Switch to Company B (Technician)
        $context->switchCompany($companyB->id);

        $this->assertFalse($context->hasPermission(SystemPermission::RolesManage));
        $this->assertFalse($context->hasPermission(SystemPermission::InvoicesManage));
        $this->assertTrue($context->hasPermission(SystemPermission::WorkOrdersView));
        $this->assertTrue($context->hasAnyPermission([
            SystemPermission::RolesManage,
            SystemPermission::ServiceReportsCreate,
        ]));
        $this->assertFalse($context->hasAllPermissions([
            SystemPermission::WorkOrdersView,
            SystemPermission::RolesManage,
        ]));

        $this->assertFalse($user->can(SystemPermission::RolesManage->value));
        $this->assertTrue($user->can(SystemPermission::WorkOrdersView->value));
    }

    public function test_custom_role_dynamically_honors_granted_and_revoked_permissions_on_routes_and_livewire(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $customRole = Role::create(['name' => 'Coordinator', 'slug' => 'coordinator']);
        $company = Company::create(['name' => 'Custom Perms Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $customRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Initially Coordinator lacks roles.manage
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('members.index'))->assertForbidden();

        // Grant roles.manage permission dynamically
        $rolesManage = Permission::query()->where('slug', SystemPermission::RolesManage->value)->firstOrFail();
        $customRole->permissions()->sync([$rolesManage->id]);
        app(CompanyContextService::class)->clear();

        $this->get(route('roles.index'))->assertOk();
        $this->get(route('members.index'))->assertOk();

        // Revoke roles.manage permission -> route middleware + Livewire block access again
        $customRole->permissions()->sync([]);
        app(CompanyContextService::class)->clear();

        $this->get(route('roles.index'))->assertForbidden();
    }

    public function test_authorize_permission_and_livewire_concern_enforce_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Field Only Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;

            public function runProtected(): void
            {
                $this->authorizePermission(SystemPermission::InvoicesManage);
            }

            public function render(): string
            {
                return sprintf(
                    '<div>work:%s|invoice:%s</div>',
                    $this->hasPermission(SystemPermission::WorkOrdersView) ? 'yes' : 'no',
                    $this->hasPermission(SystemPermission::InvoicesManage) ? 'yes' : 'no',
                );
            }
        };

        Livewire::test($component::class)
            ->assertSee('work:yes|invoice:no')
            ->call('runProtected')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(CompanyContextService::class)->authorizePermission(SystemPermission::InvoicesManage);
    }

    public function test_gate_after_does_not_bypass_model_scoped_abilities_even_for_owner(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Policy Safety Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // String permission without model arguments passes for Owner
        $this->assertTrue(Gate::allows(SystemPermission::CustomersManage->value));

        // Passing an argument (model/resource context) does not fall through into string-permission grant
        $this->assertFalse(Gate::allows(SystemPermission::CustomersManage->value, $company));
    }
}
