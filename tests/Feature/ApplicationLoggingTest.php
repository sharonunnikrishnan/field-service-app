<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\TenantLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class ApplicationLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_logging_config_defines_dedicated_rotating_tenant_security_and_queue_channels(): void
    {
        $channels = config('logging.channels');

        $this->assertIsArray($channels);
        $this->assertSame('daily', $channels['tenant']['driver']);
        $this->assertStringEndsWith('tenant.log', str_replace('\\', '/', (string) $channels['tenant']['path']));
        $this->assertGreaterThanOrEqual(30, (int) $channels['tenant']['max_files']);

        $this->assertSame('daily', $channels['security']['driver']);
        $this->assertStringEndsWith('security.log', str_replace('\\', '/', (string) $channels['security']['path']));
        $this->assertSame('warning', $channels['security']['level']);
        $this->assertGreaterThanOrEqual(90, (int) $channels['security']['max_files']);

        $this->assertSame('daily', $channels['queue']['driver']);
        $this->assertStringEndsWith('queue.log', str_replace('\\', '/', (string) $channels['queue']['path']));
    }

    public function test_tenant_log_service_redacts_sensitive_keys_and_normalizes_complex_context(): void
    {
        $service = app(TenantLogService::class);
        $company = Company::create(['name' => 'Apex Facilities', 'status' => 'active']);
        $exception = new RuntimeException('Disk quota exhausted', 507);

        $sanitized = $service->sanitizeContext([
            'password' => 'SuperSecret123!',
            'two_factor_secret' => 'TOTP-SECRET',
            'nested' => [
                'Authorization' => 'Bearer abc.def.ghi',
                'api-key' => 'live_key_999',
                'safe_note' => 'Keep me visible',
            ],
            'company' => $company,
            'role' => CompanyRole::Manager,
            'error' => $exception,
        ]);

        $this->assertSame('[REDACTED]', $sanitized['password']);
        $this->assertSame('[REDACTED]', $sanitized['two_factor_secret']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['Authorization']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['api-key']);
        $this->assertSame('Keep me visible', $sanitized['nested']['safe_note']);
        $this->assertSame([
            'model' => Company::class,
            'id' => $company->id,
        ], $sanitized['company']);
        $this->assertSame('manager', $sanitized['role']);
        $this->assertSame([
            'exception' => RuntimeException::class,
            'message' => 'Disk quota exhausted',
            'code' => 507,
        ], $sanitized['error']);
    }

    public function test_tenant_middleware_attaches_shared_request_and_tenant_context_and_routes_security_and_audit_channels(): void
    {
        $tempSecurityBase = storage_path('framework/testing/security-app-logging-test.log');
        $tempTenantBase = storage_path('framework/testing/tenant-app-logging-test.log');
        $datedSecurityFile = storage_path('framework/testing/security-app-logging-test-'.now()->toDateString().'.log');
        $datedTenantFile = storage_path('framework/testing/tenant-app-logging-test-'.now()->toDateString().'.log');

        @mkdir(dirname($tempSecurityBase), 0777, true);
        @unlink($datedSecurityFile);
        @unlink($datedTenantFile);

        config([
            'logging.channels.security.path' => $tempSecurityBase,
            'logging.channels.tenant.path' => $tempTenantBase,
        ]);
        Log::forgetChannel('security');
        Log::forgetChannel('tenant');

        try {
            $user = User::factory()->create(['status' => 'active']);
            $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
            $company = Company::create(['name' => 'Beacon Co', 'status' => 'active']);

            CompanyMembership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role_id' => $role->id,
                'status' => 'active',
            ]);

            $this->actingAs($user)
                ->withHeaders(['X-Request-Id' => 'req-trace-12345678'])
                ->get(route('dashboard'))
                ->assertOk();

            $shared = Log::sharedContext();
            $this->assertSame('req-trace-12345678', $shared['request_id']);
            $this->assertSame($user->id, $shared['user_id']);
            $this->assertSame($company->id, $shared['company_id']);
            $this->assertSame('owner', $shared['role']);
            $this->assertSame('dashboard', $shared['route']);

            $logService = app(TenantLogService::class);

            $logService->tenantAudit('Work order scheduled.', [
                'work_order_id' => 44,
                'token' => 'secret-should-not-leak',
            ], mirrorToDefault: false);

            $logService->securityWarning('Cross-tenant probe detected.', [
                'target_company_id' => 999,
                'password' => 'hidden-pass',
            ], mirrorToDefault: false);

            $this->assertFileExists($datedTenantFile);
            $tenantContents = (string) file_get_contents($datedTenantFile);
            $this->assertStringContainsString('Work order scheduled.', $tenantContents);
            $this->assertStringContainsString('"company_id":'.$company->id, $tenantContents);
            $this->assertStringContainsString('req-trace-12345678', $tenantContents);
            $this->assertStringNotContainsString('secret-should-not-leak', $tenantContents);
            $this->assertStringContainsString('[REDACTED]', $tenantContents);

            $this->assertFileExists($datedSecurityFile);
            $securityContents = (string) file_get_contents($datedSecurityFile);
            $this->assertStringContainsString('Cross-tenant probe detected.', $securityContents);
            $this->assertStringContainsString('"target_company_id":999', $securityContents);
            $this->assertStringNotContainsString('hidden-pass', $securityContents);

            // Clearing context removes tenant and user identifiers cleanly.
            $logService->clearTenantContext();
            $this->assertSame([], Log::sharedContext());
        } finally {
            app(TenantLogService::class)->clearTenantContext();
            Log::forgetChannel('security');
            Log::forgetChannel('tenant');
            @unlink($datedSecurityFile);
            @unlink($datedTenantFile);
        }
    }

    public function test_request_id_resolution_rejects_malformed_headers_and_caches_valid_uuid_on_request(): void
    {
        $service = app(TenantLogService::class);

        $unsafeRequest = Request::create('/dashboard', 'GET', [], [], [], [
            'HTTP_X_REQUEST_ID' => "bad\nheader<script>",
        ]);

        $generatedId = $service->resolveRequestId($unsafeRequest);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/i', $generatedId);
        $this->assertSame($generatedId, $service->resolveRequestId($unsafeRequest));
    }
}
