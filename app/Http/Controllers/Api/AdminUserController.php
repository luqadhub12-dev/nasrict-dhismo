<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        $role = strtolower((string) ($request->user()?->role ?? ''));
        abort_unless(in_array($role, ['admin', 'super-admin'], true), 403,
            'Maamulka shaqaalaha waxaa geli kara Admin oo keliya.');
    }

    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'department' => $user->department,
            'phone' => $user->phone,
            'profile_photo_data' => $user->profile_photo_data,
            'assigned_district_id' => $user->assigned_district_id,
            'assigned_sub_district_id' => $user->assigned_sub_district_id,
            'role' => $user->role,
            'status' => $user->is_active ? 'active' : 'disabled',
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }

    private function activeAdminCount(): int
    {
        return User::query()->whereIn('role', ['admin', 'super-admin'])->where('is_active', true)->count();
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);
        $users = User::query()->orderBy('name')->get()
            ->map(fn (User $user) => $this->present($user))->values();

        return response()->json(['users' => $users, 'count' => $users->count()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'max:200'],
            'role' => ['required', Rule::in(['admin', 'agent', 'registrar', 'verifier', 'viewer'])],
            'department' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'profile_photo_data' => ['nullable', 'string', 'max:180000', 'starts_with:data:image/jpeg;base64,'],
            'assigned_district_id' => ['nullable', 'required_if:role,registrar', 'integer', 'exists:districts,id'],
            'assigned_sub_district_id' => ['nullable', 'required_if:role,registrar', 'integer', Rule::exists('sub_districts', 'id')->where(fn ($query) => $query->where('district_id', $request->input('assigned_district_id')))],
            'is_active' => ['required', 'boolean'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'department' => isset($data['department']) ? trim($data['department']) : null,
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'profile_photo_data' => $data['profile_photo_data'] ?? null,
            'assigned_district_id' => $data['role'] === 'registrar' ? $data['assigned_district_id'] : null,
            'assigned_sub_district_id' => $data['role'] === 'registrar' ? $data['assigned_sub_district_id'] : null,
            'is_active' => (bool) $data['is_active'],
        ]);

        return response()->json(['user' => $this->present($user)], 201);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:10', 'max:200'],
            'role' => ['required', Rule::in(['admin', 'agent', 'registrar', 'verifier', 'viewer'])],
            'department' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'profile_photo_data' => ['nullable', 'string', 'max:180000', 'starts_with:data:image/jpeg;base64,'],
            'assigned_district_id' => ['nullable', 'required_if:role,registrar', 'integer', 'exists:districts,id'],
            'assigned_sub_district_id' => ['nullable', 'required_if:role,registrar', 'integer', Rule::exists('sub_districts', 'id')->where(fn ($query) => $query->where('district_id', $request->input('assigned_district_id')))],
            'is_active' => ['required', 'boolean'],
        ]);

        $changesAdminStatus = in_array($user->role, ['admin', 'super-admin'], true)
            && (! in_array($data['role'], ['admin', 'super-admin'], true) || ! (bool) $data['is_active']);
        if ($changesAdminStatus && $user->is_active && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'role' => ['Ugu yaraan hal Admin oo shaqaynaya waa inuu nidaamka ku jiraa.'],
            ]);
        }
        if ((int) $request->user()->id === (int) $user->id && ! (bool) $data['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => ['Ma joojin kartid akoonka aad hadda ku jirto.'],
            ]);
        }

        $user->name = trim($data['name']);
        $user->username = strtolower(trim($data['username']));
        $user->email = strtolower(trim($data['email']));
        $user->department = isset($data['department']) ? trim($data['department']) : null;
        $user->phone = isset($data['phone']) ? trim($data['phone']) : null;
        if (array_key_exists('profile_photo_data', $data)) {
            $user->profile_photo_data = $data['profile_photo_data'];
        }
        $user->assigned_district_id = $data['role'] === 'registrar' ? $data['assigned_district_id'] : null;
        $user->assigned_sub_district_id = $data['role'] === 'registrar' ? $data['assigned_sub_district_id'] : null;
        $user->role = $data['role'];
        $user->is_active = (bool) $data['is_active'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $user->tokens()->delete();
        }
        if (! $user->is_active) {
            $user->tokens()->delete();
        }
        $user->save();

        return response()->json(['user' => $this->present($user)]);
    }

    /** DELETE is intentionally a disable operation, not a destructive row deletion. */
    public function destroy(Request $request, User $user)
    {
        $this->ensureAdmin($request);
        if ((int) $request->user()->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'user' => ['Ma joojin kartid akoonka aad hadda ku jirto.'],
            ]);
        }
        if ($user->is_active && in_array($user->role, ['admin', 'super-admin'], true) && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'user' => ['Ugu yaraan hal Admin oo shaqaynaya waa inuu nidaamka ku jiraa.'],
            ]);
        }

        $user->forceFill(['is_active' => false])->save();
        $user->tokens()->delete();

        return response()->json(['disabled' => true, 'user' => $this->present($user)]);
    }
}
