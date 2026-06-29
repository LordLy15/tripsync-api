<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use App\Models\Trip;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use ApiResponse;

    /**
     * Get all schedules with activities for a trip
     */
    public function index(Request $request, int $tripId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $schedules = Schedule::where('trip_id', $tripId)
            ->with(['activities' => function ($query) {
                $query->orderBy('planned_start');
            }, 'activities.expense'])
            ->orderBy('date')
            ->get();

        return $this->data(ScheduleResource::collection($schedules));
    }

    /**
     * Create a new schedule (day)
     */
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
            'day_label' => 'required|string|max:50',
            'date' => 'required|date',
        ]);

        // Check if day already exists for this trip
        $existingDay = Schedule::where('trip_id', $tripId)
            ->where('day_label', $validated['day_label'])
            ->first();

        if ($existingDay) {
            return $this->error('Day with this label already exists', 422);
        }

        $schedule = Schedule::create([
            'trip_id' => $tripId,
            'day_label' => $validated['day_label'],
            'date' => $validated['date'],
        ]);

        return $this->created(new ScheduleResource($schedule->load('activities')), 'Schedule created successfully');
    }

    /**
     * Get a specific schedule
     */
    public function show(Request $request, int $tripId, int $scheduleId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $schedule = Schedule::where('trip_id', $tripId)
            ->with(['activities' => function ($query) {
                $query->orderBy('planned_start');
            }, 'activities.expense'])
            ->find($scheduleId);

        if (!$schedule) {
            return $this->notFound('Schedule not found');
        }

        return $this->data(new ScheduleResource($schedule));
    }

    /**
     * Update a schedule
     */
    public function update(Request $request, int $tripId, int $scheduleId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $schedule = Schedule::where('trip_id', $tripId)->find($scheduleId);

        if (!$schedule) {
            return $this->notFound('Schedule not found');
        }

        $validated = $request->validate([
            'day_label' => 'sometimes|string|max:50',
            'date' => 'sometimes|date',
        ]);

        $schedule->update($validated);

        return $this->data(new ScheduleResource($schedule->load('activities')), 'Schedule updated successfully');
    }

    /**
     * Delete a schedule
     */
    public function destroy(Request $request, int $tripId, int $scheduleId): JsonResponse
    {
        $trip = Trip::find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $schedule = Schedule::where('trip_id', $tripId)->find($scheduleId);

        if (!$schedule) {
            return $this->notFound('Schedule not found');
        }

        $schedule->delete();

        return $this->success(null, 'Schedule deleted successfully');
    }
}
