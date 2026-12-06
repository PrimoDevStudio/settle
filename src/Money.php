<?php

namespace Settle;

final class Money
{
    private const SYMBOLS = [
        'NGN' => '₦',
        'GHS' => 'GH₵',
        'ZAR' => 'R',
        'KES' => 'KSh ',
        'USD' => '$',
        'XOF' => 'CFA ',
        'EGP' => 'E£',
    ];

    /**
     * Format an amount in the smallest unit (kobo, cents) for display.
     * Whole amounts drop the decimals.
     */
    public static function format(int $amount, string $currency): string
    {
        $major = $amount / 100;
        $decimals = $amount % 100 === 0 ? 0 : 2;
        $symbol = self::SYMBOLS[strtoupper($currency)] ?? strtoupper($currency).' ';

        return $symbol.number_format($major, $decimals);
    }
}
