<?php

namespace Tests\Feature;

use App\Events\CompanyCreated;
use App\Events\TenantDomainEvent;
use App\Listeners\LogCompanyCreated;
use App\Models\User;
use App\Services\CompanyOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class LaravelEventAndListenerConventionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_domain_event_validates_tenant_identity_and_defers_after_commit_on_rollback(): void
    {
        Event::fake([CompanyCreated::class]);

        $sample = new CompanyCreated(14, 'Horizon Facilities', 7);

        $this->assertSame(14, $sample->companyId);
        $this->assertSame(7, $sample->actorUserId);
        $this->assertSame('Horizon Facilities', $sample->companyName);
        $this->assertSame([
            'company_id' => 14,
            'actor_user_id' => 7,
            'event' => CompanyCreated::class,
        ], $sample->auditContext());

        // Rollback must prevent dispatchAfterCommit from emitting the domain event.
        try {
            DB::transaction(function (): void {
                CompanyCreated::dispatchAfterCommit(14, 'Rolled Back Co', 7);
                throw new RuntimeException('Simulated DB error.');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        Event::assertNotDispatched(CompanyCreated::class);

        $this->expectException(InvalidArgumentException::class);
        new class(0) extends TenantDomainEvent {};
    }

    public function test_onboarding_dispatches_company_created_and_auto_discovered_listener_logs_structured_context(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Event::fake([CompanyCreated::class]);

        $membership = app(CompanyOnboardingService::class)->createCompanyForUser($user, [
            'name' => 'Apex Facility Group',
        ]);

        Event::assertDispatched(
            CompanyCreated::class,
            static fn (CompanyCreated $event): bool => $event->companyId === $membership->company_id
                && $event->companyName === 'Apex Facility Group'
                && $event->actorUserId === $user->id,
        );
        Event::assertListening(CompanyCreated::class, LogCompanyCreated::class);
    }

    public function test_log_company_created_listener_records_structured_tenant_audit_entry(): void
    {
        Log::spy();

        $event = new CompanyCreated(22, 'Summit Plant Services', 9);
        app(LogCompanyCreated::class)->handle($event);

        Log::shouldHaveReceived('info')
            ->once()
            ->with('Company workspace created.', [
                'company_id' => 22,
                'actor_user_id' => 9,
                'event' => CompanyCreated::class,
                'company_name' => 'Summit Plant Services',
            ]);
    }
}
