<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripCurrency;
use App\Models\Currency;
use App\Services\CurrencyService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $currencies = CurrencyService::getSupportedCurrencies();
        return $this->data($currencies);
    }

    public function tripCurrencies(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $defaultRates = CurrencyService::getSupportedCurrencies();
        $customRates = $trip->currencies()->get()->keyBy('currency_code');

        $rates = [];
        foreach ($defaultRates as $rate) {
            $code = $rate['code'];
            $rates[] = [
                'code' => $code,
                'name' => $rate['name'],
                'rate_to_usd' => $rate['rate_to_usd'],
                'is_custom' => isset($customRates[$code]),
                'custom_rate' => $customRates[$code]?->custom_rate,
            ];
        }

        return $this->data([
            'base_currency' => $trip->base_currency,
            'rates' => $rates,
        ]);
    }

    public function setCustomRate(Request $request, int $tripId, string $code): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isOwner($request->user())) {
            return $this->error('Only the owner can set custom rates', 403);
        }

        $validated = $request->validate([
            'rate' => ['required', 'numeric', 'min:0.000001'],
        ]);

        $currency = Currency::where('code', $code)->first();

        if (!$currency) {
            return $this->error('Currency not found', 404);
        }

        TripCurrency::updateOrCreate(
            ['trip_id' => $trip->id, 'currency_code' => $code],
            ['custom_rate' => $validated['rate']]
        );

        return $this->success([
            'currency_code' => $code,
            'custom_rate' => (float) $validated['rate'],
        ], 'Custom rate set successfully');
    }

    public function removeCustomRate(Request $request, int $tripId, string $code): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isOwner($request->user())) {
            return $this->error('Only the owner can remove custom rates', 403);
        }

        TripCurrency::where('trip_id', $trip->id)
            ->where('currency_code', $code)
            ->delete();

        return $this->success(null, 'Custom rate removed successfully');
    }
}
