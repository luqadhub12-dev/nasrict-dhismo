<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHouseRequest;
use App\Models\{BuildingHouse, Category, Laan};
use App\Services\{HouseIdService, HouseVerifier, PlusCode};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HouseController extends Controller
{
    public function __construct(private HouseIdService $ids, private HouseVerifier $verifier) {}

    public function check(Request $r)
    {
        $r->validate(['laan_id' => 'required|exists:laans,id', 'daris' => 'required|integer']);
        $near = collect();
        if ($r->filled(['lat', 'lng'])) {
            $near = BuildingHouse::whereBetween('lat', [$r->lat - .00015, $r->lat + .00015])
                ->whereBetween('lng', [$r->lng - .00015, $r->lng + .00015])->get(['house_id', 'lat', 'lng']);
        }
        return [
            'next_number' => $this->ids->nextNumber($r->laan_id, $r->daris),
            'taken' => $r->filled('house_no') && $this->ids->exists($r->laan_id, $r->daris, $r->house_no),
            'nearby' => $near,
        ];
    }

    /** Versioned idempotent upsert. A replay cannot create a second row or overwrite newer data. */
    public function store(StoreHouseRequest $r)
    {
        $data = $r->validated();
        $existing = BuildingHouse::where('client_uuid', $data['client_uuid'])->first();
        $incomingVersion = (int) $data['sync_version'];

        if ($existing && $incomingVersion < (int) $existing->sync_version) {
            return response()->json([
                'message' => 'Diiwaankan waxaa Neon ka jira nooc ka cusub. Dib u soo deji xogta ka hor intaadan mar kale dirin.',
                'server_version' => (int) $existing->sync_version,
            ], 409);
        }
        if ($existing && $incomingVersion === (int) $existing->sync_version) {
            return response()->json($this->syncResponse($existing), 200);
        }

        $laan = Laan::with('subDistrict.district')->findOrFail($data['laan_id']);
        $category = !empty($data['category_id'])
            ? Category::findOrFail($data['category_id'])
            : Category::firstOrCreate(['name' => trim($data['category_name'])]);

        try {
            $house = DB::transaction(function () use ($r, $data, $existing, $incomingVersion, $laan, $category) {
                $houseNo = (int) $data['house_no'];
                $house = $existing ?: new BuildingHouse();
                $house->forceFill([
                    'client_uuid' => $data['client_uuid'],
                    'sync_version' => $incomingVersion,
                    'laan_id' => $laan->id,
                    'daris' => (int) $data['daris'],
                    'house_no' => $houseNo,
                    'category_id' => $category->id,
                    'details' => $data['details'] ?? null,
                    'width' => $data['width'] ?? null,
                    'height' => $data['height'] ?? null,
                    'floors' => $data['floors'] ?? null,
                    'lat' => $data['lat'],
                    'lng' => $data['lng'],
                    'plus_code' => PlusCode::encode($data['lat'], $data['lng']),
                    'maps_url' => PlusCode::mapsUrl($data['lat'], $data['lng']),
                    'status' => 'submitted',
                ]);
                if (!$existing) {
                    $house->registered_by = $r->user()->id;
                }
                $house->house_id = $this->ids->format($laan, $data['daris'], $houseNo);
                $house->save();

                $occupant = $data['occupant'];
                $currentOccupant = $house->occupants()->first();
                if ($currentOccupant) {
                    $currentOccupant->fill($occupant)->save();
                } else {
                    $house->occupants()->create($occupant);
                }

                return $house->fresh(['occupants', 'laan.subDistrict.district', 'category']);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $house = BuildingHouse::where('client_uuid', $data['client_uuid'])->first();
            if (!$house) {
                return response()->json([
                    'message' => 'Daris-kan iyo lambarkan dhisme waxaa Neon hore uga diiwaangashan diiwaan kale. Hubi lambarka ka hor Retry.',
                ], 409);
            }
            return response()->json($this->syncResponse($house), 200);
        }

        return response()->json($this->syncResponse($house), $existing ? 200 : 201);
    }

    private function syncResponse(BuildingHouse $house): array
    {
        $house->loadMissing(['occupants', 'laan.subDistrict.district', 'category']);
        return array_merge($house->toArray(), [
            'full_id' => $this->ids->full($house->laan, $house->daris, $house->house_no),
        ]);
    }

    /** Photo uploads are replace-by-kind, so a network retry does not create duplicate photo rows. */
    public function photo(Request $r, BuildingHouse $house)
    {
        $d = $r->validate([
            'kind' => 'required|in:person,building,door',
            'photo' => 'required|image|max:4096',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
        ]);

        $file = $r->file('photo');
        $extension = strtolower($file->guessExtension() ?: 'jpg');
        $filename = $d['kind'] . '.' . $extension;
        $path = $file->storeAs("houses/{$house->client_uuid}", $filename, 'private');
        if (!$path) {
            abort(500, 'Sawirka laguma kaydin karin server-ka.');
        }

        return $house->photos()->updateOrCreate(
            ['kind' => $d['kind']],
            [
                'path' => $path,
                'taken_at' => now(),
                'lat' => $d['lat'] ?? null,
                'lng' => $d['lng'] ?? null,
                'uploaded_by' => $r->user()->id,
            ]
        );
    }

    public function photoFile(Request $r, BuildingHouse $house, string $kind)
    {
        abort_unless(in_array($kind, ['person', 'building', 'door'], true), 404);
        $photo = $house->photos()->where('kind', $kind)->firstOrFail();
        abort_unless(Storage::disk('private')->exists($photo->path), 404, 'Sawirka lama helin kaydka server-ka.');
        return Storage::disk('private')->response($photo->path);
    }

    public function verify(Request $r, BuildingHouse $house)
    {
        $this->authorize('verify', $house);
        $checks = $this->verifier->checks($house);
        if ($r->boolean('approve')) {
            abort_unless(collect($checks)->every(fn ($c) => $c['ok']), 422, 'Hubinta way dhammaystirmin');
            $house->forceFill(['status' => 'verified', 'verified_by' => $r->user()->id, 'gps_verified_at' => now()])->save();
        }
        return ['status' => $house->status, 'checks' => $checks];
    }

    public function index(Request $r)
    {
        $page = BuildingHouse::with(['laan.subDistrict.district.region', 'category', 'occupants'])
            ->when($r->district_id, fn ($q, $v) => $q->whereHas('laan.subDistrict', fn ($w) => $w->where('district_id', $v)))
            ->when($r->sub_district_id, fn ($q, $v) => $q->whereHas('laan', fn ($w) => $w->where('sub_district_id', $v)))
            ->when($r->laan_id, fn ($q, $v) => $q->where('laan_id', $v))
            ->when($r->daris, fn ($q, $v) => $q->where('daris', $v))
            ->when($r->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($r->role, fn ($q, $v) => $q->whereHas('occupants', fn ($w) => $w->where('role', $v)))
            ->when($r->has('gps_verified'), fn ($q) => $r->boolean('gps_verified') ? $q->whereNotNull('gps_verified_at') : $q->whereNull('gps_verified_at'))
            ->when($r->q, fn ($q, $v) => $q->where('house_id', 'like', "%$v%"))
            ->latest()->paginate(min(max((int) $r->query('per_page', 50), 1), 100));

        // One-time, non-destructive identity backfill for older server rows created before client_uuid existed.
        foreach ($page->getCollection() as $legacyHouse) {
            if (!$legacyHouse->client_uuid) {
                // Preserve the original updated_at so a legacy-ID backfill is not mistaken for a user edit.
                $legacyHouse->timestamps = false;
                $legacyHouse->forceFill([
                    'client_uuid' => (string) Str::uuid(),
                    'sync_version' => max(1, (int) $legacyHouse->sync_version),
                ])->save();
                $legacyHouse->timestamps = true;
            }
        }
        return $page;
    }

    public function stats()
    {
        return [
            'registered' => BuildingHouse::count(),
            'gps_verified' => BuildingHouse::whereNotNull('gps_verified_at')->count(),
            'photos_complete' => BuildingHouse::whereHas('photos', fn ($q) => $q->where('kind', 'building'))->count(),
            'pending_review' => BuildingHouse::where('status', 'submitted')->count(),
        ];
    }
}
