<?php

namespace App\Http\Resources\Api\V1\Finance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'due_at' => $this->due_at?->toDateString(),
            'academic_year_id' => $this->academic_year_id,
            'school_class_id' => $this->school_class_id,
            'fee_category_id' => $this->fee_category_id,
            'category' => $this->whenLoaded('category'),
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
        ];
    }
}
