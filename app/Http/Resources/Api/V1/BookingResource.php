<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total_amount' => (float) $this->total_amount,
            'payment_status' => $this->payment_status,
            'notes' => $this->notes,
            'started_at' => $this->started_at?->format('Y-m-d H:i'),
            'completed_at' => $this->completed_at?->format('Y-m-d H:i'),
            'created_at' => $this->created_at?->format('Y-m-d'),
            'job' => new JobResource($this->whenLoaded('job')),
            'client' => new UserResource($this->whenLoaded('client')),
            'worker' => new UserResource($this->whenLoaded('worker')),
            'review' => new ReviewResource($this->whenLoaded('review')),
        ];
    }
}
