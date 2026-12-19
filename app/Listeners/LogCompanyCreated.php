<?php

namespace App\Listeners;

use App\Events\CompanyCreated;

class LogCompanyCreated extends TenantEventListener
{
    public function handle(CompanyCreated $event): void
    {
        $this->logEvent($event, 'Company workspace created.', [
            'company_name' => $event->companyName,
        ]);
    }
}
