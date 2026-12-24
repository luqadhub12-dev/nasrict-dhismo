<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PasswordRecoveryController extends Controller
{
    private const TOKEN_MINUTES = 60;

    /**
     * Return the same response for known and unknown email addresses.
     * The endpoint is rate-limited in routes/dhismo.php.
     */
    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        $email = strtolower(trim($data['email']));
        $genericResponse = [
            'message' => 'Haddii email-kan ku xiran yahay akoon firfircoon, link dib-u-dejin ah ayaa laguugu soo diray. Hubi inbox-ka iyo spam-ka.',
        ];

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || (isset($user->is_active) && ! $user->is_active)) {
            return response()->json($genericResponse);
        }

        $plainToken = Str::random(64);
        $baseUrl = rtrim((string) config('nasrict.password_reset_url', config('app.url')), '/');
        $resetUrl = $baseUrl.'/password/reset/'.rawurlencode($plainToken).'?email='.rawurlencode($user->email);

        try {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('password_reset_tokens')->insert([
                'email' => $user->email,
                'token' => hash('sha256', $plainToken),
                'created_at' => now(),
            ]);

            $html = view('emails.password-reset', [
                'name' => $user->name,
                'resetUrl' => $resetUrl,
                'expiresMinutes' => self::TOKEN_MINUTES,
            ])->render();

            Mail::html($html, function ($message) use ($user): void {
                $message->to($user->email, $user->name)
                    ->subject('NASRICT-DHISMO: Dib u deji password-kaaga');
            });
        } catch (Throwable $exception) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            Log::error('NASRICT password reset email could not be sent.', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);

            // Keep the same response even if mail delivery fails, avoiding an account-existence side channel.
            return response()->json($genericResponse);
        }

        return response()->json($genericResponse);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
        ]);

        $email = strtolower(trim($data['email']));

        DB::transaction(function () use ($email, $data): void {
            $record = DB::table('password_reset_tokens')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->first();

            $validRecord = $record
                && $record->created_at
                && ! Carbon::parse($record->created_at)->addMinutes(self::TOKEN_MINUTES)->isPast()
                && hash_equals((string) $record->token, hash('sha256', $data['token']));

            if (! $validRecord) {
                throw ValidationException::withMessages([
                    'token' => ['Link-ga dib-u-dejintu waa khaldan yahay ama waqtigiisu wuu dhammaaday. Codso link cusub.'],
                ]);
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if (! $user || (isset($user->is_active) && ! $user->is_active)) {
                throw ValidationException::withMessages([
                    'email' => ['Akoon firfircoon laguma xaqiijin email-kan. La xiriir maamulka.'],
                ]);
            }

            $user->password = Hash::make($data['password']);
            $user->save();

            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();

            // Revoke prior Sanctum sessions, making the password reset effective everywhere.
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Password-kaaga si guul leh ayaa loo beddelay. Hadda ku gal password-ka cusub.',
        ]);
    }
}
