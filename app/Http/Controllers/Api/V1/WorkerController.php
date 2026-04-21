<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\WorkerProfileRequest;
use App\Http\Resources\Api\V1\WorkerProfileResource;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $workers = WorkerProfile::with(['user', 'category'])
            ->when($request->category_id, fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->city, fn ($query) => $query->where('city', 'like', '%'.$request->city.'%'))
            ->when($request->boolean('available'), fn ($query) => $query->available())
            ->when($request->min_rate, fn ($query) => $query->where('hourly_rate', '>=', $request->min_rate))
            ->when($request->max_rate, fn ($query) => $query->where('hourly_rate', '<=', $request->max_rate))
            ->when($request->min_rating, fn ($query) => $query->where('rating', '>=', $request->min_rating))
            ->when(
                $request->lat && $request->lng,
                fn ($query) => $query->nearby((float) $request->lat, (float) $request->lng, (int) ($request->radius ?? 10))
            )
            ->paginate((int) ($request->per_page ?? 15));

        return WorkerProfileResource::collection($workers)->response();
    }

    public function show(WorkerProfile $worker): JsonResponse
    {
        return (new WorkerProfileResource($worker->load(['user', 'category'])))->response();
    }

    public function storeOrUpdate(WorkerProfileRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('documents')) {
            $paths = [];

            foreach ($request->file('documents') as $file) {
                $paths[] = $file->store('documents', 'public');
            }

            $data['documents'] = $paths;
        }

        $profile = WorkerProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            array_merge($data, ['user_id' => $request->user()->id])
        );

        return (new WorkerProfileResource($profile->load(['user', 'category'])))
            ->response()
            ->setStatusCode(201);
    }

    public function toggleAvailability(Request $request): JsonResponse
    {
        $profile = $request->user()->workerProfile;

        if (! $profile) {
            return response()->json([
                'status' => false,
                'message' => 'Worker profile not found.',
            ], 404);
        }

        $profile->update(['is_available' => ! $profile->is_available]);

        return response()->json([
            'status' => true,
            'is_available' => $profile->is_available,
            'message' => $profile->is_available ? 'You are available now.' : 'You are unavailable now.',
        ]);
    }
}
