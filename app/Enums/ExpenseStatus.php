<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Recorded = 'recorded';
    case Verified = 'verified';
    case Flagged = 'flagged';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Recorded',
            self::Verified => 'Verified',
            self::Flagged => 'Flagged',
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
