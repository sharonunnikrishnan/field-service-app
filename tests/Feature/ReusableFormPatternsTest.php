<?php

namespace Tests\Feature;

use App\Concerns\ValidatesTenantForms;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class ReusableFormPatternsTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_card_section_and_actions_render_standardized_grid_validation_summary_and_buttons(): void
    {
        $populatedErrors = (new ViewErrorBag)->put('default', new MessageBag([
            'title' => ['The title field is required.'],
        ]));
        View::share('errors', $populatedErrors);

        $cardHtml = Blade::render(<<<'BLADE'
            <x-form.card submit="saveCustomer">
                <x-form.section title="Profile" description="Basic contact details." cols="2" separator>
                    <flux:input wire:model="name" label="Name" />
                    <flux:input wire:model="email" label="Email" />
                </x-form.section>

                <x-form.actions
                    cancel-href="/customers"
                    submit-label="Save Customer"
                    submit-target="saveCustomer"
                    submit-test="customer-submit"
                >
                    <x-slot:secondary>
                        <flux:button variant="subtle" type="button">Save Draft</flux:button>
                    </x-slot:secondary>
                </x-form.actions>
            </x-form.card>
        BLADE);

        $this->assertStringContainsString('data-test="form-card"', $cardHtml);
        $this->assertStringContainsString('wire:submit="saveCustomer"', $cardHtml);
        $this->assertStringContainsString('data-test="validation-summary"', $cardHtml);
        $this->assertStringContainsString('data-test="form-section"', $cardHtml);
        $this->assertStringContainsString('sm:grid-cols-2', $cardHtml);
        $this->assertStringContainsString('data-flux-separator', $cardHtml);
        $this->assertStringContainsString('data-test="form-actions"', $cardHtml);
        $this->assertStringContainsString('data-test="form-cancel"', $cardHtml);
        $this->assertStringContainsString('data-test="customer-submit"', $cardHtml);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $cardHtml);
        $this->assertStringContainsString('Save Draft', $cardHtml);

        // Card-less mode for embedding cleanly inside Flux modals.
        $modalFormHtml = Blade::render(<<<'BLADE'
            <x-form.card submit="saveModal" :card="false">
                <x-form.section cols="3">
                    <span>One</span>
                    <span>Two</span>
                    <span>Three</span>
                </x-form.section>
                <x-form.actions modal-close submit-label="Save Modal" />
            </x-form.card>
        BLADE);

        $this->assertStringNotContainsString('data-test="form-card"', $modalFormHtml);
        $this->assertStringContainsString('sm:grid-cols-3', $modalFormHtml);
        $this->assertStringContainsString('Save Modal', $modalFormHtml);
    }

    public function test_onboarding_and_livewire_probe_submit_cleanly_using_reusable_form_components(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertSee('data-test="form-card"', false)
            ->assertSee('data-test="form-section"', false)
            ->assertSee('data-test="form-actions"', false)
            ->assertSee('data-test="create-company-submit"', false);

        $component = new class extends Component
        {
            use ValidatesTenantForms;

            public string $name = '';

            public bool $saved = false;

            /**
             * @return array<string, list<string>>
             */
            protected function rules(): array
            {
                return [
                    'name' => $this->shortTextRules(max: 100),
                ];
            }

            public function save(): void
            {
                $this->validate();
                $this->saved = true;
            }

            public function render(): string
            {
                return <<<'BLADE'
                <div>
                    <x-form.card submit="save">
                        <x-form.section title="Asset Info">
                            <flux:input wire:model="name" label="Asset Name" />
                        </x-form.section>
                        <x-form.actions submit-label="Create Asset" submit-target="save" />
                    </x-form.card>
                </div>
                BLADE;
            }
        };

        Livewire::test($component::class)
            ->call('save')
            ->assertHasErrors(['name'])
            ->assertSeeHtml('data-test="validation-summary"')
            ->set('name', 'Rooftop Chiller')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true);
    }
}
