<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BuildingHouse;
use App\Models\District;
use App\Models\Laan;
use App\Models\Region;
use App\Models\SubDistrict;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        $user = $request->user();
        $role = strtolower((string) ($user?->role ?? ''));
        $isAdmin = $role === 'admin' || $role === 'super-admin';

        if (! $isAdmin && $user && method_exists($user, 'hasRole')) {
            $isAdmin = $user->hasRole('admin');
        }

        abort_unless($isAdmin, 403, 'Maamulka goobaha waxaa geli kara Admin oo keliya.');
    }

    private function shortCode(mixed $value, string $field = 'code'): string
    {
        $code = strtoupper(trim((string) $value));

        if (! preg_match('/^[A-Z0-9]{2}$/', $code)) {
            throw ValidationException::withMessages([
                $field => ['Koodhku waa inuu noqdaa laba xaraf ama lambar, tusaale WB, 01 ama XG.'],
            ]);
        }

        return $code;
    }

    private function cleanName(mixed $value, string $field): string
    {
        $name = trim((string) $value);
        if ($name === '' || mb_strlen($name) > 120) {
            throw ValidationException::withMessages([
                $field => ['Magacu waa inuu ahaadaa 1 ilaa 120 xaraf.'],
            ]);
        }
        return $name;
    }

    private function payload(): array
    {
        $regions = Region::query()->orderBy('name')->pluck('name')->values()->all();
        $geo = [];
        // Separate stable database IDs for the sync client. The legacy geo shape remains unchanged.
        $locationIds = [];

        $districts = District::query()
            ->with(['region', 'subDistricts.laans'])
            ->orderBy('name')
            ->get();

        foreach ($districts as $district) {
            $wards = [];
            $idWards = [];
            foreach ($district->subDistricts as $ward) {
                $branches = [];
                $idBranches = [];
                foreach ($ward->laans as $branch) {
                    $branches[$branch->name] = (string) $branch->code;
                    $idBranches[$branch->name] = (int) $branch->id;
                }
                $idWards[$ward->name] = [
                    'id' => (int) $ward->id,
                    'branches' => $idBranches,
                ];
                $wards[$ward->name] = [
                    'code' => (string) $ward->code,
                    'l' => $branches,
                ];
            }

            $regionName = $district->region?->name ?? 'Banaadir';
            $geo[$district->name] = [
                'region' => $regionName,
                'code' => (string) $district->code,
                'w' => $wards,
            ];
            $locationIds[$district->name] = [
                'id' => (int) $district->id,
                'region' => $regionName,
                'wards' => $idWards,
            ];
        }

        return [
            'regions' => $regions,
            'geo' => $geo,
            'location_ids' => $locationIds,
            'counts' => [
                'regions' => count($regions),
                'districts' => $districts->count(),
                'wards' => $districts->sum(fn ($d) => $d->subDistricts->count()),
                'branches' => $districts->sum(fn ($d) => $d->subDistricts->sum(fn ($w) => $w->laans->count())),
            ],
        ];
    }

    private function ensureUniqueName(string $table, string $name, ?int $exceptId = null): void
    {
        $query = DB::table($table)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
        if ($exceptId) {
            $query->where('id', '<>', $exceptId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Magacan hore ayuu u diiwaangashan yahay.'],
            ]);
        }
    }

    /** Public, read-only location tree for registration dropdowns on every staff device. */
    public function publicIndex()
    {
        return response()->json($this->payload())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);
        return response()->json($this->payload());
    }

    public function import(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'regions' => ['required', 'array', 'max:100'],
            'regions.*' => ['required', 'string', 'max:120'],
            'geo' => ['required', 'array', 'max:1000'],
        ]);

        $counts = ['districts' => 0, 'wards' => 0, 'branches' => 0];

        DB::transaction(function () use ($data, &$counts) {
            foreach ($data['regions'] as $regionNameRaw) {
                $regionName = $this->cleanName($regionNameRaw, 'regions');
                Region::firstOrCreate(['name' => $regionName]);
            }

            foreach ($data['geo'] as $districtNameRaw => $districtData) {
                $districtName = $this->cleanName($districtNameRaw, 'district');
                if (! is_array($districtData)) {
                    continue;
                }

                $regionName = $this->cleanName($districtData['region'] ?? 'Banaadir', 'region');
                $region = Region::firstOrCreate(['name' => $regionName]);
                $districtCode = $this->shortCode($districtData['code'] ?? '', 'district_code');

                $district = District::where('code', $districtCode)->first();
                if ($district && $district->region_id && $district->region_id !== $region->id) {
                    throw ValidationException::withMessages([
                        'district_code' => ["Koodhka degmada {$districtCode} waxaa hore u isticmaala gobol kale."],
                    ]);
                }

                $nameConflict = District::whereRaw('LOWER(name) = ?', [mb_strtolower($districtName)])
                    ->when($district, fn ($q) => $q->where('id', '<>', $district->id))
                    ->exists();
                if ($nameConflict) {
                    throw ValidationException::withMessages([
                        'district' => ["Degmada {$districtName} waxay hore ugu jirtaa liiska. Magaceeda hubi."],
                    ]);
                }

                if (! $district) {
                    $district = District::create([
                        'region_id' => $region->id,
                        'name' => $districtName,
                        'code' => $districtCode,
                    ]);
                } else {
                    $district->update([
                        'region_id' => $region->id,
                        'name' => $districtName,
                    ]);
                }
                $counts['districts']++;

                foreach (($districtData['w'] ?? []) as $wardNameRaw => $wardData) {
                    if (! is_array($wardData)) {
                        continue;
                    }
                    $wardName = $this->cleanName($wardNameRaw, 'ward');
                    $wardCode = $this->shortCode($wardData['code'] ?? '', 'ward_code');
                    $ward = SubDistrict::updateOrCreate(
                        ['district_id' => $district->id, 'code' => $wardCode],
                        ['name' => $wardName]
                    );
                    $counts['wards']++;

                    foreach (($wardData['l'] ?? []) as $branchNameRaw => $branchCodeRaw) {
                        $branchName = $this->cleanName($branchNameRaw, 'branch');
                        $branchCode = $this->shortCode($branchCodeRaw, 'branch_code');
                        Laan::updateOrCreate(
                            ['sub_district_id' => $ward->id, 'code' => $branchCode],
                            ['name' => $branchName]
                        );
                        $counts['branches']++;
                    }
                }
            }
        });

        return response()->json([
            'message' => 'Xogta waa la isku daray. Xogtii hore ee Neon lama tirtirin.',
            'imported' => $counts,
            ...$this->payload(),
        ]);
    }

    public function storeRegion(Request $request)
    {
        $this->ensureAdmin($request);
        $name = $this->cleanName($request->input('name'), 'name');
        $this->ensureUniqueName('regions', $name);
        Region::create(['name' => $name]);
        return response()->json($this->payload(), 201);
    }

    public function updateRegion(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'old_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $region = Region::where('name', $data['old_name'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $this->ensureUniqueName('regions', $name, $region->id);
        $region->update(['name' => $name]);
        return response()->json($this->payload());
    }

    public function deleteRegion(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $region = Region::where('name', $data['name'])->firstOrFail();
        if ($region->districts()->exists()) {
            return response()->json(['message' => 'Gobolkan weli waxaa ku jira degmooyin. Marka hore u wareeji ama tirtir degmooyinkiisa.'], 422);
        }
        $region->delete();
        return response()->json($this->payload());
    }

    public function storeDistrict(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['region' => ['required', 'string', 'max:120']]);
        $name = $this->cleanName($request->input('name'), 'name');
        $code = $this->shortCode($request->input('code'));
        $region = Region::where('name', $data['region'])->firstOrFail();
        $this->ensureUniqueName('districts', $name);
        if (District::where('code', $code)->exists()) {
            throw ValidationException::withMessages(['code' => ['Koodhka degmada hore ayaa loo isticmaalay.']]);
        }
        District::create(['region_id' => $region->id, 'name' => $name, 'code' => $code]);
        return response()->json($this->payload(), 201);
    }

    public function updateDistrict(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'region' => ['required', 'string', 'max:120'],
            'old_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z0-9]{2}$/'],
        ]);
        $region = Region::where('name', $data['region'])->firstOrFail();
        $district = District::where('region_id', $region->id)->where('name', $data['old_name'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $code = $this->shortCode($data['code']);
        $this->ensureUniqueName('districts', $name, $district->id);
        $codeOwner = District::where('code', $code)->where('id', '<>', $district->id)->exists();
        if ($codeOwner) {
            throw ValidationException::withMessages(['code' => ['Koodhkan degmo kale ayaa isticmaasha.']]);
        }
        if ($code !== $district->code && BuildingHouse::withTrashed()->whereHas('laan.subDistrict.district', fn ($q) => $q->whereKey($district->id))->exists()) {
            return response()->json(['message' => 'Magaca degmada waad sixi kartaa, laakiin code-ka lama beddeli karo maadaama dhismayaal hore loogu sameeyey. Tani waxay ilaalinaysaa House ID-yada.'], 422);
        }
        $district->update(['name' => $name, 'code' => $code]);
        return response()->json($this->payload());
    }

    public function deleteDistrict(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['region' => ['required', 'string'], 'name' => ['required', 'string']]);
        $region = Region::where('name', $data['region'])->firstOrFail();
        $district = District::where('region_id', $region->id)->where('name', $data['name'])->firstOrFail();
        if (BuildingHouse::withTrashed()->whereHas('laan.subDistrict.district', fn ($q) => $q->whereKey($district->id))->exists()) {
            return response()->json(['message' => 'Degmadan lama tirtiri karo, sababtoo ah dhismayaal ayaa ku xiran. Marka hore dib u eeg diiwaannadaas.'], 422);
        }
        $district->delete();
        return response()->json($this->payload());
    }

    public function storeWard(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'district' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $code = $this->shortCode($request->input('code'));
        $existingName = SubDistrict::where('district_id', $district->id)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists();
        if ($existingName || SubDistrict::where('district_id', $district->id)->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['name' => ['Magaca ama koodhka waaxdan degmada gudaheeda hore ayaa loo isticmaalay.']]);
        }
        SubDistrict::create(['district_id' => $district->id, 'name' => $name, 'code' => $code]);
        return response()->json($this->payload(), 201);
    }

    public function updateWard(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'district' => ['required', 'string', 'max:120'],
            'old_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z0-9]{2}$/'],
        ]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $ward = SubDistrict::where('district_id', $district->id)->where('name', $data['old_name'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $code = $this->shortCode($data['code']);
        if (SubDistrict::where('district_id', $district->id)->where('id', '<>', $ward->id)->where(function ($q) use ($name, $code) {
            $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->orWhere('code', $code);
        })->exists()) {
            throw ValidationException::withMessages(['name' => ['Magaca ama koodhka waaxda hore ayaa loo isticmaalay degmadaas.']]);
        }
        if ($code !== $ward->code && BuildingHouse::withTrashed()->whereHas('laan', fn ($q) => $q->where('sub_district_id', $ward->id))->exists()) {
            return response()->json(['message' => 'Magaca waaxda waad sixi kartaa, laakiin code-keeda lama beddeli karo maadaama dhismayaal ku xiran yihiin.'], 422);
        }
        $ward->update(['name' => $name, 'code' => $code]);
        return response()->json($this->payload());
    }

    public function deleteWard(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['district' => ['required', 'string'], 'name' => ['required', 'string']]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $ward = SubDistrict::where('district_id', $district->id)->where('name', $data['name'])->firstOrFail();
        if (BuildingHouse::withTrashed()->whereHas('laan', fn ($q) => $q->where('sub_district_id', $ward->id))->exists()) {
            return response()->json(['message' => 'Waaxdan lama tirtiri karo, sababtoo ah dhismayaal ayaa ku xiran.'], 422);
        }
        $ward->delete();
        return response()->json($this->payload());
    }

    public function storeBranch(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'ward' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $ward = SubDistrict::where('district_id', $district->id)->where('name', $data['ward'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $code = $this->shortCode($request->input('code'));
        if (Laan::where('sub_district_id', $ward->id)->where(function ($q) use ($name, $code) {
            $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->orWhere('code', $code);
        })->exists()) {
            throw ValidationException::withMessages(['name' => ['Magaca ama koodhka laanta waaxdan gudaheeda hore ayaa loo isticmaalay.']]);
        }
        Laan::create(['sub_district_id' => $ward->id, 'name' => $name, 'code' => $code]);
        return response()->json($this->payload(), 201);
    }

    public function updateBranch(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'district' => ['required', 'string', 'max:120'],
            'ward' => ['required', 'string', 'max:120'],
            'old_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z0-9]{2}$/'],
        ]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $ward = SubDistrict::where('district_id', $district->id)->where('name', $data['ward'])->firstOrFail();
        $branch = Laan::where('sub_district_id', $ward->id)->where('name', $data['old_name'])->firstOrFail();
        $name = $this->cleanName($data['name'], 'name');
        $code = $this->shortCode($data['code']);
        if (Laan::where('sub_district_id', $ward->id)->where('id', '<>', $branch->id)->where(function ($q) use ($name, $code) {
            $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->orWhere('code', $code);
        })->exists()) {
            throw ValidationException::withMessages(['name' => ['Magaca ama koodhka laanta waaxdan gudaheeda hore ayaa loo isticmaalay.']]);
        }
        if ($code !== $branch->code && BuildingHouse::withTrashed()->where('laan_id', $branch->id)->exists()) {
            return response()->json(['message' => 'Magaca laanta waad sixi kartaa, laakiin code-keeda lama beddeli karo maadaama dhismayaal ku xiran yihiin. Tani waxay ilaalinaysaa House ID-yada.'], 422);
        }
        $branch->update(['name' => $name, 'code' => $code]);
        return response()->json($this->payload());
    }

    public function deleteBranch(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'district' => ['required', 'string'],
            'ward' => ['required', 'string'],
            'name' => ['required', 'string'],
        ]);
        $district = District::where('name', $data['district'])->firstOrFail();
        $ward = SubDistrict::where('district_id', $district->id)->where('name', $data['ward'])->firstOrFail();
        $branch = Laan::where('sub_district_id', $ward->id)->where('name', $data['name'])->firstOrFail();
        if (BuildingHouse::withTrashed()->where('laan_id', $branch->id)->exists()) {
            return response()->json(['message' => 'Laantan lama tirtiri karo, sababtoo ah dhismayaal ayaa ku xiran.'], 422);
        }
        $branch->delete();
        return response()->json($this->payload());
    }
}
