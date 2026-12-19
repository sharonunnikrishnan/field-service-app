<?php

namespace App\Concerns;

use App\Livewire\LivewireEvents;

trait DispatchesTenantEvents
{
    /**
     * @param  array<string, mixed>  $payload
     */
    protected function dispatchOpenModal(string $moduleOrEvent, array $payload = []): void
    {
        $event = str_starts_with($moduleOrEvent, 'open-')
            ? $moduleOrEvent
            : LivewireEvents::openModal($moduleOrEvent);

        $this->dispatch($event, ...$payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function dispatchRefreshListing(string $moduleOrEvent, array $payload = []): void
    {
        $event = str_starts_with($moduleOrEvent, 'refresh-')
            ? $moduleOrEvent
            : LivewireEvents::refreshListing($moduleOrEvent);

        $this->dispatch($event, ...$payload);
    }

    protected function dispatchRecordSaved(string $module, int $recordId, ?int $companyId = null): void
    {
        $payload = array_filter([
            'id' => $recordId,
            'companyId' => $companyId,
        ], static fn (mixed $value): bool => $value !== null);

        $this->dispatch(LivewireEvents::recordSaved($module), ...$payload);
        $this->dispatch(LivewireEvents::refreshListing($module));
    }

    protected function dispatchRecordDeleted(string $module, int $recordId, ?int $companyId = null): void
    {
        $payload = array_filter([
            'id' => $recordId,
            'companyId' => $companyId,
        ], static fn (mixed $value): bool => $value !== null);

        $this->dispatch(LivewireEvents::recordDeleted($module), ...$payload);
        $this->dispatch(LivewireEvents::refreshListing($module));
    }

    protected function dispatchCompanySwitched(int $companyId): void
    {
        $this->dispatch(LivewireEvents::COMPANY_SWITCHED, companyId: $companyId);
    }
}
