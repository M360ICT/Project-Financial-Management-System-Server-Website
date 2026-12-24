<?php

namespace App\Enums;

enum AssignmentRole: string
{
    case LeadAccountant = 'lead_accountant';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::LeadAccountant => 'Lead Accountant',
            self::Accountant => 'Accountant',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
