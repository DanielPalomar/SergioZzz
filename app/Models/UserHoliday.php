<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserHoliday extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'name',
        'is_holiday',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_holiday' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
