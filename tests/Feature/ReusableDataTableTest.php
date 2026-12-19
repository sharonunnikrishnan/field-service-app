<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class ReusableDataTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_table_components_render_sortable_headers_cells_empty_state_and_pagination(): void
    {
        $paginator = new LengthAwarePaginator(
            items: collect([['id' => 1, 'code' => 'INV-001']]),
            total: 25,
            perPage: 10,
            currentPage: 1,
            options: ['path' => '/invoices'],
        );

        $html = Blade::render(<<<'BLADE'
            <x-data-table :paginator="$paginator">
                <x-data-table.head>
                    <x-data-table.th sortable field="code" sort-field="code" sort-direction="desc">Invoice #</x-data-table.th>
                    <x-data-table.th sortable field="status" sort-field="code" sort-direction="desc">Status</x-data-table.th>
                    <x-data-table.th align="right">Amount</x-data-table.th>
                </x-data-table.head>
                <x-data-table.body>
                    <x-data-table.row>
                        <x-data-table.td mono nowrap>INV-001</x-data-table.td>
                        <x-data-table.td muted>Sent</x-data-table.td>
                        <x-data-table.td align="right">$250.00</x-data-table.td>
                    </x-data-table.row>
                </x-data-table.body>
            </x-data-table>
        BLADE, ['paginator' => $paginator]);

        $this->assertStringContainsString('data-test="data-table-wrapper"', $html);
        $this->assertStringContainsString('data-test="data-table"', $html);
        $this->assertStringContainsString('data-test="sort-code"', $html);
        $this->assertStringContainsString('aria-sort="descending"', $html);
        $this->assertStringContainsString('aria-sort="none"', $html);
        $this->assertStringContainsString('font-mono text-xs', $html);
        $this->assertStringContainsString('data-test="data-table-pagination"', $html);

        $emptyHtml = Blade::render(<<<'BLADE'
            <x-data-table>
                <x-data-table.head>
                    <x-data-table.th>Name</x-data-table.th>
                </x-data-table.head>
                <x-data-table.body>
                    <x-data-table.empty colspan="1" message="Nothing matched." />
                </x-data-table.body>
            </x-data-table>
        BLADE);

        $this->assertStringContainsString('data-test="data-table-empty"', $emptyHtml);
        $this->assertStringContainsString('Nothing matched.', $emptyHtml);
        $this->assertStringNotContainsString('data-test="data-table-pagination"', $emptyHtml);
    }

    public function test_sortable_data_table_header_dispatches_livewire_sort_action(): void
    {
        $component = new class extends Component
        {
            public string $sortField = 'name';

            public string $sortDirection = 'asc';

            public function sortBy(string $field): void
            {
                if ($this->sortField === $field) {
                    $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    $this->sortField = $field;
                    $this->sortDirection = 'asc';
                }
            }

            public function render(): string
            {
                return <<<'BLADE'
                <div>
                    <x-data-table>
                        <x-data-table.head>
                            <x-data-table.th sortable field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Name</x-data-table.th>
                            <x-data-table.th sortable field="created_at" :sort-field="$sortField" :sort-direction="$sortDirection">Created</x-data-table.th>
                        </x-data-table.head>
                        <x-data-table.body>
                            <x-data-table.row>
                                <x-data-table.td>Sample</x-data-table.td>
                                <x-data-table.td>Today</x-data-table.td>
                            </x-data-table.row>
                        </x-data-table.body>
                    </x-data-table>
                </div>
                BLADE;
            }
        };

        Livewire::test($component::class)
            ->assertSet('sortField', 'name')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'name')
            ->assertSet('sortDirection', 'desc')
            ->assertSeeHtml('aria-sort="descending"')
            ->call('sortBy', 'created_at')
            ->assertSet('sortField', 'created_at')
            ->assertSet('sortDirection', 'asc');
    }

    public function test_roles_and_memberships_pages_render_inside_reusable_data_table(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Table Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('data-test="data-table"', false)
            ->assertSee('Owner');

        $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('data-test="data-table"', false)
            ->assertSee($owner->email);
    }
}
