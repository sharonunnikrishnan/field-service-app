<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\ValidatesTenantForms;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class CompanyAwareUniqueValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_unique_rule_blocks_same_company_duplicates_and_allows_other_companies(): void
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

        InventoryItem::create([
            'company_id' => $companyA->id,
            'name' => 'Alpha Filter',
            'sku' => 'SKU-001',
            'unit' => 'pcs',
        ]);

        InventoryItem::create([
            'company_id' => $companyB->id,
            'name' => 'Beta Valve',
            'sku' => 'SKU-002',
            'unit' => 'pcs',
        ]);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;
            use ValidatesTenantForms;

            public ?int $itemId = null;

            public string $sku = '';

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'sku' => [
                        ...$this->codeIdentifierRules(),
                        $this->companyUniqueRule('inventory_items', 'sku', $this->itemId),
                    ],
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

        $sameCompanyFailure = Livewire::test($component::class)
            ->set('sku', 'SKU-001')
            ->call('submit')
            ->assertHasErrors(['sku' => ['unique']]);

        $this->assertSame('This SKU is already in use.', $sameCompanyFailure->errors()->first('sku'));

        // Same SKU from Company B must be allowed while operating in Company A.
        Livewire::test($component::class)
            ->set('sku', 'SKU-002')
            ->call('submit')
            ->assertHasNoErrors();

        // Switching active workspace to Company B flips the uniqueness boundary cleanly.
        app(CompanyContextService::class)->switchCompany($companyB->id, $owner);

        Livewire::test($component::class)
            ->set('sku', 'SKU-001')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test($component::class)
            ->set('sku', 'SKU-002')
            ->call('submit')
            ->assertHasErrors(['sku' => ['unique']]);
    }

    public function test_company_unique_rule_ignores_current_record_supports_extra_scope_and_fails_closed_without_context(): void
    {
        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);

        $activeItem = InventoryItem::create([
            'company_id' => $companyA->id,
            'name' => 'Active Item',
            'sku' => 'ACT-100',
            'unit' => 'pcs',
            'status' => 'active',
        ]);

        $secondItem = InventoryItem::create([
            'company_id' => $companyA->id,
            'name' => 'Second Item',
            'sku' => 'ACT-200',
            'unit' => 'pcs',
            'status' => 'active',
        ]);

        InventoryItem::create([
            'company_id' => $companyA->id,
            'name' => 'Archived Item',
            'sku' => 'OLD-900',
            'unit' => 'pcs',
            'status' => 'inactive',
        ]);

        $component = new class extends Component
        {
            use ValidatesTenantForms;

            public ?int $explicitCompanyId = null;

            public ?int $itemId = null;

            public string $sku = '';

            public bool $onlyActiveScope = false;

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                $scope = $this->onlyActiveScope
                    ? static function (QueryBuilder $query): void {
                        $query->where('status', 'active');
                    }
                : null;

                return [
                    'sku' => [
                        ...$this->codeIdentifierRules(),
                        $this->companyUniqueRule(
                            table: 'inventory_items',
                            column: 'sku',
                            ignoreId: $this->itemId,
                            companyId: $this->explicitCompanyId,
                            scope: $scope,
                        ),
                    ],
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

        // Updating the record with its own SKU passes; updating another record to match fails.
        Livewire::test($component::class)
            ->set('explicitCompanyId', $companyA->id)
            ->set('itemId', $activeItem->id)
            ->set('sku', 'ACT-100')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test($component::class)
            ->set('explicitCompanyId', $companyA->id)
            ->set('itemId', $secondItem->id)
            ->set('sku', 'ACT-100')
            ->call('submit')
            ->assertHasErrors(['sku' => ['unique']]);

        // Extra closure scope still preserves company_id isolation while applying extra predicates.
        Livewire::test($component::class)
            ->set('explicitCompanyId', $companyA->id)
            ->set('onlyActiveScope', true)
            ->set('sku', 'OLD-900')
            ->call('submit')
            ->assertHasNoErrors();

        // Fail closed when neither active company context nor explicit companyId exists.
        $this->expectException(RuntimeException::class);

        Livewire::test($component::class)
            ->set('sku', 'ACT-999')
            ->call('submit');
    }
}
