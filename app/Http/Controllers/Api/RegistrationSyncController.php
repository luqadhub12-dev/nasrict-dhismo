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
        return in_array($this->role($request), ['admin', 'super-admin', 'agent'], true);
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

        $record = DB::transaction(function () use ($clientRef, $houseId, $payload, $user, $isAdmin) {
            $existing = DB::table('nasrict_registrations')
                ->where('client_ref', $clientRef)
                ->lockForUpdate()
                ->first();

            if ($existing && (int) $existing->user_id !== (int) $user->id && ! $isAdmin) {
                abort(403, 'Diiwaankan waxaa iska leh isticmaale kale.');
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
