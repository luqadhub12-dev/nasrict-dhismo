<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubDistrict extends Model
{
    protected $fillable = ['district_id', 'name', 'code'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function laans(): HasMany
    {
        return $this->hasMany(Laan::class, 'sub_district_id');
    }
}
