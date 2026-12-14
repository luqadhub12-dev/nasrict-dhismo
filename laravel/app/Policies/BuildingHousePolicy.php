<?php
namespace App\Policies;

use App\Models\{BuildingHouse, User};

/** Helitaan xaddidan: agent = diiwaangeli, verifier = hubin, admin = dhammaan */
class BuildingHousePolicy
{
    public function create(User $u): bool { return $u->hasAnyRole(['agent', 'admin']); }
    public function view(User $u, BuildingHouse $h): bool { return $u->hasAnyRole(['verifier', 'admin']) || $h->registered_by === $u->id; }
    public function update(User $u, BuildingHouse $h): bool
    {
        return $u->hasRole('admin') || ($h->registered_by === $u->id && in_array($h->status, ['draft', 'submitted', 'rejected']));
    }
    public function verify(User $u, BuildingHouse $h): bool { return $u->hasAnyRole(['verifier', 'admin']); }
    public function delete(User $u, BuildingHouse $h): bool { return $u->hasRole('admin'); }
}
