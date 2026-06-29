<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trip\StoreTripRequest;
use App\Http\Requests\Trip\UpdateTripRequest;
use App\Http\Resources\TripMemberResource;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use App\Models\TripBudget;
use App\Models\TripMember;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $trips = $request->user()
            ->trips()
            ->with(['owner', 'tripMembers.user'])
            ->withCount(['expenses', 'tripMembers'])
            ->orderByDesc('created_at')
            ->get();

        return $this->data(TripResource::collection($trips));
    }

    public function store(StoreTripRequest $request): JsonResponse
    {
        $trip = Trip::create([
            'name' => $request->name,
            'description' => $request->description,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'base_currency' => $request->base_currency,
            'owner_id' => $request->user()->id,
        ]);

        // Add creator as owner member
        TripMember::create([
            'trip_id' => $trip->id,
            'user_id' => $request->user()->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        // Save budget if provided
        if ($request->has('budget_plan')) {
            TripBudget::create([
                'trip_id' => $trip->id,
                'total_budget' => $request->budget_plan,
            ]);
        }

        $trip->load(['owner', 'tripMembers.user']);

        return $this->created(new TripResource($trip), 'Trip created successfully');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $trip = Trip::with(['owner', 'tripMembers.user'])
            ->withCount(['expenses', 'tripMembers'])
            ->find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        return $this->data(new TripResource($trip));
    }

    public function update(UpdateTripRequest $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isOwner($request->user())) {
            return $this->error('Only the owner can update this trip', 403);
        }

        $trip->update($request->validated());
        $trip->load(['owner', 'tripMembers.user']);

        return $this->success(new TripResource($trip), 'Trip updated successfully');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isOwner($request->user())) {
            return $this->error('Only the owner can delete this trip', 403);
        }

        $trip->delete();

        return $this->success(null, 'Trip deleted successfully');
    }

    public function join(Request $request): JsonResponse
    {
        $request->validate([
            'invite_code' => ['required', 'string', 'size:6'],
        ]);

        $trip = Trip::where('invite_code', strtoupper($request->invite_code))->first();

        if (!$trip) {
            return $this->error('Invalid invite code', 404);
        }

        if ($trip->isMember($request->user())) {
            return $this->error('You are already a member of this trip', 400);
        }

        TripMember::create([
            'trip_id' => $trip->id,
            'user_id' => $request->user()->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $trip->load(['owner', 'tripMembers.user']);

        return $this->success(new TripResource($trip), 'Joined trip successfully');
    }

    public function members(Request $request, int $id): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $members = $trip->tripMembers()->with('user')->get();

        return $this->data(TripMemberResource::collection($members));
    }

    public function removeMember(Request $request, int $id, int $userId): JsonResponse
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isOwner($request->user())) {
            return $this->error('Only the owner can remove members', 403);
        }

        if ($trip->owner_id === $userId) {
            return $this->error('Cannot remove the owner from the trip', 400);
        }

        $member = $trip->tripMembers()->where('user_id', $userId)->first();

        if (!$member) {
            return $this->error('Member not found in this trip', 404);
        }

        $member->delete();

        return $this->success(null, 'Member removed successfully');
    }
}
