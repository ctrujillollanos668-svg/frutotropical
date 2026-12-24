<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = User::where('role', 'cliente')
            ->with('sponsor:id,name,referral_code')
            ->withCount(['userPlans as active_plans_count' => fn ($q) => $q->where('status', 'active')])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('referral_code', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users', compact('users', 'search'));
    }

    public function show(User $user): JsonResponse
    {
        $user->load([
            'sponsor:id,name,referral_code',
            'userPlans.plan',
            'deposits' => fn ($q) => $q->latest()->take(15),
            'withdrawals' => fn ($q) => $q->latest()->take(15),
            'transactions' => fn ($q) => $q->latest()->take(25),
        ]);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'referral_code' => $user->referral_code,
                'sponsor' => $user->sponsor?->only(['id', 'name', 'referral_code']),
                'status' => $user->status,
                'roulette_spins' => $user->roulette_spins,
                'claimed_red_packet' => $user->claimed_red_packet,
                'created_at' => $user->created_at?->format('d/m/Y H:i'),
            ],
            'balances' => [
                'total' => (float) $user->balance,
                'recharge' => $user->rechargeBalance(),
                'withdrawable' => $user->withdrawableBalance(),
                'total_deposited' => $user->totalDeposited(),
                'total_bonuses' => $user->totalBonusReceived(),
                'total_spent_plans' => $user->totalSpentOnPlans(),
            ],
            'plans' => $user->userPlans->map(fn ($up) => [
                'id' => $up->id,
                'name' => $up->plan?->name ?? 'Plan',
                'invested_amount' => (float) $up->invested_amount,
                'daily_earning' => (float) $up->daily_earning,
                'earned_so_far' => (float) $up->earned_so_far,
                'max_earning' => (float) $up->max_earning,
                'status' => $up->status,
            ]),
            'deposits' => $user->deposits->map(fn ($d) => [
                'id' => $d->id,
                'amount' => (float) $d->amount,
                'payment_method' => $d->payment_method,
                'status' => $d->status,
                'created_at' => $d->created_at?->format('d/m/Y H:i'),
            ]),
            'withdrawals' => $user->withdrawals->map(fn ($w) => [
                'id' => $w->id,
                'amount' => (float) $w->amount,
                'net_amount' => (float) $w->net_amount,
                'wallet_or_account' => $w->wallet_or_account,
                'status' => $w->status,
                'created_at' => $w->created_at?->format('d/m/Y H:i'),
            ]),
            'transactions' => $user->transactions->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->typeLabel(),
                'amount' => (float) $t->amount,
                'balance_after' => (float) $t->balance_after,
                'description' => $t->description,
                'created_at' => $t->created_at?->format('d/m/Y H:i'),
            ]),
        ]);
    }

    public function adjustBalance(Request $request, User $user): RedirectResponse
    {
        $rawAmount = preg_replace('/[^\d]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount]);

        $validated = $request->validate([
            'action' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:100'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($user, $validated, $amount) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($validated['action'] === 'credit') {
                $lockedUser->balance = round((float) $lockedUser->balance + $amount, 2);
                $lockedUser->save();
                $lockedUser->recordTransaction('admin_credit', $amount, 'Ajuste manual (+): '.$validated['reason']);
            } else {
                $deduct = min((float) $lockedUser->balance, $amount);
                $lockedUser->balance = round((float) $lockedUser->balance - $deduct, 2);
                $lockedUser->save();
                $lockedUser->recordTransaction('admin_debit', -$deduct, 'Ajuste manual (-): '.$validated['reason']);
            }
        });

        return back()->with('success', "Saldo de {$user->name} ajustado correctamente.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'No puedes bloquear una cuenta administradora.');
        }

        $newStatus = $user->status === 'active' ? 'blocked' : 'active';
        $user->update(['status' => $newStatus]);

        return back()->with('success', "Cuenta de {$user->name} actualizada a: ".($newStatus === 'active' ? 'Activa' : 'Bloqueada').'.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ], [
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Contraseña de {$user->name} actualizada.");
    }
}
