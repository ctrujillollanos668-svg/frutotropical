<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'balance_after',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'deposit' => 'Recarga Aprobada',
            'plan_purchase' => 'Compra de Plan VIP',
            'daily_claim' => 'Reclamo Diario',
            'referral_commission' => 'Comisión de Red',
            'withdrawal' => 'Solicitud de Retiro',
            'withdrawal_refund' => 'Reembolso de Retiro',
            'roulette_reward' => 'Premio Ruleta VIP',
            'promo_code' => 'Código Promocional',
            'welcome_bonus' => 'Sobre Rojo Bienvenida',
            'admin_credit' => 'Crédito Administrativo',
            'admin_debit' => 'Débito Administrativo',
            default => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }
}
