<?php

namespace App\Livewire;

use Illuminate\Support\Str;
use InvalidArgumentException;

final class LivewireEvents
{
    public const COMPANY_SWITCHED = 'company-switched';

    public const ROLE_MODAL_OPEN = 'open-role-modal';

    public const ROLE_PERMISSIONS_MODAL_OPEN = 'open-role-permissions-modal';

    public const ROLE_LISTING_REFRESH = 'refresh-role-listing';

    public const MEMBERSHIP_LISTING_REFRESH = 'refresh-membership-listing';

    public const DASHBOARD_REFRESH = 'refresh-dashboard';

    public const WORK_ORDER_UPDATED = 'work-order-updated';

    public const INVENTORY_UPDATED = 'inventory-updated';

    public const INVOICE_UPDATED = 'invoice-updated';

    public const MODAL_CLOSE = 'close-modal';

    public static function openModal(string $module): string
    {
        return 'open-'.self::normalizeModule($module).'-modal';
    }

    public static function refreshListing(string $module): string
    {
        return 'refresh-'.self::normalizeModule($module).'-listing';
    }

    public static function recordSaved(string $module): string
    {
        return self::normalizeModule($module).'-saved';
    }

    public static function recordDeleted(string $module): string
    {
        return self::normalizeModule($module).'-deleted';
    }

    public static function confirmDelete(string $module): string
    {
        return 'delete-'.self::normalizeModule($module);
    }

    private static function normalizeModule(string $module): string
    {
        $kebab = Str::kebab(trim($module));

        if ($kebab === '') {
            throw new InvalidArgumentException('A non-empty module name is required to resolve a Livewire event.');
        }

        return $kebab;
    }
}
