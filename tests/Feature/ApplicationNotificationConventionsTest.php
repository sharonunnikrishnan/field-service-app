<?php

namespace Tests\Feature;

use App\Concerns\NotifiesUsers;
use App\Models\User;
use App\Notifications\TenantNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationNotificationConventionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifies_users_trait_dispatches_standardized_flux_toasts_and_session_flashes(): void
    {
        $component = new class extends Component
        {
            use NotifiesUsers;

            public function triggerAll(): void
            {
                $this->notifySuccess('Saved cleanly.', 'Completed');
                $this->notifyError('Failed check.', 'Blocked');
                $this->notifyWarning('Low stock warning.');
                $this->notifyInfo('Sync queued.');
            }

            public function triggerRedirectFlash(): void
            {
                $this->flashSuccess('Redirect complete.');
                $this->redirect('/dashboard', navigate: true);
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        Livewire::test($component::class)
            ->call('triggerAll')
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Saved cleanly.', 'heading' => 'Completed'],
                dataset: ['variant' => 'success'],
            )
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Failed check.', 'heading' => 'Blocked'],
                dataset: ['variant' => 'danger'],
            )
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Low stock warning.'],
                dataset: ['variant' => 'warning'],
            )
            ->assertDispatched(
                'toast-show',
                duration: 5000,
                slots: ['text' => 'Sync queued.'],
                dataset: [],
            )
            ->call('triggerRedirectFlash')
            ->assertRedirect('/dashboard');

        $this->assertSame('Redirect complete.', session('success'));
    }

    public function test_tenant_notification_base_enforces_mail_channel_after_commit_queueing_and_company_id(): void
    {
        Notification::fake();

        $user = User::factory()->create(['status' => 'active']);

        $notification = new class(15, 'Acme Facilities') extends TenantNotification
        {
            public function __construct(int $companyId, public string $companyName)
            {
                parent::__construct($companyId);
            }

            public function toMail(object $notifiable): MailMessage
            {
                return (new MailMessage)
                    ->subject($this->mailSubject('Work Order Assigned', $this->companyName))
                    ->line('A new work order was assigned to you.');
            }
        };

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertTrue($notification->afterCommit);
        $this->assertSame(15, $notification->companyId);
        $this->assertSame(['mail'], $notification->via($user));
        $this->assertSame('[Acme Facilities] Work Order Assigned', $notification->toMail($user)->subject);
        $this->assertSame(15, $notification->auditContext()['company_id']);

        $user->notify($notification);

        Notification::assertSentTo(
            $user,
            $notification::class,
            static fn (TenantNotification $sent): bool => $sent->companyId === 15,
        );

        $this->expectException(InvalidArgumentException::class);

        new class(0) extends TenantNotification {};
    }
}
