<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationSyncController extends Controller
{
    private function role(Request $request): string
    {
        return strtolower((string) ($request->user()?->role ?? ''));
    }

    private function isAdmin(Request $request): bool
    {
        return in_array($this->role($request), ['admin', 'super-admin'], true);
    }

    private function canReadAll(Request $request): bool
    {
        return in_array($this->role($request), ['admin', 'super-admin', 'verifier', 'viewer'], true);
    }

    private function canWrite(Request $request): bool
    {
        return in_array($this->role($request), ['admin', 'super-admin', 'agent', 'registrar'], true);
    }


    private function assertRegistrarLocation(Request $request, string $houseId, array $payload): void
    {
        $user = $request->user();
        $districtId = (int) ($user->assigned_district_id ?? 0);
        $wardId = (int) ($user->assigned_sub_district_id ?? 0);

        abort_unless($districtId > 0 && $wardId > 0, 403, 'Akoonka registrar-ka looma qoondeyn degmo iyo waax.');

        $district = DB::table('districts')->where('id', $districtId)->first();
        $ward = DB::table('sub_districts')
            ->where('id', $wardId)
            ->where('district_id', $districtId)
            ->first();

        abort_unless($district && $ward, 403, 'Degmada ama waaxda account-ka loo qoondeeyey sax ma aha.');

        $districtName = trim((string) ($payload['degmo'] ?? ''));
        $wardName = trim((string) ($payload['waax'] ?? ''));
        $branchName = trim((string) ($payload['laan'] ?? ''));

        abort_unless(
            mb_strtolower($districtName) === mb_strtolower((string) $district->name)
            && mb_strtolower($wardName) === mb_strtolower((string) $ward->name),
            403,
            'Diiwaankan kama tirsana degmada iyo waaxda account-ka loo qoondeeyey.'
        );

        $branch = DB::table('laans')
            ->where('sub_district_id', $wardId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($branchName)])
            ->first();

        abort_unless($branch, 403, 'Laanta la doortay kama tirsana waaxda account-ka loo qoondeeyey.');

        $expectedCode = (string) $district->code . (string) $ward->code . (string) $branch->code;

        abort_unless(
            (string) ($payload['laanCode'] ?? '') === $expectedCode
            && (string) ($payload['id'] ?? '') === $houseId
            && preg_match('/^' . preg_quote($expectedCode, '/') . '-\d{2}-\d{1,3}$/', $houseId) === 1,
            403,
            'House ID-ga iyo codes-ka goobta isma waafaqaan.'
        );
    }

    private function decodedPayload(mixed $payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    /** Return the records visible to this user and tombstones for cross-device deletes. */
    public function index(Request $request)
    {
        abort_unless($request->user(), 401);
        abort_if($this->role($request) === 'registrar', 403, 'Registrar-ku ma heli karo liiska diiwaannada.');

        $base = DB::table('nasrict_registrations');
        if (! $this->canReadAll($request)) {
            $base->where('user_id', $request->user()->id);
        }

        $records = (clone $base)
            ->whereNull('deleted_at')
            ->orderBy('updated_at')
            ->get()
            ->map(function ($row) {
                return [
                    'id' => (int) $row->id,
                    'client_ref' => $row->client_ref,
                    'house_id' => $row->house_id,
                    'payload' => $this->decodedPayload($row->payload),
                    'updated_at' => $row->updated_at,
                    'created_at' => $row->created_at,
                ];
            })->values();

        $deletedRefs = (clone $base)
            ->whereNotNull('deleted_at')
            ->pluck('client_ref')
            ->values();

        return response()->json([
            'records' => $records,
            'deleted_refs' => $deletedRefs,
            'counts' => [
                'records' => $records->count(),
                'deleted' => $deletedRefs->count(),
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /** Idempotent upsert. Retrying the same client_ref never creates a duplicate. */
    public function upsert(Request $request)
    {
        abort_unless($request->user(), 401);
        abort_unless($this->canWrite($request), 403, 'Akoonkaagu ma laha rukhsad diiwaangelin.');

        $data = $request->validate([
            'client_ref' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'house_id' => ['required', 'string', 'max:80'],
            'payload' => ['required', 'array'],
        ]);

        $payloadBytes = strlen(json_encode($data['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        if ($payloadBytes > 3_500_000) {
            throw ValidationException::withMessages([
                'payload' => ['Diiwaanka iyo sawirradiisu way ka weyn yihiin xadka sync-ga (3.5 MB). Yaree sawirrada oo mar kale isku day.'],
            ]);
        }

        $clientRef = $data['client_ref'];
        $houseId = trim($data['house_id']);
        $payload = $data['payload'];
        $user = $request->user();
        $isAdmin = $this->isAdmin($request);
        $isRegistrar = $this->role($request) === 'registrar';

        if ($isRegistrar) {
            $this->assertRegistrarLocation($request, $houseId, $payload);
        }

        $record = DB::transaction(function () use ($clientRef, $houseId, $payload, $user, $isAdmin, $isRegistrar) {
            $existing = DB::table('nasrict_registrations')
                ->where('client_ref', $clientRef)
                ->lockForUpdate()
                ->first();

            if ($existing && (int) $existing->user_id !== (int) $user->id && ! $isAdmin) {
                abort(403, 'Diiwaankan waxaa iska leh isticmaale kale.');
            }

            if ($isRegistrar && $existing) {
                $existingPayload = $this->decodedPayload($existing->payload);
                $incomingPayload = $payload;

                // Xogta sync-ga way is beddeli kartaa, balse xogta diiwaanka lama beddeli karo.
                foreach (['syncStatus', 'syncError', 'syncServerId', 'syncedAt'] as $syncField) {
                    unset($existingPayload[$syncField], $incomingPayload[$syncField]);
                }

                if (
                    $existing->deleted_at !== null
                    || $existing->house_id !== $houseId
                    || $existingPayload === []
                    || $existingPayload != $incomingPayload
                ) {
                    abort(403, 'Registrar-ku ma beddeli karo diiwaan hore. Diiwaangelin cusub oo keliya ayaa loo oggol yahay.');
                }

                // Retry isku mid ah waa la oggol yahay, balse diiwaanka lama cusboonaysiinayo.
                return $existing;
            }

            $duplicate = DB::table('nasrict_registrations')
                ->where('house_id', $houseId)
                ->whereNull('deleted_at')
                ->where('client_ref', '<>', $clientRef)
                ->first();

            if ($duplicate) {
                abort(409, 'House ID-kan hore ayuu Neon ugu jiraa. Hubi diiwaanka jira si aan nuqul loo samayn.');
            }

            $now = now();
            $values = [
                'house_id' => $houseId,
                'record_type' => (string) ($payload['recordType'] ?? ''),
                'region' => (string) ($payload['gobol'] ?? ''),
                'district' => (string) ($payload['degmo'] ?? ''),
                'ward' => (string) ($payload['waax'] ?? ''),
                'branch' => (string) ($payload['laan'] ?? ''),
                'status' => (string) ($payload['status'] ?? 'submitted'),
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'deleted_at' => null,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('nasrict_registrations')->where('id', $existing->id)->update($values);
                $id = (int) $existing->id;
            } else {
                $values['client_ref'] = $clientRef;
                $values['user_id'] = $user->id;
                $values['created_at'] = $now;
                $id = (int) DB::table('nasrict_registrations')->insertGetId($values);
            }

            return DB::table('nasrict_registrations')->where('id', $id)->first();
        }, 3);

        return response()->json([
            'saved' => true,
            'id' => (int) $record->id,
            'client_ref' => $record->client_ref,
            'house_id' => $record->house_id,
            'updated_at' => $record->updated_at,
        ], 200);
    }

    /** Soft-delete remotely. Local devices receive deleted_refs during their next pull. */
    public function destroy(Request $request, string $clientRef)
    {
        abort_unless($request->user(), 401);
        abort_if($this->role($request) === 'registrar', 403, 'Registrar-ku ma tirtiri karo diiwaannada.');
        abort_unless($this->isAdmin($request) || $this->role($request) === 'agent', 403, 'Akoonkaagu ma laha rukhsad tirtirid.');
        $query = DB::table('nasrict_registrations')->where('client_ref', $clientRef);
        if (! $this->isAdmin($request)) {
            $query->where('user_id', $request->user()->id);
        }
        $row = $query->first();
        if (! $row) {
            return response()->json(['deleted' => true, 'already_absent' => true]);
        }

        DB::table('nasrict_registrations')->where('id', $row->id)->update([
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['deleted' => true, 'client_ref' => $clientRef]);
    }
}
