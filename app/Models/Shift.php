<?php

namespace App\Models;

use App\Enums\ShiftType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Shift extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'date',
        'shift_type',
        'hours',
        'is_swap',
        'swap_partner_name',
        'swap_original_date',
        'swap_return_date',
        'swap_direction',
        'swap_settled',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'shift_type' => ShiftType::class,
            'hours' => 'float',
            'is_swap' => 'boolean',
            'swap_original_date' => 'date',
            'swap_return_date' => 'date',
            'swap_settled' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('shifts')
            ->logOnly(['date', 'shift_type', 'hours', 'is_swap', 'swap_partner_name', 'swap_return_date', 'swap_settled'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
