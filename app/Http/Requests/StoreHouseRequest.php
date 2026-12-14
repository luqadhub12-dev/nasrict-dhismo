<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Isla Request waxaa isticmaala Web (Backpack) iyo App (API) => natiijo isku mid ah */
class StoreHouseRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('create', \App\Models\BuildingHouse::class); }

    /** Haddii Plus Code la soo diro lat/lng la'aan -> u beddel GPS */
    protected function prepareForValidation(): void
    {
        if ($this->filled('plus_code') && !$this->filled('lat')) {
            try { [$lat, $lng] = \App\Services\PlusCode::decode($this->plus_code); $this->merge(compact('lat', 'lng')); }
            catch (\InvalidArgumentException $e) { /* validation ayaa qabanaya */ }
        }
    }

    public function rules(): array
    {
        $role = $this->input('occupant.role');
        return [
            'laan_id'     => ['required', 'exists:laans,id'],
            'daris'       => ['required', 'integer', 'between:1,99'],
            'house_no'    => ['nullable', 'integer', 'between:1,999',
                Rule::unique('building_houses', 'house_no')
                    ->where('laan_id', $this->laan_id)->where('daris', $this->daris)->ignore($this->route('house'))],
            'category_id' => ['required', 'exists:categories,id'],
            'details'     => ['nullable', 'string', 'max:1000'],
            'floors'      => ['nullable', 'integer', 'between:0,60'],
            'width'       => ['nullable', 'numeric', 'min:0'], 'height' => ['nullable', 'numeric', 'min:0'],
            'plus_code'   => ['nullable', 'regex:/^[23456789CFGHJMPQRVWX]{8}\\+[23456789CFGHJMPQRVWX]{2}$/i'],
            'lat'         => ['required', 'numeric', 'between:1.8,2.3'],     // Banaadir
            'lng'         => ['required', 'numeric', 'between:45.0,45.6'],

            'occupant.role'      => ['required', Rule::in(['milkiile', 'kireyste', 'wakiil', 'waqaf_dowlad', 'kale'])],
            'occupant.full_name' => ['required_unless:occupant.role,waqaf_dowlad', 'nullable', 'string', 'max:120'],
            'occupant.phone'     => ['nullable', 'regex:/^\+?[0-9]{7,15}$/'],
            'occupant.org_name'  => [Rule::requiredIf($role === 'waqaf_dowlad'), 'nullable', 'string'],
            'occupant.owner_name'  => [Rule::requiredIf($role === 'kireyste'), 'nullable', 'string'],
            'occupant.owner_phone' => ['nullable', 'regex:/^\+?[0-9]{7,15}$/'],
            'occupant.proof_note'  => [Rule::requiredIf($role === 'wakiil'), 'nullable', 'string'],
            'occupant.other_reason'=> [Rule::requiredIf($role === 'kale'), 'nullable', 'string'],
            // Xogta aqoonsiga: kaliya hadda 'legal_basis' la bixiyo (xog ugu yar)
            'occupant.mother_name' => ['nullable', 'string', 'required_with:occupant.legal_basis'],
            'occupant.legal_basis' => ['nullable', 'string'],
        ];
    }
}
