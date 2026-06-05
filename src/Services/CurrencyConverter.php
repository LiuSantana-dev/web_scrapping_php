<?php

namespace App\Services;

class CurrencyConverter
{
    // Fixed rates — for real-time precision use: https://open.er-api.com/v6/latest/{from}
    private const RATES = [
        'USD' => ['EUR' => 0.92],
        'EUR' => ['USD' => 1.09],
    ];

    public function convert(float $amount, string $from, string $to): float
    {
        if ($from === $to) {
            return $amount;
        }

        $rate = self::RATES[$from][$to] ?? null;

        if ($rate === null) {
            throw new \InvalidArgumentException("No exchange rate available for $from → $to");
        }

        return round($amount * $rate, 2);
    }
}
