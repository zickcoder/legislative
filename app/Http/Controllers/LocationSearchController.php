<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LocationSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:255'],
        ]);

        $response = Http::withUserAgent('Legislative-Management-System/1.0')
            ->timeout(10)
            ->get('https://nominatim.openstreetmap.org/search', [
                'q' => $validated['q'],
                'format' => 'json',
                'limit' => 10,
                'addressdetails' => 1,
            ]);

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Venue search is temporarily unavailable.',
            ], 502);
        }

        return response()->json(array_map(
            static fn (array $location): array => [
                'display_name' => $location['display_name'] ?? '',
                'lat' => $location['lat'] ?? '',
                'lon' => $location['lon'] ?? '',
            ],
            $response->json()
        ));
    }
}
