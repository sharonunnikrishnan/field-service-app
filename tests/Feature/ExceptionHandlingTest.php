<?php

namespace Tests\Feature;

use App\Concerns\HandlesTenantExceptions;
use App\Concerns\NotifiesUsers;
use App\Exceptions\TenantDomainException;
use App\Exceptions\TenantExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;
use PDOException;
use Tests\TestCase;

class ExceptionHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_domain_exception_renders_422_json_and_web_redirect_flash_without_500(): void
    {
        Route::get('/_test/domain-error-get', static function (): void {
            throw TenantDomainException::forCompany(7, 'Cannot edit a finalized invoice.', 'invoice_locked');
        });

        Route::post('/_test/domain-error-post', static function (): void {
            throw TenantDomainException::forCompany(7, 'Insufficient inventory stock for this item.', 'insufficient_stock');
        });

        // JSON request receives clean 422 payload with custom domain error code.
        $this->getJson('/_test/domain-error-get')
            ->assertStatus(422)
            ->assertExactJson([
                'message' => 'Cannot edit a finalized invoice.',
                'code' => 'invoice_locked',
            ]);

        // POST web request redirects back with session flash error rendered by <x-flash-messages />.
        $this->from('/dashboard')
            ->post('/_test/domain-error-post')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Insufficient inventory stock for this item.');
    }

    public function test_branded_404_and_500_error_views_render_cleanly_without_exposing_internal_traces(): void
    {
        $notFoundHtml = view('errors.404')->render();
        $this->assertStringContainsString('404', $notFoundHtml);
        $this->assertStringContainsString('Record or Page Not Found', $notFoundHtml);

        $serverErrorHtml = view('errors.500')->render();
        $this->assertStringContainsString('500', $serverErrorHtml);
        $this->assertStringContainsString('Something Went Wrong', $serverErrorHtml);
    }

    public function test_handles_tenant_exceptions_maps_domain_and_foreign_key_errors_to_toast_notifications(): void
    {
        $fkPdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed');
        $fkQuery = new QueryException('sqlite', 'delete from "customers" where "id" = ?', [1], $fkPdo);

        $this->assertTrue(TenantExceptionHandler::isForeignKeyConstraintViolation($fkQuery));

        $component = new class extends Component
        {
            use HandlesTenantExceptions;
            use NotifiesUsers;

            public function failDomain(): void
            {
                $this->runTenantAction(static function (): void {
                    throw TenantDomainException::forCompany(3, 'Company must retain at least one owner.', 'last_owner');
                });
            }

            public function failForeignKey(): void
            {
                $this->runTenantAction(static function (): void {
                    $pdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation');
                    $pdo->errorInfo = ['23000', 1451, 'Cannot delete or update a parent row'];

                    throw new QueryException('mysql', 'delete from customers', [], $pdo);
                }, 'Customer cannot be deleted while linked to invoices.');
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        Livewire::test($component::class)
            ->call('failDomain')
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Company must retain at least one owner.'],
                dataset: ['variant' => 'danger'],
            )
            ->call('failForeignKey')
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Customer cannot be deleted while linked to invoices.'],
                dataset: ['variant' => 'danger'],
            );
    }
}
