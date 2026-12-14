<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HouseOccupant extends Model
{
    protected $table = 'house_occupants';
    protected $guarded = ['id'];
    public function house() { return $this->belongsTo(BuildingHouse::class, 'building_house_id'); }
}
