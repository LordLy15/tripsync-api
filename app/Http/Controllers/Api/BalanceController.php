<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpenseSplit;
use App\Models\Trip;
use App\Services\BalanceCalculator;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BalanceController extends Controller
{
    use ApiResponse;

    protected BalanceCalculator $balanceCalculator;

    public function __construct(BalanceCalculator $balanceCalculator)
    {
        $this->balanceCalculator = $balanceCalculator;
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $balances = $this->balanceCalculator->calculateBalances($trip);
        $settlements = $this->balanceCalculator->calculateSettlements($trip);

        return $this->data([
            'balances' => $balances,
            'settlements' => $settlements,
            'base_currency' => $trip->base_currency,
        ]);
    }

    public function simplified(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $settlements = $this->balanceCalculator->calculateSettlements($trip);

        return $this->data([
            'settlements' => $settlements,
            'base_currency' => $trip->base_currency,
        ]);
    }

    public function settle(Request $request, int $id): JsonResponse
    {
        $split = ExpenseSplit::with(['expense.trip', 'user'])->find($id);

        if (!$split) {
            return $this->notFound('Expense split not found');
        }

        if (!$split->expense->trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        if ($split->is_settled) {
            return $this->error('This split is already settled', 400);
        }

        $split->settle();

        return $this->success([
            'id' => $split->id,
            'is_settled' => true,
            'settled_at' => $split->settled_at->toIso8601String(),
        ], 'Split settled successfully');
    }
}
