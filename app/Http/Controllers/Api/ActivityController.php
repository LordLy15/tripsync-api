<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\Expense;
use App\Models\Schedule;
use App\Models\Trip;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    use ApiResponse;

    /**
     * Add a new activity to a schedule
     */
    public function store(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = Schedule::with('trip')->find($scheduleId);

        if (!$schedule) {
            return $this->notFound('Schedule not found');
        }

        $trip = $schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'planned_start' => 'required|date_format:H:i',
            'planned_end' => 'required|date_format:H:i|after:planned_start',
            'notes' => 'nullable|string',
        ]);

        $activity = Activity::create([
            'schedule_id' => $scheduleId,
            'name' => $validated['name'],
            'planned_start' => $validated['planned_start'],
            'planned_end' => $validated['planned_end'],
            'notes' => $validated['notes'] ?? null,
            'status' => Activity::STATUS_PENDING,
        ]);

        return $this->created(new ActivityResource($activity), 'Activity created successfully');
    }

    /**
     * Get a specific activity
     */
    public function show(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with(['schedule.trip', 'expense'])->find($activityId);

        if (!$activity) {
            return $this->notFound('Activity not found');
        }

        $trip = $activity->schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        return $this->data(new ActivityResource($activity));
    }

    /**
     * Update activity details (Plan)
     */
    public function update(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with('schedule.trip')->find($activityId);

        if (!$activity) {
            return $this->notFound('Activity not found');
        }

        $trip = $activity->schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'planned_start' => 'sometimes|date_format:H:i',
            'planned_end' => 'sometimes|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        // Validate planned_end is after planned_start if both provided
        if (isset($validated['planned_start']) && isset($validated['planned_end'])) {
            if ($validated['planned_end'] <= $validated['planned_start']) {
                return $this->error('Planned end time must be after planned start time', 422);
            }
        }

        $activity->update($validated);

        return $this->data(new ActivityResource($activity->load('expense')), 'Activity updated successfully');
    }

    /**
     * Update actual time and status (Reality tracking)
     */
    public function updateActual(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with('schedule.trip')->find($activityId);

        if (!$activity) {
            return $this->notFound('Activity not found');
        }

        $trip = $activity->schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'actual_start' => 'nullable|date_format:H:i',
            'actual_end' => 'nullable|date_format:H:i',
            'status' => 'nullable|in:pending,done,not_done',
        ]);

        // Update only provided fields
        if (isset($validated['actual_start'])) {
            $activity->actual_start = $validated['actual_start'];
        }
        if (isset($validated['actual_end'])) {
            $activity->actual_end = $validated['actual_end'];
        }
        if (isset($validated['status'])) {
            $activity->status = $validated['status'];
        }

        $activity->save();

        return $this->data(new ActivityResource($activity->load('expense')), 'Activity actual times updated');
    }

    /**
     * Mark activity as done with optional expense
     */
    public function markDone(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with('schedule.trip')->find($activityId);

        if (!$activity) {
            return $this->notFound('Activity not found');
        }

        $trip = $activity->schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $validated = $request->validate([
            'actual_start' => 'nullable|date_format:H:i',
            'actual_end' => 'nullable|date_format:H:i',
            'status' => 'sometimes|in:done,not_done',
        ]);

        DB::transaction(function () use ($activity, $validated) {
            // Update activity
            if (isset($validated['actual_start'])) {
                $activity->actual_start = $validated['actual_start'];
            }
            if (isset($validated['actual_end'])) {
                $activity->actual_end = $validated['actual_end'];
            }
            $activity->status = $validated['status'] ?? Activity::STATUS_DONE;
            $activity->save();
        });

        return $this->data(new ActivityResource($activity->load('expense')), 'Activity marked as done');
    }

    /**
     * Delete an activity
     */
    public function destroy(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with('schedule.trip')->find($activityId);

        if (!$activity) {
            return $this->notFound('Activity not found');
        }

        $trip = $activity->schedule->trip;
        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $activity->delete();

        return $this->success(null, 'Activity deleted successfully');
    }
}
