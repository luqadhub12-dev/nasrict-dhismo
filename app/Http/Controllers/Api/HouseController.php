<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHouseRequest;
use App\Models\{BuildingHouse, Laan};
use App\Services\{HouseIdService, HouseVerifier, PlusCode};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HouseController extends Controller
{
    public function __construct(private HouseIdService $ids, private HouseVerifier $verifier) {}


    private function denyRegistrar(Request $request): void
    {
        abort_if(
            strtolower((string) ($request->user()?->role ?? '')) === 'registrar',
            403,
            'Registrar-ku ma geli karo qaybta maamulka dhismayaasha.'
        );
    }

/** Tallaabo 3 "Aqoonso": hubi in dhismuhu hore u jirin (lambar ama GPS ku dhow 15m) */
    public function check(Request $r)
    {
        $this->denyRegistrar($r);
        $r->validate(['laan_id' => 'required|exists:laans,id', 'daris' => 'required|integer']);
        $near = collect();
        if ($r->filled(['lat', 'lng'])) {
            $near = BuildingHouse::whereBetween('lat', [$r->lat - .00015, $r->lat + .00015])
                ->whereBetween('lng', [$r->lng - .00015, $r->lng + .00015])->get(['house_id', 'lat', 'lng']);
        }
        return [
            'next_number' => $this->ids->nextNumber($r->laan_id, $r->daris),
            'taken'       => $r->filled('house_no') && $this->ids->exists($r->laan_id, $r->daris, $r->house_no),
            'nearby'      => $near,
        ];
    }

    /** Tallaabo 4-7: House ID + GPS + diiwaan + gudbi */
    public function store(StoreHouseRequest $r)
    {
        $this->denyRegistrar($r);
        $laan = Laan::with('subDistrict.district')->findOrFail($r->laan_id);

        $house = DB::transaction(function () use ($r, $laan) {
            $no = $r->house_no ?: $this->ids->nextNumber($laan->id, $r->daris);
            $house = BuildingHouse::make($r->safe()->except('occupant', 'house_no') + ['house_no' => $no]);
            $house->house_id      = $this->ids->format($laan, $r->daris, $no);
            $house->plus_code     = PlusCode::encode($r->lat, $r->lng);
            $house->maps_url      = PlusCode::mapsUrl($r->lat, $r->lng);
            $house->status        = 'submitted';
            $house->registered_by = $r->user()->id;
            $house->save();
            $house->occupants()->create($r->input('occupant'));
            return $house;
        });

        return response()->json(array_merge($house->load('occupants')->toArray(), ['full_id' => $this->ids->full($laan, $house->daris, $house->house_no)]), 201);
    }

    public function photo(Request $r, BuildingHouse $house)
    {
        $this->denyRegistrar($r);
        $d = $r->validate(['kind' => 'required|in:person,building,door', 'photo' => 'required|image|max:4096',
                           'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric']);
        return $house->photos()->create([
            'kind' => $d['kind'], 'path' => $r->file('photo')->store("houses/{$house->house_id}", 'private'),
            'taken_at' => now(), 'lat' => $d['lat'] ?? null, 'lng' => $d['lng'] ?? null, 'uploaded_by' => $r->user()->id,
        ]);
    }

    /** Web: hubinta (Slide 12) */
    public function verify(Request $r, BuildingHouse $house)
    {
        $this->denyRegistrar($r);
        $this->authorize('verify', $house);
        $checks = $this->verifier->checks($house);
        if ($r->boolean('approve')) {
            abort_unless(collect($checks)->every(fn ($c) => $c['ok']), 422, 'Hubinta way dhammaystirmin');
            $house->forceFill(['status' => 'verified', 'verified_by' => $r->user()->id, 'gps_verified_at' => now()])->save();
        }
        return ['status' => $house->status, 'checks' => $checks];
    }

    public function index(Request $r)       // shaandhaynta Slide 14
    {
        $this->denyRegistrar($r);
        return BuildingHouse::with('laan.subDistrict.district', 'category')
            ->when($r->district_id, fn ($q, $v) => $q->whereHas('laan.subDistrict', fn ($w) => $w->where('district_id', $v)))
            ->when($r->sub_district_id, fn ($q, $v) => $q->whereHas('laan', fn ($w) => $w->where('sub_district_id', $v)))
            ->when($r->laan_id, fn ($q, $v) => $q->where('laan_id', $v))
            ->when($r->daris, fn ($q, $v) => $q->where('daris', $v))
            ->when($r->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($r->role, fn ($q, $v) => $q->whereHas('occupants', fn ($w) => $w->where('role', $v)))
            ->when($r->has('gps_verified'), fn ($q) => $r->boolean('gps_verified') ? $q->whereNotNull('gps_verified_at') : $q->whereNull('gps_verified_at'))
            ->when($r->q, fn ($q, $v) => $q->where('house_id', 'like', "%$v%"))
            ->latest()->paginate(50);
    }

    public function stats(Request $r)                 // Dashboard (Slide 14) – lambar dhab ah
    {
        $this->denyRegistrar($r);
        return [
            'registered'      => BuildingHouse::count(),
            'gps_verified'    => BuildingHouse::whereNotNull('gps_verified_at')->count(),
            'photos_complete' => BuildingHouse::whereHas('photos', fn ($q) => $q->where('kind', 'building'))->count(),
            'pending_review'  => BuildingHouse::where('status', 'submitted')->count(),
        ];
    }
}
