<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CurrencyService
{
    protected static string $baseUrl = 'https://api.frankfurter.app';

    public static function syncRates(): bool
    {
        try {
            // Fetch rates with EUR as base
            $response = Http::get(self::$baseUrl . '/latest?from=EUR');

            if ($response->successful()) {
                $data = $response->json();

                // Frankfurter returns rates as "1 EUR = X currency"
                $eurToUsd = $data['rates']['USD'] ?? 1.0; // 1 EUR = X USD

                // Store USD: 1 USD = 1 USD
                Currency::updateOrCreate(
                    ['code' => 'USD'],
                    ['name' => 'US Dollar', 'rate_to_usd' => 1.0]
                );

                // Store EUR: 1 EUR = eurToUsd USD
                Currency::updateOrCreate(
                    ['code' => 'EUR'],
                    ['name' => 'Euro', 'rate_to_usd' => (float) $eurToUsd]
                );

                // Store all other currencies
                foreach ($data['rates'] as $code => $ratePerEur) {
                    if ($code === 'USD') continue; // Already stored

                    // ratePerEur = how many currency units per 1 EUR
                    // rateToUsd = how many USD per 1 currency unit
                    // = (1 EUR in USD) / (1 EUR in this currency)
                    // = eurToUsd / ratePerEur
                    $rateToUsd = (float) $eurToUsd / (float) $ratePerEur;

                    Currency::updateOrCreate(
                        ['code' => $code],
                        [
                            'name' => self::getCurrencyName($code),
                            'rate_to_usd' => $rateToUsd,
                        ]
                    );
                }

                // Clear cached currency rates
                Cache::flush();

                return true;
            }

            return false;
        } catch (\Exception $e) {
            report($e);
            return false;
        }
    }

    public static function getRate(string $currencyCode): ?float
    {
        // Check if USD (base)
        if ($currencyCode === 'USD') {
            return 1.0;
        }

        return Cache::remember("currency_rate_{$currencyCode}", 3600, function () use ($currencyCode) {
            $currency = Currency::where('code', $currencyCode)->first();
            return $currency?->rate_to_usd;
        });
    }

    public static function convert(float $amount, string $from, string $to): float
    {
        $fromRate = self::getRate($from);
        $toRate = self::getRate($to);

        if (!$fromRate || !$toRate) {
            return $amount;
        }

        // Rates are "1 unit = X USD"
        // Convert to USD first, then to target currency
        $amountInUsd = $amount * $fromRate;
        return round($amountInUsd / $toRate, 2);
    }

    public static function getSupportedCurrencies(): array
    {
        return Cache::remember('supported_currencies', 86400, function () {
            return Currency::orderBy('code')->get()->map(function ($currency) {
                return [
                    'code' => $currency->code,
                    'name' => $currency->name,
                    'rate_to_usd' => (float) $currency->rate_to_usd,
                ];
            })->toArray();
        });
    }

    protected static function getCurrencyName(string $code): string
    {
        $names = [
            'AUD' => 'Australian Dollar',
            'BGN' => 'Bulgarian Lev',
            'BRL' => 'Brazilian Real',
            'CAD' => 'Canadian Dollar',
            'CHF' => 'Swiss Franc',
            'CNY' => 'Chinese Yuan',
            'CZK' => 'Czech Koruna',
            'DKK' => 'Danish Krone',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'HKD' => 'Hong Kong Dollar',
            'HUF' => 'Hungarian Forint',
            'IDR' => 'Indonesian Rupiah',
            'ILS' => 'Israeli Shekel',
            'INR' => 'Indian Rupee',
            'ISK' => 'Icelandic Krona',
            'JPY' => 'Japanese Yen',
            'KRW' => 'South Korean Won',
            'MXN' => 'Mexican Peso',
            'MYR' => 'Malaysian Ringgit',
            'NOK' => 'Norwegian Krone',
            'NZD' => 'New Zealand Dollar',
            'PHP' => 'Philippine Peso',
            'PLN' => 'Polish Zloty',
            'RON' => 'Romanian Leu',
            'SEK' => 'Swedish Krona',
            'SGD' => 'Singapore Dollar',
            'THB' => 'Thai Baht',
            'TRY' => 'Turkish Lira',
            'USD' => 'US Dollar',
            'ZAR' => 'South African Rand',
        ];

        return $names[$code] ?? $code;
    }
}
