<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_id',
        'invested_amount',
        'daily_earning',
        'earned_so_far',
        'max_earning',
        'last_claimed_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'invested_amount' => 'decimal:2',
            'daily_earning' => 'decimal:2',
            'earned_so_far' => 'decimal:2',
            'max_earning' => 'decimal:2',
            'last_claimed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function nextClaimAt(): Carbon
    {
        $base = $this->last_claimed_at ?? $this->created_at ?? now();

        return $base->copy()->addHours(24);
    }

    public function canClaim(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ((float) $this->earned_so_far >= (float) $this->max_earning) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->nextClaimAt());
    }

    public function secondsUntilNextClaim(): int
    {
        if ($this->canClaim() || $this->status !== 'active') {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->nextClaimAt(), false));
    }

    public function progressPercentage(): float
    {
        if ((float) $this->max_earning <= 0) {
            return 0;
        }

        return min(100, round(((float) $this->earned_so_far / (float) $this->max_earning) * 100, 1));
    }
}
