<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Trip;
use App\Services\ReceiptService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    use ApiResponse;

    protected ReceiptService $receiptService;

    public function __construct(ReceiptService $receiptService)
    {
        $this->receiptService = $receiptService;
    }

    public function index(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $query = $trip->expenses()->with(['payer', 'splits.user']);

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Filter by date range
        if ($request->has('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $expenses = $query->orderByDesc('created_at')->get();

        return $this->data(ExpenseResource::collection($expenses));
    }

    public function store(StoreExpenseRequest $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $splitAmount = round($request->amount / count($request->split_among), 2);

        $expense = Expense::create([
            'trip_id' => $trip->id,
            'payer_id' => $request->user()->id,
            'title' => $request->title,
            'amount' => $request->amount,
            'currency' => $request->currency,
            'category' => $request->category,
            'notes' => $request->notes,
            'location_lat' => $request->location_lat,
            'location_lng' => $request->location_lng,
            'location_name' => $request->location_name,
        ]);

        // Create splits
        foreach ($request->split_among as $userId) {
            ExpenseSplit::create([
                'expense_id' => $expense->id,
                'user_id' => $userId,
                'amount_owed' => $splitAmount,
            ]);
        }

        $expense->load(['payer', 'splits.user']);

        return $this->created(new ExpenseResource($expense), 'Expense created successfully');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $expense = Expense::with(['payer', 'splits.user', 'trip'])->find($id);

        if (!$expense) {
            return $this->notFound('Expense not found');
        }

        if (!$expense->trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        return $this->data(new ExpenseResource($expense));
    }

    public function update(UpdateExpenseRequest $request, int $id): JsonResponse
    {
        $expense = Expense::with(['trip', 'splits'])->find($id);

        if (!$expense) {
            return $this->notFound('Expense not found');
        }

        if (!$expense->trip->isOwner($request->user()) && $expense->payer_id !== $request->user()->id) {
            return $this->error('You do not have permission to update this expense', 403);
        }

        $expense->update($request->validated());

        // Update splits if split_among is provided
        if ($request->has('split_among')) {
            // Delete existing splits
            $expense->splits()->delete();

            // Create new splits
            $splitAmount = round($expense->amount / count($request->split_among), 2);
            foreach ($request->split_among as $userId) {
                ExpenseSplit::create([
                    'expense_id' => $expense->id,
                    'user_id' => $userId,
                    'amount_owed' => $splitAmount,
                ]);
            }
        }

        $expense->load(['payer', 'splits.user']);

        return $this->success(new ExpenseResource($expense), 'Expense updated successfully');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $expense = Expense::with('trip')->find($id);

        if (!$expense) {
            return $this->notFound('Expense not found');
        }

        if (!$expense->trip->isOwner($request->user()) && $expense->payer_id !== $request->user()->id) {
            return $this->error('You do not have permission to delete this expense', 403);
        }

        // Delete receipt if exists
        if ($expense->receipt_url) {
            try {
                $this->receiptService->delete($expense);
            } catch (\Exception $e) {
                // Continue with deletion even if receipt deletion fails
            }
        }

        $expense->delete();

        return $this->success(null, 'Expense deleted successfully');
    }

    public function uploadReceipt(Request $request, int $id): JsonResponse
    {
        $expense = Expense::with('trip')->find($id);

        if (!$expense) {
            return $this->notFound('Expense not found');
        }

        if (!$expense->trip->isOwner($request->user()) && $expense->payer_id !== $request->user()->id) {
            return $this->error('You do not have permission to upload receipt', 403);
        }

        $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpeg,png,pdf', 'max:5120'],
        ]);

        try {
            $url = $this->receiptService->upload($expense, $request->file('receipt'));
            return $this->success(['receipt_url' => $url], 'Receipt uploaded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (\Exception $e) {
            report($e);
            return $this->error('Failed to upload receipt', 500);
        }
    }
}
