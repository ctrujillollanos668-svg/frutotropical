<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Plan;
use App\Models\ReferralCommission;
use App\Models\User;
use App\Models\UserPlan;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    public const MIN_DEPOSIT = 15000;
    public const MIN_WITHDRAWAL = 25000;
    public const MIN_ACTIVATION_DEPOSIT = 15000;
    public const WITHDRAWAL_FEE_RATE = 0.08;
    public const LEVEL_1_RATE = 10.0;
    public const LEVEL_2_RATE = 2.0;

    /**
     * Verifica si estamos dentro del horario oficial de retiros (Hora Colombia America/Bogota):
     * 8:00 AM a 12:00 PM y 2:00 PM a 6:00 PM.
     */
    public function isWithdrawalWindowOpen(?Carbon $now = null): bool
    {
        $bogota = ($now ?? now())->copy()->setTimezone('America/Bogota');
        $minutes = ($bogota->hour * 60) + $bogota->minute;

        $morningOpen = 8 * 60;      // 08:00
        $morningClose = 12 * 60;    // 12:00
        $afternoonOpen = 14 * 60;   // 14:00
        $afternoonClose = 18 * 60;  // 18:00

        return ($minutes >= $morningOpen && $minutes < $morningClose)
            || ($minutes >= $afternoonOpen && $minutes < $afternoonClose);
    }

    /**
     * Compra un plan VIP, descuenta stock, crea UserPlan y paga comisiones L1 (10%) y L2 (2%).
     */
    public function purchasePlan(User $user, Plan $plan, string $source = 'deposit'): UserPlan
    {
        return DB::transaction(function () use ($user, $plan, $source) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedPlan = Plan::whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if (! $lockedPlan->status) {
                throw new RuntimeException('Este plan VIP no se encuentra disponible actualmente.');
            }

            if ($lockedPlan->stock !== null && $lockedPlan->stock <= 0) {
                throw new RuntimeException('Este plan VIP ha agotado su cupo disponible.');
            }

            if ($lockedUser->totalRealDeposits() <= 0) {
                throw new RuntimeException('Para comprar un plan VIP primero debes realizar al menos una recarga aprobada.');
            }

            $price = (float) $lockedPlan->price;

            if ($source === 'earnings') {
                if ($lockedUser->withdrawableBalance() < $price) {
                    throw new RuntimeException('No tienes suficientes ganancias retirables para reinvertir en este plan.');
                }
            } else {
                if ((float) $lockedUser->balance < $price) {
                    throw new RuntimeException('Saldo insuficiente. Realiza una recarga para adquirir este plan VIP.');
                }
            }

            if ($lockedPlan->stock !== null) {
                $lockedPlan->decrement('stock', 1);
            }

            $lockedUser->balance = round((float) $lockedUser->balance - $price, 2);
            $lockedUser->save();

            $dailyEarning = $lockedPlan->dailyEarningAmount();

            $userPlan = UserPlan::create([
                'user_id' => $lockedUser->id,
                'plan_id' => $lockedPlan->id,
                'invested_amount' => $price,
                'daily_earning' => $dailyEarning,
                'earned_so_far' => 0,
                'max_earning' => (float) $lockedPlan->max_return,
                'last_claimed_at' => now(),
                'status' => 'active',
            ]);

            $sourceLabel = $source === 'earnings' ? 'Reinversión de ganancias' : 'Saldo general/recargas';
            $lockedUser->recordTransaction(
                'plan_purchase',
                -$price,
                "Compra de plan {$lockedPlan->name} ({$sourceLabel})"
            );

            // Pago automático de comisiones de referidos: Nivel 1 (10%) y Nivel 2 (2%)
            $this->payReferralCommissions($lockedUser, $lockedPlan, $price);

            return $userPlan;
        });
    }

    protected function payReferralCommissions(User $buyer, Plan $plan, float $price): void
    {
        if (! $buyer->referred_by) {
            return;
        }

        $level1Sponsor = User::whereKey($buyer->referred_by)->lockForUpdate()->first();
        if ($level1Sponsor && $level1Sponsor->isActive()) {
            $l1Amount = round($price * (self::LEVEL_1_RATE / 100), 2);
            if ($l1Amount > 0) {
                $level1Sponsor->balance = round((float) $level1Sponsor->balance + $l1Amount, 2);
                $level1Sponsor->save();

                $desc = "Comisión (10%) por compra de {$plan->name} de {$buyer->name}";
                ReferralCommission::create([
                    'sponsor_id' => $level1Sponsor->id,
                    'downline_id' => $buyer->id,
                    'level' => 1,
                    'amount' => $l1Amount,
                    'percentage' => self::LEVEL_1_RATE,
                    'description' => $desc,
                ]);

                $level1Sponsor->recordTransaction('referral_commission', $l1Amount, $desc);
            }
        }
    }

    /**
     * Reclamo diario de un plan activo (cada 24 horas exactas).
     */
    public function claimDaily(User $user, UserPlan $userPlan): array
    {
        return DB::transaction(function () use ($user, $userPlan) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedPlan = UserPlan::with('plan')->whereKey($userPlan->id)->lockForUpdate()->firstOrFail();

            if ($lockedPlan->user_id !== $lockedUser->id) {
                throw new RuntimeException('No tienes permiso para reclamar este plan.');
            }

            if ($lockedPlan->status !== 'active') {
                throw new RuntimeException('Este plan ya ha finalizado.');
            }

            if (! $lockedPlan->canClaim()) {
                $seconds = $lockedPlan->secondsUntilNextClaim();
                $hours = intdiv($seconds, 3600);
                $mins = intdiv($seconds % 3600, 60);
                throw new RuntimeException("Aún no puedes reclamar. Faltan {$hours}h {$mins}m para cumplir las 24 horas.");
            }

            $remaining = round((float) $lockedPlan->max_earning - (float) $lockedPlan->earned_so_far, 2);
            if ($remaining <= 0) {
                $lockedPlan->status = 'completed';
                $lockedPlan->save();
                throw new RuntimeException('Este plan ya alcanzó su retorno máximo.');
            }

            $payout = round(min((float) $lockedPlan->daily_earning, $remaining), 2);

            $lockedPlan->earned_so_far = round((float) $lockedPlan->earned_so_far + $payout, 2);
            $lockedPlan->last_claimed_at = now();
            if ((float) $lockedPlan->earned_so_far >= (float) $lockedPlan->max_earning) {
                $lockedPlan->status = 'completed';
            }
            $lockedPlan->save();

            $lockedUser->balance = round((float) $lockedUser->balance + $payout, 2);
            $lockedUser->save();

            $planName = $lockedPlan->plan?->name ?? "Plan #{$lockedPlan->id}";
            $lockedUser->recordTransaction(
                'daily_claim',
                $payout,
                "Reclamo diario de {$planName}"
            );

            return [
                'payout' => $payout,
                'user_plan' => $lockedPlan->fresh('plan'),
                'new_balance' => (float) $lockedUser->balance,
                'withdrawable_balance' => $lockedUser->withdrawableBalance(),
                'completed' => $lockedPlan->status === 'completed',
            ];
        });
    }

    /**
     * Aprueba una recarga pendiente, suma saldo y otorga +3 giros al cliente y +2 al patrocinador.
     */
    public function approveDeposit(Deposit $deposit, ?string $adminNotes = null): Deposit
    {
        return DB::transaction(function () use ($deposit, $adminNotes) {
            $lockedDeposit = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();

            if ($lockedDeposit->status !== 'pending') {
                throw new RuntimeException('Esta recarga ya fue procesada anteriormente.');
            }

            $user = User::whereKey($lockedDeposit->user_id)->lockForUpdate()->firstOrFail();

            $lockedDeposit->status = 'approved';
            if ($adminNotes !== null) {
                $lockedDeposit->admin_notes = $adminNotes;
            }
            $lockedDeposit->save();

            $amount = (float) $lockedDeposit->amount;
            $user->balance = round((float) $user->balance + $amount, 2);
            $user->roulette_spins = (int) $user->roulette_spins + 3;
            $user->save();

            $user->recordTransaction(
                'deposit',
                $amount,
                "Recarga aprobada #{$lockedDeposit->id} vía {$lockedDeposit->payment_method}"
            );

            if ($user->referred_by) {
                $sponsor = User::whereKey($user->referred_by)->lockForUpdate()->first();
                if ($sponsor) {
                    $sponsor->increment('roulette_spins', 2);
                }
            }

            return $lockedDeposit->fresh('user');
        });
    }

    /**
     * Rechaza una recarga pendiente.
     */
    public function rejectDeposit(Deposit $deposit, ?string $adminNotes = null): Deposit
    {
        return DB::transaction(function () use ($deposit, $adminNotes) {
            $lockedDeposit = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();

            if ($lockedDeposit->status !== 'pending') {
                throw new RuntimeException('Esta recarga ya fue procesada anteriormente.');
            }

            $lockedDeposit->status = 'rejected';
            $lockedDeposit->admin_notes = $adminNotes ?: 'Comprobante no válido o rechazado por administración.';
            $lockedDeposit->save();

            return $lockedDeposit->fresh('user');
        });
    }

    /**
     * Solicita un retiro validando horario Colombia, activación >= $15.000, saldo retirable y comisión 8%.
     */
    public function requestWithdrawal(
        User $user,
        float $amount,
        string $paymentMethod,
        string $accountHolderName,
        string $walletOrAccount
    ): Withdrawal {
        if (! $this->isWithdrawalWindowOpen()) {
            throw new RuntimeException('Los retiros están habilitados de 8:00 AM a 12:00 PM y de 2:00 PM a 6:00 PM.');
        }

        if ($amount < self::MIN_WITHDRAWAL) {
            throw new RuntimeException('El monto mínimo para retirar es de $25.000 COP.');
        }

        return DB::transaction(function () use ($user, $amount, $paymentMethod, $accountHolderName, $walletOrAccount) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->totalRealDeposits() < self::MIN_ACTIVATION_DEPOSIT) {
                throw new RuntimeException('Para activar retiros debes tener al menos $15.000 COP en recargas reales aprobadas.');
            }

            $withdrawable = $lockedUser->withdrawableBalance();
            if ($amount > $withdrawable) {
                throw new RuntimeException('El monto excede tu saldo retirable disponible ($'.number_format($withdrawable, 0, ',', '.').' COP).');
            }

            $fee = round($amount * self::WITHDRAWAL_FEE_RATE, 2);
            $netAmount = round($amount - $fee, 2);

            $lockedUser->balance = round((float) $lockedUser->balance - $amount, 2);
            $lockedUser->save();

            $withdrawal = Withdrawal::create([
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'fee' => $fee,
                'net_amount' => $netAmount,
                'payment_method' => $paymentMethod,
                'account_holder_name' => $accountHolderName,
                'wallet_or_account' => $walletOrAccount,
                'status' => 'pending',
            ]);

            $lockedUser->recordTransaction(
                'withdrawal',
                -$amount,
                "Solicitud de retiro #{$withdrawal->id} vía {$paymentMethod} (Neto: $".number_format($netAmount, 0, ',', '.').' COP)'
            );

            return $withdrawal;
        });
    }

    /**
     * Aprueba (marca como pagado) un retiro pendiente.
     */
    public function approveWithdrawal(Withdrawal $withdrawal, ?string $adminNotes = null): Withdrawal
    {
        return DB::transaction(function () use ($withdrawal, $adminNotes) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Este retiro ya fue procesado anteriormente.');
            }

            $locked->status = 'approved';
            $locked->admin_notes = $adminNotes ?: 'Pago enviado exitosamente.';
            $locked->save();

            return $locked->fresh('user');
        });
    }

    /**
     * Rechaza un retiro pendiente y reembolsa automáticamente el monto al balance del usuario.
     */
    public function rejectWithdrawal(Withdrawal $withdrawal, ?string $adminNotes = null): Withdrawal
    {
        return DB::transaction(function () use ($withdrawal, $adminNotes) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException('Este retiro ya fue procesado anteriormente.');
            }

            $user = User::whereKey($locked->user_id)->lockForUpdate()->firstOrFail();

            $locked->status = 'rejected';
            $locked->admin_notes = $adminNotes ?: 'Retiro rechazado. Monto reembolsado a tu billetera.';
            $locked->save();

            $refundAmount = (float) $locked->amount;
            $user->balance = round((float) $user->balance + $refundAmount, 2);
            $user->save();

            $user->recordTransaction(
                'withdrawal_refund',
                $refundAmount,
                "Reembolso por retiro rechazado #{$locked->id}: {$locked->admin_notes}"
            );

            return $locked->fresh('user');
        });
    }
}
