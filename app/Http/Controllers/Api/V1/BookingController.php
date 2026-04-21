<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Http\Resources\Api\V1\BookingResource;
use App\Models\Booking;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $bookings = Booking::with(['job', 'client', 'worker', 'review'])
            ->when(! $user->isAdmin(), function ($query) use ($user): void {
                $query->where('client_id', $user->id)
                    ->orWhere('worker_id', $user->id);
            })
            ->when($request->status, fn ($query) => $query->where('status', $request->status))
            ->latest()
            ->paginate(10);

        return BookingResource::collection($bookings)->response();
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $job = Job::findOrFail($request->job_id);

        $booking = Booking::create([
            'job_id' => $job->id,
            'client_id' => $request->user()->id,
            'worker_id' => $request->worker_id,
            'notes' => $request->notes,
            'total_amount' => $job->budget,
        ]);

        return (new BookingResource($booking->load(['job', 'client', 'worker'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Booking $booking): JsonResponse
    {
        return (new BookingResource($booking->load(['job', 'client', 'worker', 'review'])))->response();
    }

    public function accept(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->worker_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $booking->update(['status' => 'accepted']);

        return (new BookingResource($booking->load(['job', 'client', 'worker', 'review'])))->response();
    }

    public function complete(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->worker_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $booking->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $booking->job()->update(['status' => 'completed']);

        return (new BookingResource($booking->load(['job', 'client', 'worker', 'review'])))->response();
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();

        if ($booking->client_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json(['status' => true, 'message' => 'Booking cancelled successfully.']);
    }
}
