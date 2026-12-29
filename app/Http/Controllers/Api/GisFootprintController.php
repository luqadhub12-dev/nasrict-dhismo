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

    /** Read-only view of the saved active footprint linked to a House ID. */
    public function forHouse(Request $request, string $houseId)
    {
        $this->ensureFieldAccess($request);
        $houseId = trim($houseId);
        abort_unless(preg_match('/^[A-Za-z0-9-]{3,80}$/', $houseId) === 1, 422,
            'House ID-ga qaab sax ah ma laha.');

        // Plus Code-ka waxaa laga soo qaadaa h.pc ee diiwaanka NASRICT.
        // Waxaa loo adeegsadaa raadinta read-only, mana xaqiijinayo/active-gareynayo footprint.
        $plusCode = strtoupper(preg_replace('/\s+/', '', (string) $request->query('plus_code', '')));
        abort_unless($plusCode === '' || preg_match('/^[23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{2,3}$/', $plusCode) === 1,
            422, 'Plus Code-ka diiwaanka qaab sax ah ma laha.');

        // GPS-ka diiwaanka ayaa ah meesha saxda ah ee raadinta; Plus Code-ku waa furaha labaad.
        $latRaw = $request->query('lat');
        $lngRaw = $request->query('lng');
        abort_unless(($latRaw === null && $lngRaw === null)
            || (is_numeric($latRaw) && is_numeric($lngRaw)
                && (float) $latRaw >= 1.8 && (float) $latRaw <= 2.3
                && (float) $lngRaw >= 45.0 && (float) $lngRaw <= 45.6),
            422, 'GPS coordinates-ka diiwaanka ma saxna ama midkood ayaa maqan.');
        $lat = $latRaw === null ? null : (float) $latRaw;
        $lng = $lngRaw === null ? null : (float) $lngRaw;
        abort_unless($plusCode !== '' || ($lat !== null && $lng !== null), 422,
            'Plus Code ama GPS coordinates looma soo gudbin.');

        $rows = DB::select(
            "WITH lookup AS (" .
            "SELECT CASE WHEN ?::double precision IS NOT NULL AND ?::double precision IS NOT NULL " .
            "THEN ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326) " .
            "ELSE NULL::geometry END AS point" .
            ") " .
            "SELECT f.id, f.source_id, f.status, f.confidence, f.area_m2, f.center_lat, f.center_lng, " .
            "CASE WHEN lookup.point IS NOT NULL THEN ST_Distance(f.footprint::geography, lookup.point::geography) ELSE NULL END AS distance_m, " .
            "f.detection_metadata::text AS detection_metadata, " .
            "ST_AsGeoJSON(f.footprint, 6) AS geometry_json, " .
            "p.parcel_ref, p.area_m2 AS parcel_area_m2, " .
            "ST_AsGeoJSON(p.boundary, 6) AS parcel_geometry_json " .
            "FROM gis_building_footprints f CROSS JOIN lookup " .
            "LEFT JOIN building_houses bh ON bh.id = f.building_house_id " .
            "LEFT JOIN gis_land_parcels p ON p.id = COALESCE(f.land_parcel_id, bh.land_parcel_id) " .
            "WHERE f.footprint IS NOT NULL AND f.status IN ('candidate', 'active') " .
            "AND (bh.house_id = ? " .
            "OR f.detection_metadata::jsonb #>> '{field_confirmation,house_id}' = ? " .
            "OR (? <> '' AND UPPER(COALESCE(f.detection_metadata::jsonb ->> 'full_plus_code', '')) = UPPER(?)) " .
            "OR f.detection_metadata::jsonb #>> '{manual_edit,house_id}' = ? " .
            "OR (lookup.point IS NOT NULL AND ST_DWithin(f.footprint::geography, lookup.point::geography, 50))) " .
            "ORDER BY distance_m NULLS LAST, CASE WHEN f.status = 'active' THEN 0 ELSE 1 END, " .
            "f.confidence DESC NULLS LAST, f.id LIMIT 30",
            [$lat, $lng, $lng, $lat, $houseId, $houseId, $plusCode, $plusCode, $houseId]
        );

        $footprints = collect($rows)->map(function ($row) use ($houseId) {
            $metadata = json_decode((string) ($row->detection_metadata ?? '{}'), true);
            if (! is_array($metadata)) {
                $metadata = [];
            }
            $parcelGeometry = $row->parcel_geometry_json
                ? json_decode((string) $row->parcel_geometry_json, true)
                : null;

            return [
                'id' => (int) $row->id,
                'house_id' => $houseId,
                'source_id' => $row->source_id,
                'status' => (string) $row->status,
                'distance_m' => $row->distance_m === null ? null : (float) $row->distance_m,
                'confidence' => (float) $row->confidence,
                'area_m2' => (float) $row->area_m2,
                'center_lat' => $row->center_lat === null ? null : (float) $row->center_lat,
                'center_lng' => $row->center_lng === null ? null : (float) $row->center_lng,
                'plus_code' => $metadata['full_plus_code'] ?? ($plusCode !== '' ? $plusCode : null),
                'geometry' => $row->geometry_json ? json_decode((string) $row->geometry_json, true) : null,
                'parcel' => $parcelGeometry ? [
                    'parcel_ref' => $row->parcel_ref,
                    'area_m2' => $row->parcel_area_m2 === null ? null : (float) $row->parcel_area_m2,
                    'geometry' => $parcelGeometry,
                ] : null,
            ];
        })->values();

        return response()->json([
            'house_id' => $houseId,
            'count' => $footprints->count(),
            'footprints' => $footprints,
            'lookup_plus_code' => $plusCode !== '' ? $plusCode : null,
            'lookup_gps' => $lat !== null && $lng !== null ? ['lat' => $lat, 'lng' => $lng] : null,
            'message' => $footprints->isEmpty()
                ? ($lat !== null && $lng !== null
                    ? 'GPS-kan 50 mitir gudahood lagama helin polygon GIS candidate/active ah.'
                    : 'Plus Code-kan lagama helin polygon GIS ah oo aan rejected ahayn.')
                : ($footprints->contains(fn ($item) => $item['status'] === 'active')
                    ? 'Polygon Active ah waa la helay.'
                    : 'Polygon-ka waxaa laga helay Plus Code/GPS, laakiin status-kiisu waa candidate oo weli lama xaqiijin.'),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /** Save a registrar-edited roof geometry without activating it. GIS Development only. */
    public function saveEditedGeometry(Request $request, int $footprint)
    {
        $this->ensureFieldAccess($request);

        $data = $request->validate([
            'client_ref' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'house_id' => ['required', 'string', 'max:80'],
            'geometry' => ['required', 'array'],
        ]);

        $geometry = $data['geometry'];
        abort_unless(in_array($geometry['type'] ?? '', ['Polygon', 'MultiPolygon'], true), 422,
            'Geometry-gu waa inuu noqdaa Polygon ama MultiPolygon.');
        $geometryJson = json_encode($geometry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        abort_unless(is_string($geometryJson) && strlen($geometryJson) <= 250000, 422,
            'Polygon-ku aad ayuu u weyn yahay. Yaree geesaha aan loo baahnayn.');

        $registration = DB::table('nasrict_registrations')
            ->where('client_ref', $data['client_ref'])
            ->where('house_id', $data['house_id'])
            ->whereNull('deleted_at')
            ->first();
        abort_unless($registration, 422, 'Diiwaanka shaqaalaha lama helin. Marka hore Neon sync samee.');

        $user = $request->user();
        $role = strtolower((string) ($user->role ?? ''));
        $isPrivileged = in_array($role, ['admin', 'super-admin', 'verifier'], true);
        abort_unless($isPrivileged || (int) $registration->user_id === (int) $user->id, 403,
            'Diiwaankan shaqaale kale ayaa leh.');

        $payload = json_decode((string) $registration->payload, true);
        abort_unless(is_array($payload) && ($payload['recordType'] ?? '') === 'dhisme', 422,
            'Polygon saqaf waxaa lagu sixi karaa diiwaan Dhisme oo keliya.');
        $width = (float) ($payload['width'] ?? 0);
        $height = (float) ($payload['length'] ?? 0);
        abort_unless($width > 0 && $height > 0, 422,
            'Ballaca iyo dhererka diiwaanka waa in ay jiraan ka hor sixitaanka saqafka.');
        $expectedArea = $width * $height;

        return DB::transaction(function () use ($footprint, $data, $geometryJson, $user, $expectedArea) {
            $candidate = DB::table('gis_building_footprints')
                ->where('id', $footprint)
                ->lockForUpdate()
                ->first();

            abort_unless($candidate, 404, 'Footprint-ka lama helin.');
            abort_unless($candidate->source === 'google_open_buildings_v3', 422,
                'Source-ka footprint-kan lama taageero.');
            abort_unless($candidate->status === 'candidate', 409,
                'Footprint Active ah lama beddeli karo. Sixitaanka waxaa loo oggol yahay Candidate oo keliya.');

            if ($candidate->building_house_id) {
                $linkedHouse = DB::table('building_houses')->where('id', $candidate->building_house_id)->value('house_id');
                abort_unless(! $linkedHouse || $linkedHouse === $data['house_id'], 409,
                    'Footprint-kan hore ayuu ugu xiran yahay House ID kale.');
            }

            $metadata = json_decode((string) ($candidate->detection_metadata ?? '{}'), true);
            if (! is_array($metadata)) $metadata = [];
            $existingEdit = $metadata['manual_edit'] ?? [];
            if (is_array($existingEdit) && ! empty($existingEdit['house_id'])) {
                abort_unless($existingEdit['house_id'] === $data['house_id']
                    && ($existingEdit['client_ref'] ?? '') === $data['client_ref'], 409,
                    'Sixitaanka footprint-kan waxaa iska leh diiwaan kale.');
            }

            try {
                $shape = DB::selectOne(
                    "WITH incoming AS (SELECT ST_Multi(ST_Force2D(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326))) AS geom) " .
                    "SELECT ST_IsValid(geom) AS is_valid, ST_IsEmpty(geom) AS is_empty, " .
                    "ST_GeometryType(geom) AS geom_type, ST_Area(geom::geography) AS area_m2, " .
                    "ST_Y(ST_Centroid(geom)) AS center_lat, ST_X(ST_Centroid(geom)) AS center_lng, " .
                    "ST_XMin(Box3D(geom)) AS min_lng, ST_XMax(Box3D(geom)) AS max_lng, " .
                    "ST_YMin(Box3D(geom)) AS min_lat, ST_YMax(Box3D(geom)) AS max_lat, " .
                    "ST_AsGeoJSON(geom, 8) AS geometry_json FROM incoming",
                    [$geometryJson]
                );
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages([
                    'geometry' => ['GeoJSON-ga polygon-ka lama akhrin karin. Hubi in geesaha la xidhay oo qaabku yahay Polygon sax ah.'],
                ]);
            }

            $pgTrue = static fn ($value): bool => $value === true || in_array(strtolower((string) $value), ['1', 't', 'true', 'yes', 'on'], true);
            abort_unless($shape && $pgTrue($shape->is_valid) && ! $pgTrue($shape->is_empty), 422,
                'Polygon-ku ma saxna. Isgoysyada iyo geesaha is dul saaran sax.');
            abort_unless(in_array($shape->geom_type, ['ST_MultiPolygon'], true), 422,
                'Geometry-gu ma aha Polygon sax ah.');
            $area = (float) $shape->area_m2;
            abort_unless($area >= 1.0, 422, 'Bedka saqafka waa inuu ka weyn yahay 1 m².');
            abort_unless((float) $shape->min_lng >= 45.0 && (float) $shape->max_lng <= 45.6
                && (float) $shape->min_lat >= 1.8 && (float) $shape->max_lat <= 2.3, 422,
                'Polygon-ku wuxuu ka baxsan yahay xadka GIS Development ee Banaadir.');

            // If a verified parcel boundary is linked, the edited roof must remain inside it.
            $parcel = DB::selectOne(
                "SELECT p.id AS parcel_id, p.boundary IS NOT NULL AS has_boundary, " .
                "CASE WHEN p.boundary IS NULL THEN NULL ELSE ST_Covers(p.boundary, " .
                "ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)) END AS covers_roof " .
                "FROM gis_building_footprints f " .
                "LEFT JOIN building_houses bh ON bh.house_id = ? " .
                "LEFT JOIN gis_land_parcels p ON p.id = COALESCE(f.land_parcel_id, bh.land_parcel_id) " .
                "WHERE f.id = ? LIMIT 1",
                [$geometryJson, $data['house_id'], $footprint]
            );
            if ($parcel && $pgTrue($parcel->has_boundary)) {
                abort_unless($pgTrue($parcel->covers_roof), 422,
                    'Saqafka la sixay wuxuu ka baxayaa xuduudda parcel-ka ku xiran House ID-kan.');
            }

            $previous = DB::selectOne(
                'SELECT ST_AsGeoJSON(footprint, 8) AS geometry_json, area_m2 FROM gis_building_footprints WHERE id = ?',
                [$footprint]
            );
            $edit = is_array($existingEdit) ? $existingEdit : [];
            if (empty($edit['original_ai_geometry']) && $previous && $previous->geometry_json) {
                $edit['original_ai_geometry'] = json_decode((string) $previous->geometry_json, true);
                $edit['original_ai_area_m2'] = $previous->area_m2 === null ? null : (float) $previous->area_m2;
            }
            $ratio = min($expectedArea, $area) / max($expectedArea, $area);
            $history = is_array($edit['history'] ?? null) ? $edit['history'] : [];
            $history[] = [
                'edited_by' => (int) $user->id,
                'edited_at' => now()->toIso8601String(),
                'previous_area_m2' => $previous && $previous->area_m2 !== null ? (float) $previous->area_m2 : null,
                'new_area_m2' => $area,
                'measured_area_m2' => $expectedArea,
                'area_ratio' => round($ratio, 4),
            ];
            $edit['history'] = array_slice($history, -20);
            $edit['house_id'] = $data['house_id'];
            $edit['client_ref'] = $data['client_ref'];
            $edit['edited_by'] = (int) $user->id;
            $edit['edited_at'] = now()->toIso8601String();
            $edit['last_area_m2'] = $area;
            $edit['measured_area_m2'] = $expectedArea;
            $edit['area_ratio'] = round($ratio, 4);
            $edit['parcel_check'] = $parcel && $pgTrue($parcel->has_boundary) ? 'within' : 'unavailable';
            $metadata['manual_edit'] = $edit;

            DB::statement(
                "UPDATE gis_building_footprints SET " .
                "footprint = ST_Multi(ST_Force2D(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326))), " .
                "area_m2 = ?, center_lat = ?, center_lng = ?, detection_metadata = ?::json, updated_at = NOW() " .
                "WHERE id = ?",
                [
                    $geometryJson,
                    $area,
                    (float) $shape->center_lat,
                    (float) $shape->center_lng,
                    json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    $footprint,
                ]
            );

            return response()->json([
                'saved' => true,
                'activated' => false,
                'footprint_id' => $footprint,
                'house_id' => $data['house_id'],
                'status' => 'candidate',
                'area_m2' => round($area, 2),
                'measured_area_m2' => round($expectedArea, 2),
                'area_ratio' => round($ratio, 4),
                'parcel_check' => $parcel && $pgTrue($parcel->has_boundary) ? 'within' : 'unavailable',
                'geometry' => json_decode((string) $shape->geometry_json, true),
                'message' => 'Sixitaanka saqafka waa la kaydiyey. Weli Candidate ayuu yahay, Active lama noqon.',
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        });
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
            if ($areaRatio === null || $areaRatio < 0.65) {
                throw ValidationException::withMessages([
                    'footprint' => ['Bedka saqafka AI-ga iyo cabbirka diiwaanka way kala fog yihiin. Sax polygon-ka Top View, hubi ballaca iyo dhererka, kadib mar kale xaqiiji. Is-waafajinta ugu yar ee tijaabada waa 65%.'],
                ]);
            }
            $parcelBoundary = DB::selectOne(
                "SELECT p.id AS parcel_id, p.boundary IS NOT NULL AS has_boundary, " .
                "CASE WHEN p.boundary IS NULL THEN NULL ELSE ST_Covers(p.boundary, f.footprint) END AS covers_roof " .
                "FROM gis_building_footprints f LEFT JOIN building_houses bh ON bh.house_id = ? " .
                "LEFT JOIN gis_land_parcels p ON p.id = COALESCE(f.land_parcel_id, bh.land_parcel_id) " .
                "WHERE f.id = ? LIMIT 1",
                [$data['house_id'], $footprint]
            );
            $pgTrue = static fn ($value): bool => $value === true || in_array(strtolower((string) $value), ['1', 't', 'true', 'yes', 'on'], true);
            if ($parcelBoundary && $pgTrue($parcelBoundary->has_boundary) && ! $pgTrue($parcelBoundary->covers_roof)) {
                throw ValidationException::withMessages([
                    'footprint' => ['Saqafka la doortay wuxuu ka baxayaa xuduudda parcel-ka ku xiran House ID-kan. Dooro ama sax saqafka saxda ah.'],
                ]);
            }
            $distanceScore = max(0.0, 1.0 - min($distance, $radius) / $radius) * 100.0;
            $confidence = (float) $candidate->confidence;
            $score = ($distanceScore * 0.75) + (($areaRatio ?? 0.5) * 100.0 * 0.10) + ($confidence * 100.0 * 0.15);

            $metadata = json_decode((string) ($candidate->detection_metadata ?? '{}'), true);
            if (! is_array($metadata)) $metadata = [];
            $manualEdit = $metadata['manual_edit'] ?? null;
            if (is_array($manualEdit) && ! empty($manualEdit['house_id'])) {
                abort_unless($manualEdit['house_id'] === $data['house_id']
                    && ($manualEdit['client_ref'] ?? '') === $data['client_ref'], 409,
                    'Polygon-kan la sixay waxaa loo diyaariyey House ID kale.');
            }
            $metadata['field_confirmation'] = [
                'client_ref' => $data['client_ref'],
                'house_id' => $data['house_id'],
                'gps_lat' => $lat,
                'gps_lng' => $lng,
                'gps_accuracy_m' => (float) $data['accuracy_m'],
                'measured_width_m' => (float) $data['width_m'],
                'measured_height_m' => (float) $data['height_m'],
                'measured_area_m2' => $expectedArea,
                'parcel_check' => $parcelBoundary && $pgTrue($parcelBoundary->has_boundary) ? 'within' : 'unavailable',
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
