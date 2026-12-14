<?php

namespace App\Support;

use App\Models\Setting;

class Money
{
    /** Currencies a course can be priced in, plus the platform default. */
    public static function courseCurrencies(?string $current = null): array
    {
        return array_values(array_unique(array_filter([self::defaultCurrency(), 'SDG', 'USD', $current])));
    }

    public static function defaultCurrency(): string
    {
        return (string) Setting::get('branding.default_currency', config('platform.default_currency'));
    }

    /**
     * Sum a money column separately for each currency ("1,000.00 SDG · 20.00 USD"):
     * amounts in different currencies must never be added together.
     */
    public static function totals($query, string $column = 'amount', string $currencyColumn = 'currency'): string
    {
        $totals = $query->toBase()
            ->selectRaw("{$currencyColumn} as money_currency, sum({$column}) as money_total")
            ->groupBy($currencyColumn)
            ->pluck('money_total', 'money_currency');

        return self::format($totals->all());
    }

    /** @param  array<string, float|string>  $totals  keyed by currency */
    public static function format(array $totals): string
    {
        if ($totals === []) {
            $totals = [self::defaultCurrency() => 0];
        }

        return collect($totals)
            ->map(fn ($total, $currency) => number_format((float) $total, 2).' '.$currency)
            ->implode(' · ');
    }
}