<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettlementProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_id' => $this->trip_id,
            'from_user' => $this->whenLoaded('fromUser', fn() => [
                'id' => $this->fromUser->id,
                'name' => $this->fromUser->name,
            ]),
            'to_user' => $this->whenLoaded('toUser', fn() => [
                'id' => $this->toUser->id,
                'name' => $this->toUser->name,
            ]),
            'proposed_amount' => (float) $this->proposed_amount,
            'actual_amount' => $this->actual_amount ? (float) $this->actual_amount : null,
            'status' => $this->status,
            'settled_at' => $this->settled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
