<?php

namespace App\Http\Requests;

use App\Models\BuildingHouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BuildingHouse::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('plus_code') && !$this->filled('lat')) {
            try {
                [$lat, $lng] = \App\Services\PlusCode::decode($this->plus_code);
                $this->merge(compact('lat', 'lng'));
            } catch (\InvalidArgumentException $e) {
                // Validation below returns a normal API validation response.
            }
        }
    }

    public function rules(): array
    {
        $role = $this->input('occupant.role');
        $existingId = null;
        if ($this->filled('client_uuid')) {
            $existingId = BuildingHouse::where('client_uuid', $this->input('client_uuid'))->value('id');
        }

        return [
            'client_uuid' => ['required', 'uuid'],
            'sync_version' => ['required', 'integer', 'min:1'],
            'laan_id' => ['required', 'exists:laans,id'],
            'daris' => ['required', 'integer', 'between:1,99'],
            'house_no' => [
                'required', 'integer', 'between:1,999',
                Rule::unique('building_houses', 'house_no')
                    ->where('laan_id', $this->input('laan_id'))
                    ->where('daris', $this->input('daris'))
                    ->ignore($existingId),
            ],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'category_name' => ['required_without:category_id', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:8000'],
            'floors' => ['nullable', 'integer', 'between:0,60'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'plus_code' => ['nullable', 'regex:/^[23456789CFGHJMPQRVWX]{8}\+[23456789CFGHJMPQRVWX]{2}$/i'],
            'lat' => ['required', 'numeric', 'between:-1.9,12.1'],
            'lng' => ['required', 'numeric', 'between:40.8,51.7'],
            'occupant.role' => ['required', Rule::in(['milkiile', 'kireyste', 'wakiil', 'waqaf_dowlad', 'kale'])],
            'occupant.full_name' => ['required', 'string', 'max:120'],
            'occupant.phone' => ['nullable', 'regex:/^\+?[0-9]{7,15}$/'],
            'occupant.org_name' => [Rule::requiredIf($role === 'waqaf_dowlad'), 'nullable', 'string', 'max:255'],
            'occupant.owner_name' => [Rule::requiredIf(in_array($role, ['kireyste', 'wakiil'], true)), 'nullable', 'string', 'max:255'],
            'occupant.owner_phone' => ['nullable', 'regex:/^\+?[0-9]{7,15}$/'],
            'occupant.proof_note' => [Rule::requiredIf($role === 'wakiil'), 'nullable', 'string', 'max:255'],
            'occupant.other_reason' => [Rule::requiredIf($role === 'kale'), 'nullable', 'string', 'max:255'],
        ];
    }
}
