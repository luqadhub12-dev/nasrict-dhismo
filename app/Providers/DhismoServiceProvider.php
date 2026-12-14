<?php
namespace App\Providers;

use App\Console\ImportLegacyHouses;
use App\Models\BuildingHouse;
use App\Policies\BuildingHousePolicy;
use Illuminate\Support\Facades\{Gate, Route};
use Illuminate\Support\ServiceProvider;

/** Ku dar config/app.php -> providers */
class DhismoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(BuildingHouse::class, BuildingHousePolicy::class);
        $this->commands([ImportLegacyHouses::class]);
        $this->loadRoutesFrom(base_path('routes/dhismo.php'));
        $this->loadViewsFrom(resource_path('views'), 'dhismo');

        // Sawirrada waa gaar: kaliya isticmaale xaq leh
        Route::middleware(['web', 'auth'])->get('house-photo/{photo}', function (\App\Models\HousePhoto $photo) {
            abort_unless(request()->user()->can('view', $photo->house), 403);
            \App\Models\AuditLog::record('view', $photo);
            return \Storage::disk('private')->response($photo->path);
        })->name('house.photo');
    }
}
