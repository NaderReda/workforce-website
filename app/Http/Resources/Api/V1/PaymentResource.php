<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'stripe_payment_intent_id' => $this->stripe_payment_intent_id,
            'paid_at' => $this->paid_at?->format('Y-m-d H:i:s'),
            'booking_id' => $this->booking_id,
        ];
    }
}
