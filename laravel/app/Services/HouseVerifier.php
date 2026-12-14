<?php
namespace App\Services;

use App\Models\BuildingHouse;

/** 6 hubin ee Slide 12: House ID, Location, GPS, Nooca, Xiriirka qofka, Sawirro */
class HouseVerifier
{
    public function __construct(private HouseIdService $ids) {}

    public function checks(BuildingHouse $h): array
    {
        $h->loadMissing('laan.subDistrict.district', 'occupants', 'photos');
        $kinds = $h->photos->pluck('kind')->all();
        return [
            'house_id' => [
                'ok' => $h->house_id === $this->ids->format($h->laan, $h->daris, $h->house_no)
                        && BuildingHouse::where('house_id', $h->house_id)->count() === 1,
                'msg' => 'House ID ma ku celcelin, wuxuuna la jaan qaadaa cinwaanka',
            ],
            'location' => [
                'ok' => (bool) optional($h->laan?->subDistrict?->district) && $h->daris > 0,
                'msg' => 'Degmo, waax, laan iyo daris waa is waafaqaan',
            ],
            'gps' => [
                'ok' => $h->lat !== null && $h->lng !== null
                        && $h->plus_code === PlusCode::encode($h->lat, $h->lng)
                        && $h->lat > 1.8 && $h->lat < 2.3 && $h->lng > 45.0 && $h->lng < 45.6, // Banaadir
                'msg' => 'GPS, Plus Code waa is waafaqaan, wuxuuna ku jiraa Banaadir',
            ],
            'type' => ['ok' => (bool) $h->category_id, 'msg' => 'Nooca dhismaha waa la doortay'],
            'occupant' => [
                'ok' => $h->occupants->isNotEmpty() && $h->occupants->every(fn ($o) => $o->role && $o->full_name),
                'msg' => 'Milkiile/kireyste/wakiil si cad ayaa loo qeexay',
            ],
            'photos' => ['ok' => in_array('building', $kinds), 'msg' => 'Sawir dhisme oo ku xiran House ID ayaa jira'],
        ];
    }

    public function passes(BuildingHouse $h): bool
    {
        return collect($this->checks($h))->every(fn ($c) => $c['ok']);
    }
}
