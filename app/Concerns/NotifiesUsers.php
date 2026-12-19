<?php

namespace App\Concerns;

use Flux\Flux;

trait NotifiesUsers
{
    protected function notifySuccess(string $message, ?string $heading = null): void
    {
        Flux::toast(
            text: $message,
            heading: $heading,
            variant: 'success',
        );
    }

    protected function notifyError(string $message, ?string $heading = null): void
    {
        Flux::toast(
            text: $message,
            heading: $heading,
            variant: 'danger',
        );
    }

    protected function notifyWarning(string $message, ?string $heading = null): void
    {
        Flux::toast(
            text: $message,
            heading: $heading,
            variant: 'warning',
        );
    }

    protected function notifyInfo(string $message, ?string $heading = null): void
    {
        Flux::toast(
            text: $message,
            heading: $heading,
        );
    }

    protected function flashSuccess(string $message): void
    {
        session()->flash('success', $message);
    }

    protected function flashError(string $message): void
    {
        session()->flash('error', $message);
    }

    protected function flashWarning(string $message): void
    {
        session()->flash('warning', $message);
    }

    protected function flashInfo(string $message): void
    {
        session()->flash('info', $message);
    }
}
