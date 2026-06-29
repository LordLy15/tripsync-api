<?php

namespace Tests\Unit;

use App\Models\Currency;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CurrencyServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear all caches
        Cache::forget('supported_currencies');
        Cache::forget('currency_rate_USD');
        Cache::forget('currency_rate_EUR');
        Cache::forget('currency_rate_IDR');
    }

    protected function createTestCurrencies(): void
    {
        // Create currencies with known rates for testing
        Currency::create(['code' => 'USD', 'name' => 'US Dollar', 'rate_to_usd' => 1.0]);
        Currency::create(['code' => 'EUR', 'name' => 'Euro', 'rate_to_usd' => 1.13]);
        Currency::create(['code' => 'IDR', 'name' => 'Indonesian Rupiah', 'rate_to_usd' => 0.0000625]);
    }

    public function test_converts_between_currencies(): void
    {
        $this->createTestCurrencies();

        // 100 USD -> EUR: 100 * (1.0/1.13) = 88.5
        $result = CurrencyService::convert(100, 'USD', 'EUR');

        $this->assertEquals(88.5, round($result, 1));
    }

    public function test_converts_same_currency_returns_same_amount(): void
    {
        $this->createTestCurrencies();

        $result = CurrencyService::convert(100, 'USD', 'USD');

        $this->assertEquals(100.0, $result);
    }

    public function test_get_rate_returns_correct_rate(): void
    {
        $this->createTestCurrencies();

        $rate = CurrencyService::getRate('EUR');

        $this->assertEquals(1.13, $rate);
    }

    public function test_get_rate_for_usd_returns_one(): void
    {
        $this->createTestCurrencies();

        $rate = CurrencyService::getRate('USD');

        $this->assertEquals(1.0, $rate);
    }

    public function test_get_supported_currencies_returns_array(): void
    {
        $this->createTestCurrencies();

        $currencies = CurrencyService::getSupportedCurrencies();

        $this->assertIsArray($currencies);
        $this->assertGreaterThan(0, count($currencies));
    }

    public function test_converts_idr_to_usd(): void
    {
        $this->createTestCurrencies();

        // With rate 0.0000625: 1000000 IDR * 0.0000625 = 62.5 USD
        $result = CurrencyService::convert(1000000, 'IDR', 'USD');

        // Allow for floating point precision
        $this->assertEqualsWithDelta(62.5, $result, 1.0);
    }

    public function test_conversion_with_different_rates(): void
    {
        // Test with specific rates
        Currency::truncate();
        Cache::forget('supported_currencies');

        Currency::create(['code' => 'USD', 'name' => 'US Dollar', 'rate_to_usd' => 1.0]);
        Currency::create(['code' => 'GBP', 'name' => 'British Pound', 'rate_to_usd' => 1.27]);

        // 100 USD -> GBP: 100 * (1.0/1.27) = 78.74
        $result = CurrencyService::convert(100, 'USD', 'GBP');

        $this->assertEquals(78.74, round($result, 2));
    }
}
