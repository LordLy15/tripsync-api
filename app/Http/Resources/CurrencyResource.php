<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Handle both array and model access
        $code = is_array($this->resource) ? ($this->resource['code'] ?? null) : $this->code;
        $name = is_array($this->resource) ? ($this->resource['name'] ?? null) : $this->name;
        $rate = is_array($this->resource) ? ($this->resource['rate_to_usd'] ?? 0) : $this->rate_to_usd;
        $updatedAt = is_array($this->resource) ? ($this->resource['updated_at'] ?? null) : ($this->updated_at ?? null);

        return [
            'code' => $code,
            'name' => $name,
            'rate_to_usd' => (float) $rate,
            'updated_at' => $updatedAt,
        ];
    }
}
