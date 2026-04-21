<?php

namespace App\Http\Requests\Api\V1;

class UpdateJobRequest extends StoreJobRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:10', 'max:150'],
            'description' => ['sometimes', 'string', 'min:30', 'max:2000'],
            'category_id' => ['sometimes', 'exists:categories,id'],
            'budget' => ['sometimes', 'numeric', 'min:5', 'max:50000'],
            'address' => ['sometimes', 'string', 'max:500'],
            'latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'scheduled_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'in:open,in_progress,completed,cancelled'],
        ];
    }
}
