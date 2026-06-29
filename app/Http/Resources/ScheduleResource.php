<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_id' => $this->trip_id,
            'day_label' => $this->day_label,
            'date' => $this->date->format('Y-m-d'),
            'date_display' => $this->date->format('D, M d'),
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
            'summary' => $this->when($this->relationLoaded('activities'), function () {
                return $this->resource->getSummary();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
