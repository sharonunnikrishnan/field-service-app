<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class SearchAndFilterInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_bar_and_chip_render_search_custom_filters_summary_and_reset_controls(): void
    {
        View::share('errors', new ViewErrorBag);

        $paginator = new LengthAwarePaginator(
            items: collect([['id' => 1]]),
            total: 25,
            perPage: 10,
            currentPage: 1,
            options: ['path' => '/work-orders'],
        );

        // Unfiltered state hides chips and reset actions while still showing results count.
        $cleanHtml = Blade::render(<<<'BLADE'
            <x-filter-bar
                search-placeholder="Search work orders..."
                :search-value="''"
                :paginator="$paginator"
            />
        BLADE, ['paginator' => $paginator]);

        $this->assertStringContainsString('data-test="filter-bar"', $cleanHtml);
        $this->assertStringContainsString('data-test="filter-search-input"', $cleanHtml);
        $this->assertStringContainsString('data-test="filter-per-page"', $cleanHtml);
        $this->assertStringContainsString('Showing 1–1 of 25 results', $cleanHtml);
        $this->assertStringNotContainsString('data-test="filter-reset"', $cleanHtml);
        $this->assertStringNotContainsString('data-test="filter-chip"', $cleanHtml);

        // Active filter state surfaces slots, chips, and reset controls.
        $activeHtml = Blade::render(<<<'BLADE'
            <x-filter-bar
                search-placeholder="Search work orders..."
                search-value="HVAC"
                :paginator="$paginator"
                :has-active-filters="true"
            >
                <x-slot:filters>
                    <flux:select wire:model.live="status">
                        <flux:select.option value="open">Open</flux:select.option>
                    </flux:select>
                </x-slot:filters>

                <x-slot:chips>
                    <x-filter-bar.chip label="Status: Open" clear-action="$set('status', 'all')" />
                </x-slot:chips>
            </x-filter-bar>
        BLADE, ['paginator' => $paginator]);

        $this->assertStringContainsString('data-test="filter-reset"', $activeHtml);
        $this->assertStringContainsString('data-test="filter-clear-all"', $activeHtml);
        $this->assertStringContainsString('data-test="filter-chip"', $activeHtml);
        $this->assertStringContainsString('Status: Open', $activeHtml);
        $this->assertStringContainsString('data-test="filter-chip-clear"', $activeHtml);
    }

    public function test_roles_and_memberships_use_reusable_filter_bar_and_reset_filters_cleanly(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Filter Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Roles Livewire index search + resetFilters cycle
        Livewire::test(RolesIndex::class)
            ->assertSeeHtml('data-test="filter-bar"')
            ->assertDontSeeHtml('data-test="filter-reset"')
            ->set('search', 'Dispatcher-NonExistent')
            ->set('perPage', 25)
            ->assertSeeHtml('data-test="filter-reset"')
            ->assertSeeHtml('data-test="filter-chip"')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('perPage', 10)
            ->assertDontSeeHtml('data-test="filter-reset"')
            ->assertSee('Owner');

        // Memberships Livewire index search + resetFilters cycle
        Livewire::test(MembershipsIndex::class)
            ->assertSeeHtml('data-test="filter-bar"')
            ->set('search', 'NoSuchMember@example.test')
            ->assertSeeHtml('data-test="filter-reset"')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('perPage', 10)
            ->assertSee($owner->email);

        // Custom Livewire status + search filter bar clearing individually
        $probe = new class extends Component
        {
            public string $search = '';

            public string $status = 'all';

            public int $perPage = 10;

            public function resetFilters(): void
            {
                $this->search = '';
                $this->status = 'all';
                $this->perPage = 10;
            }

            public function render(): string
            {
                return <<<'BLADE'
                <div>
                    <x-filter-bar
                        :search-value="$search"
                        :has-active-filters="$status !== 'all' || $perPage !== 10"
                    >
                        <x-slot:filters>
                            <flux:select wire:model.live="status">
                                <flux:select.option value="all">All</flux:select.option>
                                <flux:select.option value="open">Open</flux:select.option>
                            </flux:select>
                        </x-slot:filters>

                        <x-slot:chips>
                            @if ($status !== 'all')
                                <x-filter-bar.chip :label="'Status: '.$status" clear-action="$set('status', 'all')" />
                            @endif
                        </x-slot:chips>
                    </x-filter-bar>
                </div>
                BLADE;
            }
        };

        Livewire::test($probe::class)
            ->set('status', 'open')
            ->set('search', 'Boiler')
            ->assertSee('Status: open')
            ->assertSeeHtml('data-test="filter-clear-all"')
            ->call('resetFilters')
            ->assertSet('status', 'all')
            ->assertSet('search', '')
            ->assertDontSeeHtml('data-test="filter-chip"');
    }
}
