<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class AccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'ip_address',
        'user_agent',
        'event',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Request $request, string $event, ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId,
            'ip_address' => $request->ip() ? mb_substr((string) $request->ip(), 0, 45) : null,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'event' => mb_substr($event, 0, 64),
            'occurred_at' => now(),
        ]);
    }
}
