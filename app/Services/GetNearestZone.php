<?php

namespace App\Services;

use App\Models\Zone;

// class GetNearestZone
// {
//     /**
//      * Find nearest or containing zone for user location
//      * ALWAYS returns array<int>
//      */
//     public function FindUserNearestZone($latitude, $longitude)
//     {
//         info("========== FIND USER NEAREST ZONE START ==========");

//         $lat = $this->normalizeCoordinate($latitude);
//         $lng = $this->normalizeCoordinate($longitude);

//         info($lat);
//         info($lng);

//         info("Latitude: {$lat}");
//         info("Longitude: {$lng}");

//         // ❗ Safety guard
//         if ($lat == 0 || $lng == 0) {
//             info("❌ Invalid lat/lng → returning [0]");
//             info("========== FIND USER NEAREST ZONE END ==========");
//             return [0];
//         }

//         /*
//         |--------------------------------------------------------------------------
//         | 1️⃣ Inside zone check
//         |--------------------------------------------------------------------------
//         */
//         $insideZone = Zone::whereRaw(
//             "ST_Contains(coordinates, ST_GeomFromText(?, ?))",
//             [
//                 "POINT({$lng} {$lat})",
//                 POINT_SRID
//             ]
//         )
//         ->where('status', 1)
//         ->select('id')
//         ->first();

//         if ($insideZone) {
//             info("✅ Inside zone → ID: {$insideZone->id}");
//             info("========== FIND USER NEAREST ZONE END ==========");
//             return [(int) $insideZone->id];   // ✅ ALWAYS ARRAY
//         }

//         /*
//         |--------------------------------------------------------------------------
//         | 2️⃣ Nearest zone (distance based)
//         |--------------------------------------------------------------------------
//         */
//         $nearestZone = Zone::where('status', 1)
//             ->selectRaw(
//                 "id,
//                  ST_Distance_Sphere(
//                     ST_Centroid(coordinates),
//                     POINT(?, ?)
//                  ) as distance",
//                 [$lng, $lat]
//             )
//             ->orderBy('distance', 'asc')
//             ->first();


//         info("======= nearestt zoneed iiddd ========");
//         info($nearestZone->id);
//         info("======= nearestt zoneed iiddd ========");
//         if ($nearestZone) {
//             info("📍 Nearest zone → ID: {$nearestZone->id}");
//             info("Distance (km): " . round($nearestZone->distance / 1000, 2));
//             info("========== FIND USER NEAREST ZONE END ==========");
//             return json_encode([(string) $nearestZone->id]);
//         }

//         /*
//         |--------------------------------------------------------------------------
//         | 3️⃣ Final fallback
//         |--------------------------------------------------------------------------
//         */
//         info("❌ No zone found → returning [0]");
//         info("========== FIND USER NEAREST ZONE END ==========");

//         return [0];
//     }

//     /**
//      * Normalize latitude / longitude from headers or request
//      */
//     private function normalizeCoordinate($value): float
//     {
//         // Case 1: array → take first value
//         if (is_array($value)) {
//             $value = $value[0] ?? null;
//         }

//         // Case 2: null / empty
//         if ($value === null || $value === '') {
//             return 0.0;
//         }

//         // Case 3: JSON encoded string ( "\"18.59\"" )
//         if (is_string($value)) {
//             $decoded = json_decode($value, true);

//             if (json_last_error() === JSON_ERROR_NONE && is_numeric($decoded)) {
//                 return (float) $decoded;
//             }

//             // Fallback: numeric string
//             return is_numeric($value) ? (float) $value : 0.0;
//         }

//         // Case 4: already numeric
//         if (is_numeric($value)) {
//             return (float) $value;
//         }

//         return 0.0;
//     }
// }


class GetNearestZone
{
    public function FindUserNearestZone($latitude, $longitude): array
    {
        $lat = $this->normalizeCoordinate($latitude);
        $lng = $this->normalizeCoordinate($longitude);

        if ($lat == 0 || $lng == 0) {
            return [0]; 
        }

        $insideZone = Zone::whereRaw(
            "ST_Contains(coordinates, ST_GeomFromText(?, ?))",
            ["POINT({$lng} {$lat})", POINT_SRID]
        )
        ->where('status', 1)
        ->select('id')
        ->first();

        if ($insideZone) {
            return [(int)$insideZone->id]; 
        }

        $nearestZone = null;
        $counter = 0; 

        while (!$nearestZone && $counter < 10) { 
            $nearestZone = Zone::where('status', 1)
                ->selectRaw(
                    "id,
                    ST_Distance_Sphere(
                        ST_Centroid(coordinates),
                        POINT(?, ?)
                    ) as distance",
                    [$lng, $lat]
                )
                ->orderBy('distance') 
                ->first();

            // info("----- nearest zone ----");
            // info($nearestZone);
            // info("----- nearest zone ----");
            
            if ($nearestZone) {
                return [(int)$nearestZone->id];
            }

            $counter++;
        }

        return [0];  
    }

    private function normalizeCoordinate($value): float
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_numeric($decoded)) {
                return (float)$decoded;
            }
        }

        return is_numeric($value) ? (float)$value : 0;
    }
}

