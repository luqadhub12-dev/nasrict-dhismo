<?php
namespace App\Console;

use App\Models\{BuildingHouse, Laan};
use App\Services\{HouseIdService, PlusCode};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** php artisan houses:import-legacy  – ka soo guuri `houses` hore -> building_houses (ID-yada waa la ilaaliyaa) */
class ImportLegacyHouses extends Command
{
    protected $signature = 'houses:import-legacy {--dry}';
    protected $description = 'Guuri diiwaanka dhismayaasha hore';

    public function handle(HouseIdService $ids): int
    {
        $bad = 0;
        DB::table('houses')->orderBy('id')->chunkById(500, function ($rows) use ($ids, &$bad) {
            foreach ($rows as $r) {
                // r->serial_no = "WBOKXG-03-13"
                if (!preg_match('/^([A-Z]+)-(\d{1,2})-(\d{1,3})$/', trim($r->serial_no ?? ''), $m)) { $bad++; $this->warn("ID khaldan: #{$r->id}"); continue; }
                $laan = Laan::with('subDistrict.district')->find($r->laan_id ?? null);
                if (!$laan || $ids->laanCode($laan) !== $m[1]) { $bad++; $this->warn("Laan/ID is-khilaafsan: #{$r->id}"); continue; }
                if ($this->option('dry')) continue;
                BuildingHouse::unguard();
                BuildingHouse::firstOrCreate(['house_id' => $r->serial_no], [
                    'laan_id' => $laan->id, 'daris' => (int) $m[2], 'house_no' => (int) $m[3],
                    'lat' => $r->latitude, 'lng' => $r->longitude,
                    'plus_code' => $r->latitude ? PlusCode::encode($r->latitude, $r->longitude) : null,
                    'status' => 'submitted', 'registered_by' => $r->user_id ?? 1,
                ]);
            }
        });
        $this->info("Dhammaad. Diiwaanno u baahan sax: $bad");
        return self::SUCCESS;
    }
}
