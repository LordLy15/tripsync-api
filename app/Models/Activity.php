<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'name',
        'planned_start',
        'planned_end',
        'actual_start',
        'actual_end',
        'status',
        'notes',
    ];

    protected $casts = [
        'planned_start' => 'datetime:H:i',
        'planned_end' => 'datetime:H:i',
        'actual_start' => 'datetime:H:i',
        'actual_end' => 'datetime:H:i',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE = 'done';
    public const STATUS_NOT_DONE = 'not_done';

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function expense(): HasOne
    {
        return $this->hasOne(Expense::class);
    }

    /**
     * Calculate time variance in minutes
     * Positive = overtime/late, Negative = early/on-time
     */
    public function getTimeVarianceMinutes(): ?float
    {
        if ($this->actual_start === null || $this->actual_end === null) {
            return null;
        }

        $plannedStart = strtotime($this->planned_start);
        $plannedEnd = strtotime($this->planned_end);
        $actualStart = strtotime($this->actual_start);
        $actualEnd = strtotime($this->actual_end);

        $plannedDuration = $plannedEnd - $plannedStart;
        $actualDuration = $actualEnd - $actualStart;

        // Variance in minutes (positive = overtime, negative = early)
        return ($actualDuration - $plannedDuration) / 60;
    }

    /**
     * Check if activity is on time or late
     */
    public function isOnTime(): ?bool
    {
        $variance = $this->getTimeVarianceMinutes();
        if ($variance === null) {
            return null;
        }
        return $variance <= 0;
    }

    /**
     * Check if activity duration matches plan
     */
    public function isDurationOnTrack(): ?bool
    {
        $variance = $this->getTimeVarianceMinutes();
        if ($variance === null) {
            return null;
        }
        // Within 15 minutes tolerance
        return abs($variance) <= 15;
    }

    /**
     * Format planned time range
     */
    public function getPlannedTimeRange(): string
    {
        return substr($this->planned_start, 0, 5) . ' - ' . substr($this->planned_end, 0, 5);
    }

    /**
     * Format actual time range
     */
    public function getActualTimeRange(): ?string
    {
        if ($this->actual_start === null || $this->actual_end === null) {
            return null;
        }
        return substr($this->actual_start, 0, 5) . ' - ' . substr($this->actual_end, 0, 5);
    }
}
