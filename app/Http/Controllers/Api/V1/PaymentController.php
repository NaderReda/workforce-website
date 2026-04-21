<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Webhook;

class PaymentController extends Controller
{
    public function createIntent(Request $request): JsonResponse
    {
        $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
        ]);

        $booking = Booking::findOrFail($request->booking_id);

        if ($booking->client_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden'], 403);
        }

        Stripe::setApiKey((string) env('STRIPE_SECRET'));

        $intent = PaymentIntent::create([
            'amount' => (int) round($booking->total_amount * 100),
            'currency' => 'usd',
            'metadata' => ['booking_id' => $booking->id],
        ]);

        $booking->update(['payment_intent_id' => $intent->id]);

        Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'user_id' => $request->user()->id,
                'stripe_payment_intent_id' => $intent->id,
                'amount' => $booking->total_amount,
                'currency' => 'usd',
                'status' => 'pending',
            ]
        );

        return response()->json([
            'status' => true,
            'client_secret' => $intent->client_secret,
            'amount' => $booking->total_amount,
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $payload,
                (string) $signature,
                (string) env('STRIPE_WEBHOOK_SECRET')
            );
        } catch (SignatureVerificationException) {
            return response()->json(['status' => false, 'message' => 'Invalid signature'], 400);
        } catch (\UnexpectedValueException) {
            return response()->json(['status' => false, 'message' => 'Invalid payload'], 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            $intentId = $event->data->object->id;

            Booking::where('payment_intent_id', $intentId)->update(['payment_status' => 'paid']);
            Payment::where('stripe_payment_intent_id', $intentId)->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        if ($event->type === 'charge.refunded') {
            $intentId = $event->data->object->payment_intent;

            Booking::where('payment_intent_id', $intentId)->update(['payment_status' => 'refunded']);
            Payment::where('stripe_payment_intent_id', $intentId)->update([
                'status' => 'refunded',
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function history(Request $request): JsonResponse
    {
        $payments = Payment::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return PaymentResource::collection($payments)->response();
    }
}
