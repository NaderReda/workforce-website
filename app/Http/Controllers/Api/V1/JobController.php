<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreJobRequest;
use App\Http\Requests\Api\V1\UpdateJobRequest;
use App\Http\Resources\Api\V1\JobResource;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $jobs = Job::with(['client', 'category'])
            ->withCount('bookings')
            ->open()
            ->when($request->category_id, fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->search, fn ($query) => $query->where('title', 'like', '%'.$request->search.'%'))
            ->when($request->min_budget, fn ($query) => $query->where('budget', '>=', $request->min_budget))
            ->latest()
            ->paginate((int) ($request->per_page ?? 15));

        return JobResource::collection($jobs)->response();
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $job = Job::create(array_merge($request->validated(), [
            'client_id' => $request->user()->id,
        ]));

        return (new JobResource($job->load(['client', 'category'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Job $job): JsonResponse
    {
        return (new JobResource($job->load(['client', 'category'])->loadCount('bookings')))->response();
    }

    public function update(UpdateJobRequest $request, Job $job): JsonResponse
    {
        if ($job->client_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $job->update($request->validated());

        return (new JobResource($job->load(['client', 'category'])->loadCount('bookings')))->response();
    }

    public function destroy(Request $request, Job $job): JsonResponse
    {
        if ($job->client_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        if ($job->bookings()->where('status', 'accepted')->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Cannot delete a job with active bookings.',
            ], 409);
        }

        $job->delete();

        return response()->json(['status' => true, 'message' => 'Job deleted successfully.']);
    }
}
