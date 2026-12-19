<?php

namespace App\Enums;

enum CompanyRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Technician = 'technician';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::Technician => 'Technician',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Full company ownership, billing settings, user & role governance, and all operational permissions.',
            self::Admin => 'Full operational and team administration across the company workspace.',
            self::Manager => 'Dispatch, CRM, work orders, inventory, quotations, invoices, purchasing, and operational expenses.',
            self::Technician => 'Field execution: assigned work orders, service reports, and read-only asset/inventory visibility.',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Owner => 400,
            self::Admin => 300,
            self::Manager => 200,
            self::Technician => 100,
        };
    }

    public function isPrivileged(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function isAtLeast(self $minimumRole): bool
    {
        return $this->rank() >= $minimumRole->rank();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }
}
