<?php

namespace App\Models;

use App\Enums\ShiftType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
        'swap_parent_id',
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

    public function swapParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'swap_parent_id');
    }

    public function swapChildren(): HasMany
    {
        return $this->hasMany(self::class, 'swap_parent_id');
    }

    public function getSwapOriginalShiftAttribute(): ?self
    {
        return $this->relatedSwapShiftOn($this->swap_original_date);
    }

    public function getSwapReturnShiftAttribute(): ?self
    {
        return $this->relatedSwapShiftOn($this->swap_return_date);
    }

    private function relatedSwapShiftOn(?Carbon $date): ?self
    {
        if ($date === null) {
            return null;
        }

        return $this->swapChildren->first(
            fn (self $shift): bool => $shift->date->toDateString() === $date->toDateString()
        );
    }
}
