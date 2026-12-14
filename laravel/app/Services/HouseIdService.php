<?php
namespace App\Services;

use App\Models\{Laan, BuildingHouse};
use Illuminate\Support\Facades\DB;

class HouseIdService
{
    /** Koodhka laanta/goobta: degmo(2)+waax(2)+laan(2) => WBOKXG */
    public function laanCode(Laan $laan): string
    {
        $w = $laan->subDistrict; $d = $w->district;
        return strtoupper(trim($d->code) . trim($w->code) . trim($laan->code));
    }

    public function format(Laan $laan, int $daris, int $no): string
    {
        return sprintf('%s-%02d-%02d', $this->laanCode($laan), $daris, $no);   // WBOKXG-03-13
    }

    /** Qaabka dheer ee la mideynayo: GB-WB-OKT-XG-03-013 */
    public function full(Laan $laan, int $daris, int $no): string
    {
        $w = $laan->subDistrict; $d = $w->district;
        return sprintf('GB-%s-%s-%s-%02d-%03d', trim($d->code), trim($w->code), trim($laan->code), $daris, $no);
    }

    /** Lambarka xiga ee daris gudaheed – si badbaado leh (lock) si laba qof aysan isku lambar helin */
    public function nextNumber(int $laanId, int $daris): int
    {
        return DB::transaction(fn () =>
            1 + (int) BuildingHouse::withTrashed()->where('laan_id', $laanId)->where('daris', $daris)->lockForUpdate()->max('house_no'));
    }

    public function exists(int $laanId, int $daris, int $no): bool
    {
        return BuildingHouse::withTrashed()->where('laan_id', $laanId)->where('daris', $daris)->where('house_no', $no)->exists();
    }
}
