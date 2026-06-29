<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trip_id' => $this->trip_id,
            'payer' => new UserResource($this->whenLoaded('payer')),
            'payer_id' => $this->payer_id,
            'payer_name' => $this->payer?->name,
            'title' => $this->title,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'category' => $this->category,
            'notes' => $this->notes,
            'location' => $this->location_lat && $this->location_lng ? [
                'lat' => (float) $this->location_lat,
                'lng' => (float) $this->location_lng,
                'name' => $this->location_name,
            ] : null,
            'receipt_url' => $this->receipt_url,
            'splits' => ExpenseSplitResource::collection($this->whenLoaded('splits')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
