<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SettlementProposalResource;
use App\Models\SettlementProposal;
use App\Models\Trip;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    use ApiResponse;

    public function index(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $settlements = SettlementProposal::with(['fromUser', 'toUser'])
            ->where('trip_id', $tripId)
            ->where('status', 'proposed')
            ->get();

        return $this->data(SettlementProposalResource::collection($settlements));
    }

    public function history(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $status = $request->query('status');

        $query = SettlementProposal::with(['fromUser', 'toUser'])
            ->where('trip_id', $tripId);

        if ($status) {
            $query->where('status', $status);
        }

        $settlements = $query->orderBy('updated_at', 'desc')->get();

        return $this->data(SettlementProposalResource::collection($settlements));
    }

    public function store(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'to_user_id' => 'required|exists:users,id',
            'proposed_amount' => 'required|numeric|min:0',
        ]);

        if ($validated['to_user_id'] === $request->user()->id) {
            return $this->error('Cannot propose settlement to yourself', 400);
        }

        $settlement = SettlementProposal::create([
            'trip_id' => $tripId,
            'from_user_id' => $request->user()->id,
            'to_user_id' => $validated['to_user_id'],
            'proposed_amount' => $validated['proposed_amount'],
            'status' => 'proposed',
        ]);

        $settlement->load(['fromUser', 'toUser']);

        return $this->created(new SettlementProposalResource($settlement), 'Settlement proposed successfully');
    }

    public function confirm(Request $request, int $id): JsonResponse
    {
        $settlement = SettlementProposal::with(['trip', 'fromUser', 'toUser'])->find($id);

        if (!$settlement) {
            return $this->notFound('Settlement not found');
        }

        if ($settlement->to_user_id !== $request->user()->id) {
            return $this->error('Only the recipient can confirm this settlement', 403);
        }

        if ($settlement->status !== 'proposed') {
            return $this->error('This settlement has already been processed', 400);
        }

        $validated = $request->validate([
            'actual_amount' => 'required|numeric|min:0',
        ]);

        $settlement->confirm((float) $validated['actual_amount']);

        return $this->success(new SettlementProposalResource($settlement), 'Settlement confirmed successfully');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $settlement = SettlementProposal::find($id);

        if (!$settlement) {
            return $this->notFound('Settlement not found');
        }

        if ($settlement->from_user_id !== $request->user()->id) {
            return $this->error('Only the proposer can cancel this settlement', 403);
        }

        if ($settlement->status !== 'proposed') {
            return $this->error('This settlement has already been processed', 400);
        }

        $settlement->reject();

        return $this->success(new SettlementProposalResource($settlement), 'Settlement cancelled');
    }
}
