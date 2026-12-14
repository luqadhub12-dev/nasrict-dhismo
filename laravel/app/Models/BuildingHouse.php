<?php
namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class BuildingHouse extends Model
{
    use SoftDeletes;
    protected $guarded = ['id', 'house_id', 'status', 'gps_verified_at', 'verified_by', 'registered_by'];
    protected $casts = ['lat' => 'float', 'lng' => 'float', 'gps_verified_at' => 'datetime'];

    public function laan()      { return $this->belongsTo(Laan::class); }
    public function category()  { return $this->belongsTo(Category::class); }
    public function occupants() { return $this->hasMany(HouseOccupant::class); }
    public function photos()    { return $this->hasMany(HousePhoto::class); }
    public function fees()      { return $this->hasMany(RegistrationFee::class); }

    protected static function booted(): void
    {
        // Plus Code had weligiis laga soo saaro GPS-ka (ma noqon karo mid khaldan)
        static::saving(function (self $m) {
            if ($m->lat !== null && $m->lng !== null) {
                $m->plus_code = \App\Services\PlusCode::encode($m->lat, $m->lng);
                $m->maps_url  = \App\Services\PlusCode::mapsUrl($m->lat, $m->lng);
            }
        });
   // Diiwaan-raac otomaatig ah
        foreach (['created', 'updated', 'deleted'] as $ev) {
            static::$ev(fn (self $m) => AuditLog::record($ev, $m, $m->getChanges()));
        }
    }
}
