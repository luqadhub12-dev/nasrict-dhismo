<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HousePhoto extends Model
{
    protected $guarded = ['id'];
    public function house() { return $this->belongsTo(BuildingHouse::class, 'building_house_id'); }
}
