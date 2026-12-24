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

        // Accept either an email address or a username. The legacy `email`
        // request field remains supported for existing clients.
        $identifier = strtolower(trim((string) ($data['identifier'] ?? $data['email'] ?? '')));
        // Neon production users table uses email as the login identifier.
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$identifier])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Username/email-ka ama password-ku waa khaldan yahay.'],
            ]);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json(['message' => 'Akoonkan waa la hakiyey. La xiriir maamulka.'], 403);
        }

        $token = $user->createToken('nasrict-location-admin')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? null,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? null,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Waad ka baxday.']);
    }
}
