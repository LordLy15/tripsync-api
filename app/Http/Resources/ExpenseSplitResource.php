<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseSplitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expense_id' => $this->expense_id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'name' => $this->user?->name,
            'amount_owed' => (float) $this->amount_owed,
            'amount_paid' => (float) $this->amount_paid,
            'is_settled' => $this->is_settled,
            'settled_at' => $this->settled_at?->toIso8601String(),
        ];
    }
}
