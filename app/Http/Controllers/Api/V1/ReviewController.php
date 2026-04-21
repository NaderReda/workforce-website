<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReviewRequest;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Models\Booking;
use App\Models\Review;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $booking = Booking::findOrFail($request->booking_id);

        if ($booking->client_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $review = Review::updateOrCreate(
            ['booking_id' => $booking->id, 'reviewer_id' => $request->user()->id],
            [
                'reviewee_id' => $request->reviewee_id,
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]
        );

        $profile = WorkerProfile::where('user_id', $request->reviewee_id)->first();

        if ($profile) {
            $profile->update([
                'total_reviews' => Review::where('reviewee_id', $request->reviewee_id)->count(),
                'rating' => (float) Review::where('reviewee_id', $request->reviewee_id)->avg('rating'),
            ]);
        }

        return (new ReviewResource($review->load(['reviewer', 'reviewee'])))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, Review $review): JsonResponse
    {
        if ($review->reviewer_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $revieweeId = $review->reviewee_id;
        $review->delete();

        $profile = WorkerProfile::where('user_id', $revieweeId)->first();
        if ($profile) {
            $profile->update([
                'total_reviews' => Review::where('reviewee_id', $revieweeId)->count(),
                'rating' => (float) (Review::where('reviewee_id', $revieweeId)->avg('rating') ?? 0),
            ]);
        }

        return response()->json(['status' => true, 'message' => 'Review deleted successfully.']);
    }

    public function workerReviews(WorkerProfile $worker): JsonResponse
    {
        $reviews = Review::with(['reviewer', 'reviewee'])
            ->where('reviewee_id', $worker->user_id)
            ->latest()
            ->paginate(10);

        return ReviewResource::collection($reviews)->response();
    }
}
