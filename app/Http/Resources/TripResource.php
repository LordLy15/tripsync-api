<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'base_currency' => $this->base_currency,
            'invite_code' => $this->when(
                $request->user() && $this->isOwner($request->user()),
                $this->invite_code
            ),
            'owner' => new UserResource($this->whenLoaded('owner')),
            'members' => TripMemberResource::collection($this->whenLoaded('tripMembers')),
            'member_count' => $this->when(!$this->relationLoaded('tripMembers'), $this->tripMembers()->count()),
            'expense_count' => $this->when(!$this->relationLoaded('expenses'), $this->expenses()->count()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
