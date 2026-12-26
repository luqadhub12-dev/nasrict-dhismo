<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GisFootprintController extends Controller
{
    private function ensureFieldAccess(Request $request): void
    {
        $role = strtolower((string) ($request->user()?->role ?? ''));
        abort_unless(in_array($role, ['registrar', 'admin', 'super-admin', 'verifier'], true), 403,
            'Akoonkaagu ma laha rukhsad GIS matching.');

        // GIS endpoints are deliberately development-only until production PostGIS is separately approved.
        abort_unless(app()->environment() === 'gis-dev', 503,
            'NASRICT GIS matching weli development ayuu ku xiran yahay.');

        $db = config('database.connections.pgsql', []);
        $expectedHost = 'ep-frosty-block-amx3z6kv.c-5.us-east-1.aws.neon.tech';
        $urlHost = parse_url((string) ($db['url'] ?? ''), PHP_URL_HOST);
        abort_unless(config('database.default') === 'pgsql'
            && ($db['host'] ?? '') === $expectedHost
            && $urlHost === $expectedHost, 503,
            'GIS development database lama xaqiijin.');

        $check = DB::selectOne("SELECT current_database() AS db, (SELECT extversion FROM pg_extension WHERE extname='postgis') AS postgis");
        abort_unless(($check->db ?? '') === 'neondb' && ! empty($check->postgis), 503,
            'Development database ama PostGIS lama xaqiijin.');
    }

    /**
     * Return nearby candidate roof polygons ranked using field GPS,
     * measured footprint area, source confidence and spatial distance.
     * This endpoint is read-only. It never activates a footprint.
     */
    public function match(Request $request)
    {
        $this->ensureFieldAccess($request);

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:1.8,2.3'],
            'lng' => ['required', 'numeric', 'between:45.0,45.6'],
            'accuracy_m' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'width_m' => ['nullable', 'numeric', 'min:0.5', 'max:1000'],
            'height_m' => ['nullable', 'numeric', 'min:0.5', 'max:1000'],
            'radius_m' => ['nullable', 'numeric', 'min:20', 'max:250'],
        ]);

        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];
        $accuracy = isset($data['accuracy_m']) ? (float) $data['accuracy_m'] : null;
        $radius = isset($data['radius_m']) ? (float) $data['radius_m'] : 100.0;
        if ($accuracy !== null) {
            $radius = min(250.0, max($radius, $accuracy * 2.0));
        }

        $latDelta = $radius / 111320.0;
        $lngDelta = $radius / (111320.0 * max(0.95, cos(deg2rad($lat))));
        $minLng = $lng - $lngDelta;
        $minLat = $lat - $latDelta;
        $maxLng = $lng + $lngDelta;
        $maxLat = $lat + $latDelta;

        $point = 'ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography';
        $rows = DB::select(
            "SELECT id, source_id, confidence, area_m2, center_lat, center_lng, status, " .
            "ST_Distance(footprint::geography, {$point}) AS roof_distance_m, " .
            "ST_Distance(ST_SetSRID(ST_MakePoint(center_lng, center_lat),4326)::geography, {$point}) AS center_distance_m, " .
            "ST_AsGeoJSON(footprint, 6) AS geometry_json " .
            "FROM gis_building_footprints " .
            "WHERE source = 'google_open_buildings_v3' AND status = 'candidate' " .
            "AND footprint IS NOT NULL " .
            "AND footprint && ST_MakeEnvelope(?, ?, ?, ?, 4326) " .
            "ORDER BY roof_distance_m ASC, confidence DESC LIMIT 30",
            [$lng, $lat, $lng, $lat, $minLng, $minLat, $maxLng, $maxLat]
        );

        $expectedArea = null;
        if (isset($data['width_m'], $data['height_m'])) {
            $expectedArea = (float) $data['width_m'] * (float) $data['height_m'];
        }

        $candidates = collect($rows)->map(function ($row) use ($radius, $expectedArea) {
            $roofDistance = (float) $row->roof_distance_m;
            $centerDistance = (float) $row->center_distance_m;
            $confidence = (float) $row->confidence;
            $distanceScore = max(0.0, 1.0 - min($roofDistance, $radius) / $radius) * 100.0;
            $centerScore = max(0.0, 1.0 - min($centerDistance, $radius) / $radius) * 100.0;
            $proximityScore = ($distanceScore * 0.75) + ($centerScore * 0.25);
            $areaScore = null;
            $areaRatio = null;

            if ($expectedArea !== null && (float) $row->area_m2 > 0) {
                $detectedArea = (float) $row->area_m2;
                $areaRatio = min($expectedArea, $detectedArea) / max($expectedArea, $detectedArea);
                $areaScore = $areaRatio * 100.0;
                $score = ($proximityScore * 0.55) + ($areaScore * 0.30) + ($confidence * 100.0 * 0.15);
            } else {
                $score = ($proximityScore * 0.80) + ($confidence * 100.0 * 0.20);
            }

            return [
                'id' => (int) $row->id,
                'confidence' => $confidence,
                'detected_area_m2' => (float) $row->area_m2,
                'roof_distance_m' => round($roofDistance, 2),
                'center_distance_m' => round($centerDistance, 2),
                'area_ratio' => $areaRatio === null ? null : round($areaRatio, 4),
                'match_score' => round($score, 2),
                'geometry' => json_decode((string) $row->geometry_json, true),
                'status' => 'candidate',
            ];
        })->sortByDesc('match_score')->values();

        return response()->json([
            'gps' => ['lat' => $lat, 'lng' => $lng, 'accuracy_m' => $accuracy],
            'measurement' => [
                'width_m' => isset($data['width_m']) ? (float) $data['width_m'] : null,
                'height_m' => isset($data['height_m']) ? (float) $data['height_m'] : null,
                'area_m2' => $expectedArea,
            ],
            'radius_m' => $radius,
            'count' => $candidates->count(),
            'candidates' => $candidates,
            'note' => 'AI soo jeedin keliya ayuu bixiyaa. Shaqaalaha ayaa xaqiijinaya saqafka saxda ah.',
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /** Activate only after the registrar explicitly confirms the roof against a synced field record. */
    public function confirm(Request $request, int $footprint)
    {
        $this->ensureFieldAccess($request);

        $data = $request->validate([
            'client_ref' => ['required', 'string', 'max:80'],
            'house_id' => ['required', 'string', 'max:80'],
            'lat' => ['required', 'numeric', 'between:1.8,2.3'],
            'lng' => ['required', 'numeric', 'between:45.0,45.6'],
            'accuracy_m' => ['required', 'numeric', 'min:1', 'max:50'],
            'width_m' => ['required', 'numeric', 'min:0.5', 'max:1000'],
            'height_m' => ['required', 'numeric', 'min:0.5', 'max:1000'],
            'radius_m' => ['nullable', 'numeric', 'min:20', 'max:250'],
        ]);

        $user = $request->user();
        $role = strtolower((string) ($user->role ?? ''));
        $isPrivileged = in_array($role, ['admin', 'super-admin', 'verifier'], true);

        $registration = DB::table('nasrict_registrations')
            ->where('client_ref', $data['client_ref'])
            ->where('house_id', $data['house_id'])
            ->whereNull('deleted_at')
            ->first();

        abort_unless($registration, 422, 'Diiwaanka shaqaalaha lama helin. Marka hore sync samee.');
        abort_unless($isPrivileged || (int) $registration->user_id === (int) $user->id, 403,
            'Diiwaankan shaqaale kale ayaa leh.');

        $radius = isset($data['radius_m']) ? (float) $data['radius_m'] : 100.0;
        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];
        $expectedArea = (float) $data['width_m'] * (float) $data['height_m'];

        return DB::transaction(function () use ($footprint, $data, $user, $radius, $lat, $lng, $expectedArea) {
            $candidate = DB::table('gis_building_footprints')
                ->where('id', $footprint)
                ->lockForUpdate()
                ->first();

            abort_unless($candidate, 404, 'Footprint-ka lama helin.');
            abort_unless($candidate->source === 'google_open_buildings_v3', 422, 'Source-ka footprint-kan lama taageero.');
            abort_unless($candidate->status === 'candidate', 409, 'Footprint-kan hore ayaa loo xaqiijiyey ama xaaladdiisa waa la beddelay.');

            $distanceRow = DB::selectOne(
                'SELECT ST_Distance(footprint::geography, ST_SetSRID(ST_MakePoint(?, ?),4326)::geography) AS distance_m FROM gis_building_footprints WHERE id = ?',
                [$lng, $lat, $footprint]
            );
            $distance = (float) ($distanceRow->distance_m ?? 999999);
            if ($distance > $radius) {
                throw ValidationException::withMessages([
                    'footprint' => ['GPS-ku wuxuu ka fog yahay saqafka la doortay (' . round($distance, 1) . ' m). Hubi saqafka ama kordhi radius-ka kadib dib u eeg.'],
                ]);
            }

            $detectedArea = (float) $candidate->area_m2;
            $areaRatio = $detectedArea > 0 ? min($expectedArea, $detectedArea) / max($expectedArea, $detectedArea) : null;
            $distanceScore = max(0.0, 1.0 - min($distance, $radius) / $radius) * 100.0;
            $confidence = (float) $candidate->confidence;
            $score = ($distanceScore * 0.75) + (($areaRatio ?? 0.5) * 100.0 * 0.10) + ($confidence * 100.0 * 0.15);

            $metadata = json_decode((string) ($candidate->detection_metadata ?? '{}'), true);
            if (! is_array($metadata)) $metadata = [];
            $metadata['field_confirmation'] = [
                'client_ref' => $data['client_ref'],
                'house_id' => $data['house_id'],
                'gps_lat' => $lat,
                'gps_lng' => $lng,
                'gps_accuracy_m' => (float) $data['accuracy_m'],
                'measured_width_m' => (float) $data['width_m'],
                'measured_height_m' => (float) $data['height_m'],
                'measured_area_m2' => $expectedArea,
                'confirmed_by' => (int) $user->id,
                'confirmed_at' => now()->toIso8601String(),
            ];

            $updates = [
                'status' => 'active',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'match_distance_m' => round($distance, 2),
                'match_score' => round($score, 4),
                'detection_metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ];

            $buildingHouseId = DB::table('building_houses')->where('house_id', $data['house_id'])->value('id');
            if ($buildingHouseId) {
                $updates['building_house_id'] = $buildingHouseId;
            }

            DB::table('gis_building_footprints')->where('id', $footprint)->update($updates);

            return response()->json([
                'activated' => true,
                'footprint_id' => $footprint,
                'status' => 'active',
                'house_id' => $data['house_id'],
                'match_distance_m' => round($distance, 2),
                'match_score' => round($score, 2),
                'linked_to_building_house' => (bool) $buildingHouseId,
                'message' => 'Footprint-ka waa la xaqiijiyey oo Active ayuu noqday.',
            ]);
        });
    }
}
