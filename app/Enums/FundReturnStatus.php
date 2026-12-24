<?php

namespace App\Enums;

enum FundReturnStatus: string
{
    case Initiated = 'initiated';
    case Acknowledged = 'acknowledged';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Initiated',
            self::Acknowledged => 'Acknowledged',
            self::Rejected => 'Rejected',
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
