<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['changes' => 'array'];

    public static function record(string $action, Model $m, array $changes = []): void
    {
        static::create([
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => $m::class, 'subject_id' => $m->getKey(),
            'changes' => $changes ?: null, 'ip' => request()?->ip(),
        ]);
    }
}
