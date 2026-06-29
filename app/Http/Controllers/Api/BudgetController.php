<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripBudgetResource;
use App\Models\Expense;
use App\Models\Trip;
use App\Models\TripBudget;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    use ApiResponse;

    public function show(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $budget = $trip->budget;

        if (!$budget) {
            return $this->data(null, 'No budget set for this trip');
        }

        return $this->data(new TripBudgetResource($budget));
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'total_budget' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $budget = TripBudget::updateOrCreate(
            ['trip_id' => $id],
            [
                'total_budget' => $validated['total_budget'],
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return $this->created(new TripBudgetResource($budget), 'Budget saved successfully');
    }

    public function budgetVsReal(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $budget = $trip->budget;
        $totalBudget = $budget ? (float) $budget->total_budget : 0;
        $totalRealita = (float) Expense::where('trip_id', $id)->sum('amount');

        $categoryBreakdown = Expense::where('trip_id', $id)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get()
            ->mapWithKeys(fn($item) => [$item->category => (float) $item->total]);

        $percentageUsed = $totalBudget > 0 ? ($totalRealita / $totalBudget) * 100 : 0;
        if ($percentageUsed >= 100) {
            $status = 'over_budget';
        } elseif ($percentageUsed >= 80) {
            $status = 'warning';
        } else {
            $status = 'on_track';
        }

        return $this->data([
            'total_budget' => $totalBudget,
            'total_realita' => $totalRealita,
            'percentage_used' => round($percentageUsed, 2),
            'status' => $status,
            'category_breakdown' => $categoryBreakdown,
            'currency' => $trip->base_currency,
        ]);
    }
}
