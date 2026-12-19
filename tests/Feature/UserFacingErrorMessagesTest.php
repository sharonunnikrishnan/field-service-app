<?php

namespace Tests\Feature;

use App\Concerns\HandlesTenantExceptions;
use App\Concerns\NotifiesUsers;
use App\Enums\TenantErrorCode;
use App\Exceptions\TenantDomainException;
use App\Exceptions\TenantExceptionHandler;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;
use PDOException;
use RuntimeException;
use Tests\TestCase;

class UserFacingErrorMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_error_code_catalog_provides_user_safe_messages_and_http_statuses(): void
    {
        foreach (TenantErrorCode::cases() as $case) {
            $message = $case->defaultMessage();

            $this->assertNotSame('', trim($message));
            $this->assertFalse(TenantExceptionHandler::looksLikeInternalTrace($message));
            $this->assertContains($case->httpStatus(), [403, 404, 419, 422, 429, 500, 503]);
        }
    }

    public function test_safe_message_sanitizes_internal_sql_and_framework_traces(): void
    {
        $sqlLeak = new DomainException('SQLSTATE[23000]: Integrity constraint violation at /vendor/laravel/framework/src/Illuminate/Database/Connection.php');
        $this->assertSame(
            TenantErrorCode::DomainRuleViolation->defaultMessage(),
            TenantExceptionHandler::safeMessage($sqlLeak, TenantErrorCode::DomainRuleViolation->defaultMessage()),
        );

        $fkPdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 1451 Cannot delete parent row');
        $fkPdo->errorInfo = ['23000', 1451, 'Cannot delete or update a parent row'];
        $fkQuery = new QueryException('mysql', 'delete from customers where id = ?', [1], $fkPdo);

        $this->assertSame(
            TenantErrorCode::ForeignKeyConstraint->defaultMessage(),
            TenantExceptionHandler::safeMessage($fkQuery),
        );
        $this->assertSame(
            TenantErrorCode::RecordNotFound->defaultMessage(),
            TenantExceptionHandler::safeMessage(new ModelNotFoundException),
        );
        $this->assertSame(
            TenantErrorCode::UnauthorizedAction->defaultMessage(),
            TenantExceptionHandler::safeMessage(new AuthorizationException('This action is unauthorized.')),
        );
        $this->assertSame(
            TenantErrorCode::SessionExpired->defaultMessage(),
            TenantExceptionHandler::safeMessage(new TokenMismatchException),
        );
    }

    public function test_unhandled_foreign_key_query_exception_renders_friendly_422_json_and_web_flash(): void
    {
        Route::post('/_test/fk-failure', static function (): void {
            $pdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed');

            throw new QueryException('sqlite', 'delete from roles where id = ?', [5], $pdo);
        });

        $this->postJson('/_test/fk-failure')
            ->assertStatus(422)
            ->assertExactJson([
                'message' => TenantErrorCode::ForeignKeyConstraint->defaultMessage(),
                'code' => TenantErrorCode::ForeignKeyConstraint->value,
            ]);

        $this->from('/dashboard')
            ->post('/_test/fk-failure')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', TenantErrorCode::ForeignKeyConstraint->defaultMessage());
    }

    public function test_all_standard_http_error_views_render_consistently_without_exposing_traces(): void
    {
        $views = [
            ['view' => 'errors.403', 'code' => '403', 'heading' => 'Company Access Restricted'],
            ['view' => 'errors.404', 'code' => '404', 'heading' => 'Record or Page Not Found'],
            ['view' => 'errors.419', 'code' => '419', 'heading' => 'Page Session Expired'],
            ['view' => 'errors.429', 'code' => '429', 'heading' => 'Too Many Requests'],
            ['view' => 'errors.500', 'code' => '500', 'heading' => 'Something Went Wrong'],
            ['view' => 'errors.503', 'code' => '503', 'heading' => 'Service Temporarily Unavailable'],
        ];

        foreach ($views as $item) {
            $html = view($item['view'])->render();

            $this->assertStringContainsString('data-test="error-page-'.$item['code'].'"', $html);
            $this->assertStringContainsString($item['heading'], $html);
            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString('Stack trace', $html);
        }

        // Trace-like exception messages passed to 403 are scrubbed safely.
        $dirtyException = new RuntimeException('SQLSTATE[42S22]: Column not found in /vendor/laravel');
        $clean403 = view('errors.403', ['exception' => $dirtyException])->render();
        $this->assertStringNotContainsString('SQLSTATE', $clean403);
        $this->assertStringContainsString('You do not have permission to access this company workspace.', $clean403);
    }

    public function test_handles_tenant_exceptions_maps_unexpected_errors_safely_to_generic_toast(): void
    {
        Log::spy();

        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        $component = new class extends Component
        {
            use HandlesTenantExceptions;
            use NotifiesUsers;

            public function triggerUnexpected(): void
            {
                try {
                    throw new RuntimeException('Internal connection string postgres://secret@host:5432/db');
                } catch (\Throwable $exception) {
                    $this->handleUnexpectedException($exception);
                }
            }

            public function triggerEnumDomainException(): void
            {
                $this->runTenantAction(static function (): void {
                    throw TenantDomainException::forCompany(
                        1,
                        TenantErrorCode::InsufficientStock->defaultMessage(),
                        TenantErrorCode::InsufficientStock,
                    );
                });
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        Livewire::test($component::class)
            ->call('triggerUnexpected')
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => TenantErrorCode::GenericUnexpected->defaultMessage()],
                dataset: ['variant' => 'danger'],
            )
            ->call('triggerEnumDomainException')
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => TenantErrorCode::InsufficientStock->defaultMessage()],
                dataset: ['variant' => 'danger'],
            );

        Log::shouldHaveReceived('error')->once();
    }
}
