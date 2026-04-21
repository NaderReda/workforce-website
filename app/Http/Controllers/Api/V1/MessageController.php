<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MessageResource;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $messages = Message::with(['sender', 'receiver'])
            ->where('sender_id', $request->user()->id)
            ->orWhere('receiver_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return MessageResource::collection($messages)->response();
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $messages = Message::with(['sender', 'receiver'])
            ->where(function ($query) use ($request, $user): void {
                $query->where('sender_id', $request->user()->id)
                    ->where('receiver_id', $user->id);
            })
            ->orWhere(function ($query) use ($request, $user): void {
                $query->where('sender_id', $user->id)
                    ->where('receiver_id', $request->user()->id);
            })
            ->latest()
            ->paginate(20);

        return MessageResource::collection($messages)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'receiver_id' => ['required', 'exists:users,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $data['receiver_id'],
            'booking_id' => $data['booking_id'] ?? null,
            'body' => $data['body'],
        ]);

        return (new MessageResource($message->load(['sender', 'receiver'])))->response()->setStatusCode(201);
    }

    public function markRead(Request $request, Message $message): JsonResponse
    {
        if ($message->receiver_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        $message->update(['read_at' => now()]);

        return response()->json([
            'status' => true,
            'message' => 'Message marked as read.',
        ]);
    }
}
