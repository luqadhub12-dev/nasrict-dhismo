<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DhismoRolesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['agent', 'verifier', 'admin'] as $r) Role::findOrCreate($r, 'web');
        // agent = diiwaangeli (App); verifier = hubiye (Web); admin = dhammaan
    }
}
