<?php
namespace App\Http\Resources;

use App\Services\HouseIdService;
use Illuminate\Http\Resources\Json\JsonResource;

/** Jawaab isku mid ah Web iyo App */
class HouseResource extends JsonResource
{
    public function toArray($request): array
    {
        $l = $this->laan; $w = $l?->subDistrict; $d = $w?->district;
        return [
            'house_id' => $this->house_id,
            'full_id'  => $l ? app(HouseIdService::class)->full($l, $this->daris, $this->house_no) : null,
            'degmo' => $d?->name, 'waax' => $w?->name, 'laan' => $l?->name,
            'daris' => $this->daris, 'house_no' => $this->house_no,
            'category' => $this->category?->name, 'status' => $this->status,
            'gps' => ['plus_code' => $this->plus_code, 'lat' => $this->lat, 'lng' => $this->lng, 'maps_url' => $this->maps_url,
                      'verified' => (bool) $this->gps_verified_at],
            'occupants' => $this->whenLoaded('occupants'),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'kind' => $p->kind, 'url' => route('house.photo', $p->id), 'taken_at' => $p->taken_at])),
        ];
    }
}
