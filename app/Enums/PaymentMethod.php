<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case BankTransfer = 'bank_transfer';
    case Cheque = 'cheque';
    case Cash = 'cash';
    case MobileBanking = 'mobile_banking';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Bank Transfer',
            self::Cheque => 'Cheque',
            self::Cash => 'Cash',
            self::MobileBanking => 'Mobile Banking',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<string>
     */
    public static function returnValues(): array
    {
        return [
            self::BankTransfer->value,
            self::Cheque->value,
            self::Cash->value,
        ];
    }
}
