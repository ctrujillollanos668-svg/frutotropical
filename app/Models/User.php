<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'balance',
        'referral_code',
        'referred_by',
        'status',
        'roulette_spins',
        'last_spin_at',
        'claimed_red_packet',
        'api_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'decimal:2',
            'roulette_spins' => 'integer',
            'last_spin_at' => 'datetime',
            'claimed_red_packet' => 'boolean',
        ];
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'VIP'.strtoupper(Str::random(6));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function generateApiToken(): string
    {
        $token = Str::random(64);
        $this->forceFill(['api_token' => hash('sha256', $token)])->save();

        return $token;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    // ─── Relaciones ───────────────────────────────────────────

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by');
    }

    public function userPlans(): HasMany
    {
        return $this->hasMany(UserPlan::class);
    }

    public function activePlans(): HasMany
    {
        return $this->hasMany(UserPlan::class)->where('status', 'active');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function commissionsEarned(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'sponsor_id');
    }

    public function commissionsGenerated(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'downline_id');
    }

    public function promoRedemptions(): HasMany
    {
        return $this->hasMany(PromoCodeRedemption::class);
    }

    // ─── Lógica Financiera y Billetera Blindada ───────────────

    /**
     * Recargas reales aprobadas (para validación de activación de retiros >= $15.000 COP).
     */
    public function totalRealDeposits(): float
    {
        return round((float) $this->deposits()->where('status', 'approved')->sum('amount'), 2);
    }

    /**
     * Suma de depósitos aprobados + créditos manuales del admin (admin_credit).
     */
    public function totalDeposited(): float
    {
        $approvedDeposits = (float) $this->deposits()->where('status', 'approved')->sum('amount');
        $adminCredits = (float) $this->transactions()->where('type', 'admin_credit')->sum('amount');

        return round($approvedDeposits + $adminCredits, 2);
    }

    /**
     * Suma de bonos no retirables: ruleta, códigos promocionales y sobre rojo de bienvenida.
     */
    public function totalBonusReceived(): float
    {
        return round((float) $this->transactions()
            ->whereIn('type', ['roulette_reward', 'promo_code', 'welcome_bonus'])
            ->sum('amount'), 2);
    }

    /**
     * Total invertido en compra de planes VIP.
     */
    public function totalSpentOnPlans(): float
    {
        return round((float) $this->userPlans()->sum('invested_amount'), 2);
    }

    /**
     * Saldo de recargas y bonos aún no invertidos en planes (NO retirable).
     */
    public function uninvestedDeposit(): float
    {
        $nonWithdrawableInflow = $this->totalDeposited() + $this->totalBonusReceived();
        $locked = $nonWithdrawableInflow - $this->totalSpentOnPlans();

        return round(max(0, $locked), 2);
    }

    /**
     * Saldo disponible en billetera de recargas/bonos (solo sirve para comprar planes).
     */
    public function rechargeBalance(): float
    {
        return round(min((float) $this->balance, $this->uninvestedDeposit()), 2);
    }

    /**
     * Ganancias netas reales generadas exclusivamente por productos comprados (daily_claim)
     * y comisiones de referidos (referral_commission), descontando retiros activos/pagados
     * y reinversiones hechas desde ganancias.
     */
    public function totalRealEarningsNet(): float
    {
        $earned = (float) $this->transactions()
            ->whereIn('type', ['daily_claim', 'referral_commission'])
            ->sum('amount');

        $withdrawn = (float) $this->withdrawals()
            ->whereIn('status', ['pending', 'approved'])
            ->sum('amount');

        $reinvestedFromEarnings = abs((float) $this->transactions()
            ->where('type', 'plan_purchase')
            ->where('description', 'like', '%Reinversión de ganancias%')
            ->sum('amount'));

        return round(max(0, $earned - $withdrawn - $reinvestedFromEarnings), 2);
    }

    /**
     * Saldo retirable con DOBLE CANDADO:
     * 1) Nunca incluye recargas ni bonos aún no invertidos (balance - uninvestedDeposit).
     * 2) Nunca supera las ganancias netas reales generadas por reclamos diarios y comisiones.
     */
    public function withdrawableBalance(): float
    {
        $byUninvested = max(0, (float) $this->balance - $this->uninvestedDeposit());
        $byRealEarnings = $this->totalRealEarningsNet();

        return round(max(0, min((float) $this->balance, $byUninvested, $byRealEarnings)), 2);
    }

    /**
     * Alias de withdrawableBalance() para vistas y API.
     */
    public function earningsBalance(): float
    {
        return $this->withdrawableBalance();
    }

    /**
     * Registra un movimiento en el libro contable (transactions).
     */
    public function recordTransaction(string $type, float $amount, string $description): Transaction
    {
        return $this->transactions()->create([
            'type' => $type,
            'amount' => $amount,
            'balance_after' => (float) $this->balance,
            'description' => $description,
        ]);
    }
}
