<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class CurrentCompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_context_accessors_return_active_company_membership_and_role(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Access Test Co', 'status' => 'active']);
        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertTrue($context->hasCompany());
        $this->assertTrue($context->membership()?->is($membership));
        $this->assertTrue($context->company()?->is($company));
        $this->assertSame($company->id, $context->companyId());
        $this->assertTrue($context->role()?->is($role));
        $this->assertTrue($context->requireMembership()->is($membership));
        $this->assertTrue($context->requireCompany()->is($company));
        $this->assertSame($company->id, $context->requireCompanyId());
    }

    public function test_nullable_accessors_return_null_and_require_accessors_throw_without_company(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertFalse($context->hasCompany());
        $this->assertNull($context->membership());
        $this->assertNull($context->company());
        $this->assertNull($context->companyId());
        $this->assertNull($context->role());

        $this->expectException(RuntimeException::class);
        $context->requireCompanyId();
    }

    public function test_interacts_with_company_context_concern_works_in_livewire_components(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $company = Company::create(['name' => 'Livewire Access Co', 'status' => 'active']);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;

            public function render(): string
            {
                return sprintf(
                    '<div>%s:%d:%s</div>',
                    $this->currentCompany()->name,
                    $this->currentCompanyId(),
                    $this->currentRole()?->slug ?? 'none',
                );
            }
        };

        Livewire::test($component::class)
            ->assertSee("Livewire Access Co:{$company->id}:admin");
    }
}
