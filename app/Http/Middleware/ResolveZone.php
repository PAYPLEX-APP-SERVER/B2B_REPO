<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\GetNearestZone;

class ResolveZone
{
    public function handle(Request $request, Closure $next)
    {

       if (!$request->is('api/v1/*')) {
            return $next($request);
        }

        $latitude  = $request->header('latitude');
        $longitude = $request->header('longitude');

        if (!$latitude || !$longitude) {
            return response()->json([
                'errors' => [
                    [
                        'code' => 'location_required',
                        'message' => 'Latitude and longitude required'
                    ]
                ]
            ], 403);
        }

        $nearestService = new GetNearestZone();
        $zoneIds = $nearestService->FindUserNearestZone($latitude, $longitude);

        if (empty($zoneIds)) {
            return response()->json([
                'errors' => [
                    [
                        'code' => 'zone_not_found',
                        'message' => 'Service not available in your area'
                    ]
                ]
            ], 403);
        }

        $resolvedZoneId = (int) $zoneIds[0];

        $request->headers->set('zoneId', $resolvedZoneId);

        $request->merge([
            'zone_id' => $resolvedZoneId
        ]);

        return $next($request);
    }
}