<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'budget' => (float) $this->budget,
            'status' => $this->status,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'scheduled_at' => $this->scheduled_at?->format('Y-m-d H:i'),
            'expires_at' => $this->expires_at?->format('Y-m-d H:i'),
            'client' => new UserResource($this->whenLoaded('client')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'bookings_count' => $this->whenCounted('bookings'),
        ];
    }
}
