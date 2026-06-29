<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $plannedStart = $this->planned_start instanceof \DateTimeInterface
            ? $this->planned_start->format('H:i')
            : substr($this->planned_start, 0, 5);
        $plannedEnd = $this->planned_end instanceof \DateTimeInterface
            ? $this->planned_end->format('H:i')
            : substr($this->planned_end, 0, 5);

        $actualStart = $this->actual_start
            ? ($this->actual_start instanceof \DateTimeInterface
                ? $this->actual_start->format('H:i')
                : substr($this->actual_start, 0, 5))
            : null;

        $actualEnd = $this->actual_end
            ? ($this->actual_end instanceof \DateTimeInterface
                ? $this->actual_end->format('H:i')
                : substr($this->actual_end, 0, 5))
            : null;

        // Calculate time variance
        $timeVarianceMinutes = null;
        if ($actualStart && $actualEnd) {
            $plannedDuration = strtotime($plannedEnd) - strtotime($plannedStart);
            $actualDuration = strtotime($actualEnd) - strtotime($actualStart);
            $timeVarianceMinutes = round(($actualDuration - $plannedDuration) / 60, 1);
        }

        return [
            'id' => $this->id,
            'schedule_id' => $this->schedule_id,
            'name' => $this->name,
            'notes' => $this->notes,

            // Planned times
            'planned_start' => $plannedStart,
            'planned_end' => $plannedEnd,
            'planned_time_range' => $plannedStart . ' - ' . $plannedEnd,
            'planned_duration_minutes' => round((strtotime($plannedEnd) - strtotime($plannedStart)) / 60),

            // Actual times
            'actual_start' => $actualStart,
            'actual_end' => $actualEnd,
            'actual_time_range' => $actualStart && $actualEnd ? $actualStart . ' - ' . $actualEnd : null,
            'actual_duration_minutes' => $actualStart && $actualEnd
                ? round((strtotime($actualEnd) - strtotime($actualStart)) / 60)
                : null,

            // Status
            'status' => $this->status,
            'is_pending' => $this->status === 'pending',
            'is_done' => $this->status === 'done',
            'is_not_done' => $this->status === 'not_done',

            // Time tracking
            'has_actual_times' => $actualStart !== null && $actualEnd !== null,
            'time_variance_minutes' => $timeVarianceMinutes,
            'is_on_time' => $timeVarianceMinutes !== null ? $timeVarianceMinutes <= 0 : null,
            'is_overtime' => $timeVarianceMinutes !== null ? $timeVarianceMinutes > 0 : null,

            // Expense link
            'expense' => $this->when($this->relationLoaded('expense') && $this->expense, function () {
                return new ExpenseResource($this->expense);
            }),
            'has_expense' => $this->expense !== null,

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
