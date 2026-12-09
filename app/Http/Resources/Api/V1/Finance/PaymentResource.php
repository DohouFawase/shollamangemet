<?php

namespace App\Http\Resources\Api\V1\Finance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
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
            'reference' => $this->reference,
            'receipt_number' => $this->receipt_number,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'method' => $this->method,
            'status' => $this->status,
            'paid_at' => $this->paid_at,
            'cancellation' => $this->status === 'cancelled' ? [
                'reason' => $this->cancellation_reason,
                'cancelled_at' => $this->cancelled_at,
                'cancelled_by_user_id' => $this->cancelled_by_user_id,
            ] : null,
            'allocations' => PaymentAllocationResource::collection($this->whenLoaded('allocations')),
            'audit_events' => $this->whenLoaded('auditEvents'),
        ];
    }
}
