<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class WorkerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isWorker();
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'bio' => ['required', 'string', 'min:50', 'max:1000'],
            'skills' => ['required', 'array', 'min:1', 'max:10'],
            'skills.*' => ['string', 'max:50'],
            'hourly_rate' => ['required', 'numeric', 'min:1', 'max:500'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
