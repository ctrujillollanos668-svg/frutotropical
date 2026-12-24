<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'image',
        'price',
        'daily_percentage',
        'duration_days',
        'max_return',
        'badge',
        'stock',
        'status',
        'show_on_home',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'daily_percentage' => 'decimal:2',
            'duration_days' => 'integer',
            'max_return' => 'decimal:2',
            'stock' => 'integer',
            'status' => 'boolean',
            'show_on_home' => 'boolean',
        ];
    }

    public function userPlans(): HasMany
    {
        return $this->hasMany(UserPlan::class);
    }

    public function dailyEarningAmount(): float
    {
        return round(((float) $this->price * (float) $this->daily_percentage) / 100, 2);
    }

    public function hasAvailableStock(): bool
    {
        return $this->stock === null || $this->stock > 0;
    }

    public function imageUrl(): string
    {
        if ($this->image) {
            return asset(ltrim($this->image, '/'));
        }

        return asset('images/frutotropicales.jpg');
    }
}
