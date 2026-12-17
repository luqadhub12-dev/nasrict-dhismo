<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laan extends Model
{
    protected $table = 'laans';

    protected $fillable = ['sub_district_id', 'name', 'code'];

    public function subDistrict(): BelongsTo
    {
        return $this->belongsTo(SubDistrict::class, 'sub_district_id');
    }

    public function buildingHouses(): HasMany
    {
        return $this->hasMany(BuildingHouse::class, 'laan_id');
    }
}
