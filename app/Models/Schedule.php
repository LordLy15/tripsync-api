<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'day_label',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->orderBy('planned_start');
    }

    /**
     * Calculate summary statistics for this day's activities
     */
    public function getSummary(): array
    {
        $activities = $this->activities;

        $pending = $activities->where('status', 'pending')->count();
        $done = $activities->where('status', 'done')->count();
        $notDone = $activities->where('status', 'not_done')->count();

        // Calculate time variance
        $totalVariance = 0;
        $activitiesWithActual = $activities->filter(function ($activity) {
            return $activity->actual_start !== null && $activity->actual_end !== null;
        });

        foreach ($activitiesWithActual as $activity) {
            $plannedStart = strtotime($activity->planned_start);
            $plannedEnd = strtotime($activity->planned_end);
            $actualStart = strtotime($activity->actual_start);
            $actualEnd = strtotime($activity->actual_end);

            $plannedDuration = $plannedEnd - $plannedStart;
            $actualDuration = $actualEnd - $actualStart;

            // Variance in minutes (positive = overtime, negative = early)
            $totalVariance += ($actualDuration - $plannedDuration) / 60;
        }

        return [
            'total_activities' => $activities->count(),
            'pending' => $pending,
            'done' => $done,
            'not_done' => $notDone,
            'time_variance_minutes' => round($totalVariance, 1),
        ];
    }
}
