<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required_without:email', 'nullable', 'string', 'max:190'],
            'email' => ['required_without:identifier', 'nullable', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $identifier = strtolower(trim((string) ($data['identifier'] ?? $data['email'] ?? '')));
        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereRaw('LOWER(username) = ?', [$identifier]);
            })
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Username/email-ka ama password-ku waa khaldan yahay.'],
            ]);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json(['message' => 'Akoonkan waa la hakiyey. La xiriir maamulka.'], 403);
        }

        if (strtolower((string) ($user->role ?? '')) === 'registrar' && ! $this->registrarWithinWorkingHours()) {
            return response()->json(['message' => 'Waqtiga shaqada registrar-ku waa Sabti ilaa Khamiis, 08:00 ilaa 15:00.'], 403);
        }

        $token = $user->createToken('nasrict-location-admin')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? null,
                'assigned_district_id' => $user->assigned_district_id,
                'assigned_sub_district_id' => $user->assigned_sub_district_id,
            ],
        ]);
    }

    private function registrarWithinWorkingHours(): bool
    {
        $now = now('Africa/Mogadishu');
        return $now->dayOfWeek !== 5
            && $now->format('H:i') >= '08:00'
            && $now->format('H:i') < '15:00';
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? null,
            'assigned_district_id' => $user->assigned_district_id,
            'assigned_sub_district_id' => $user->assigned_sub_district_id,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Waad ka baxday.']);
    }
}
