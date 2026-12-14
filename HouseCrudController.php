<?php
namespace App\Http\Controllers\Admin;

use App\Models\{BuildingHouse, District, SubDistrict, Laan, Category};
use App\Services\HouseVerifier;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/** Web maamulka: liis, shaandhayn, warqadda dhismaha, hubin. Xogta ku dar ma qabto – App ayaa qabta (Slide 3) */
class HouseCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(BuildingHouse::class);
        CRUD::setRoute(backpack_url('dhismo'));
        CRUD::setEntityNameStrings('dhisme', 'Dhismayaasha');
        CRUD::with(['laan.subDistrict.district', 'category']);
    }

    protected function setupListOperation(): void
    {
        CRUD::addColumn(['name' => 'house_id', 'label' => 'House ID']);
        CRUD::addColumn(['name' => 'degmo', 'label' => 'Degmo', 'type' => 'closure',
            'function' => fn ($e) => $e->laan?->subDistrict?->district?->name]);
        CRUD::addColumn(['name' => 'waax', 'label' => 'Waax', 'type' => 'closure',
            'function' => fn ($e) => $e->laan?->subDistrict?->name]);
        CRUD::addColumn(['name' => 'laan', 'label' => 'Laan', 'type' => 'closure', 'function' => fn ($e) => $e->laan?->name]);
        CRUD::addColumn(['name' => 'daris', 'label' => 'Daris']);
        CRUD::addColumn(['name' => 'house_no', 'label' => 'Guri']);
        CRUD::addColumn(['name' => 'category', 'label' => 'Nooca', 'type' => 'closure', 'function' => fn ($e) => $e->category?->name]);
        CRUD::addColumn(['name' => 'status', 'label' => 'Xaalad']);
        CRUD::addColumn(['name' => 'plus_code', 'label' => 'GPS (Plus Code)', 'type' => 'closure',
            'function' => fn ($e) => $e->plus_code
                ? '<a target="_blank" href="'.e($e->maps_url).'"><b>'.e($e->plus_code).'</b></a>' : '—', 'escaped' => false]);

        // Shaandhooyinka (Slide 14) – magacyo sax ah, Waaxda waxay muujisaa Degmadeeda
        CRUD::addFilter(['name' => 'district', 'type' => 'select2', 'label' => 'Degmo'],
            fn () => District::orderBy('name')->pluck('name', 'id')->all(),
            fn ($v) => CRUD::addClause('whereHas', 'laan.subDistrict', fn ($q) => $q->where('district_id', $v)));
        CRUD::addFilter(['name' => 'sub_district', 'type' => 'select2', 'label' => 'Waax'],
            fn () => SubDistrict::with('district')->get()->mapWithKeys(fn ($w) => [$w->id => "{$w->name} — {$w->district?->name}"])->all(),
            fn ($v) => CRUD::addClause('whereHas', 'laan', fn ($q) => $q->where('sub_district_id', $v)));
        CRUD::addFilter(['name' => 'category', 'type' => 'dropdown', 'label' => 'Nooca dhismaha'],
            fn () => Category::pluck('name', 'id')->all(), fn ($v) => CRUD::addClause('where', 'category_id', $v));
        CRUD::addFilter(['name' => 'gps', 'type' => 'dropdown', 'label' => 'GPS'],
            ['1' => 'La xaqiijiyey', '0' => 'Aan la xaqiijin'],
            fn ($v) => $v ? CRUD::addClause('whereNotNull', 'gps_verified_at') : CRUD::addClause('whereNull', 'gps_verified_at'));
        CRUD::addFilter(['name' => 'role', 'type' => 'dropdown', 'label' => 'Nooca deganaha'],
            ['milkiile' => 'Milkiile', 'kireyste' => 'Kireyste', 'wakiil' => 'Wakiil', 'waqaf_dowlad' => 'Waqaf/Dowlad', 'kale' => 'Kale'],
            fn ($v) => CRUD::addClause('whereHas', 'occupants', fn ($q) => $q->where('role', $v)));
    }

    /** Warqadda dhismaha (Slide 10) */
    public function show($id)
    {
        $house = BuildingHouse::with('laan.subDistrict.district', 'category', 'occupants', 'photos')->findOrFail($id);
        $this->authorize('view', $house);
        \App\Models\AuditLog::record('view', $house);
        return view('dhismo::admin.house_letter', ['h' => $house, 'checks' => app(HouseVerifier::class)->checks($house)]);
    }
}
