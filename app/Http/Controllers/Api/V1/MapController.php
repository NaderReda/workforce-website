<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\WorkerProfileResource;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MapController extends Controller
{
    public function nearbyWorkers(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'radius' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $workers = WorkerProfile::with(['user', 'category'])
            ->available()
            ->nearby((float) $request->lat, (float) $request->lng, (int) ($request->radius ?? 10))
            ->get();

        return response()->json([
            'status' => true,
            'center' => ['lat' => (float) $request->lat, 'lng' => (float) $request->lng],
            'workers' => WorkerProfileResource::collection($workers),
        ]);
    }

    public function geocode(Request $request): JsonResponse
    {
        $request->validate([
            'address' => ['required', 'string'],
        ]);

        $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
            'address' => $request->address,
            'key' => env('GOOGLE_MAPS_KEY'),
        ]);

        $data = $response->json();

        if (($data['status'] ?? null) !== 'OK') {
            return response()->json(['status' => false, 'message' => 'Address not found'], 422);
        }

        $location = $data['results'][0]['geometry']['location'];

        return response()->json([
            'status' => true,
            'lat' => $location['lat'],
            'lng' => $location['lng'],
            'address' => $data['results'][0]['formatted_address'],
        ]);
    }
}
