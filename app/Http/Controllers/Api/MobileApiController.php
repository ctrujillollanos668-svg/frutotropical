<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\ReferralCommission;
use App\Models\User;
use App\Models\UserPlan;
use App\Rules\NotDisposableEmail;
use App\Services\TelegramService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class MobileApiController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected TelegramService $telegramService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'Tu cuenta se encuentra bloqueada.'], 403);
        }

        $token = $user->generateApiToken();

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $cleanPhone = preg_replace('/\D+/', '', (string) $request->input('phone', ''));
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => $cleanPhone,
            'referral_code' => strtoupper(trim((string) $request->input('referral_code', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[\pL\s]+$/u'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email', new NotDisposableEmail],
            'phone' => ['required', 'string', 'digits:10', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'referral_code' => ['nullable', 'string', 'alpha_num', 'exists:users,referral_code'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $sponsor = null;
            if (! empty($validated['referral_code'])) {
                $sponsor = User::where('referral_code', $validated['referral_code'])->lockForUpdate()->first();
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'cliente',
                'balance' => 0,
                'referral_code' => User::generateUniqueReferralCode(),
                'referred_by' => $sponsor?->id,
                'status' => 'active',
                'roulette_spins' => 1,
                'claimed_red_packet' => false,
            ]);

            if ($sponsor) {
                $sponsor->increment('roulette_spins', 1);
            }

            return $user;
        });

        $token = $user->generateApiToken();

        return response()->json([
            'message' => 'Registro exitoso.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->forceFill(['api_token' => null])->save();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function plans(): JsonResponse
    {
        $plans = Plan::where('status', true)->orderBy('price')->get()->map(fn (Plan $plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'description' => $plan->description,
            'image_url' => $plan->imageUrl(),
            'price' => (float) $plan->price,
            'daily_percentage' => (float) $plan->daily_percentage,
            'daily_earning' => $plan->dailyEarningAmount(),
            'duration_days' => $plan->duration_days,
            'max_return' => (float) $plan->max_return,
            'badge' => $plan->badge,
            'stock' => $plan->stock,
            'show_on_home' => $plan->show_on_home,
        ]);

        return response()->json(['plans' => $plans]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $transactions = $user->transactions()->latest()->take(20)->get()->map(fn ($t) => [
            'id' => $t->id,
            'type' => $t->type,
            'type_label' => $t->typeLabel(),
            'amount' => (float) $t->amount,
            'balance_after' => (float) $t->balance_after,
            'description' => $t->description,
            'created_at' => $t->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'user' => $this->formatUser($user),
            'transactions' => $transactions,
        ]);
    }

    public function myPlans(Request $request): JsonResponse
    {
        $userPlans = $request->user()->userPlans()->with('plan')->latest()->get()->map(fn (UserPlan $up) => [
            'id' => $up->id,
            'plan_name' => $up->plan?->name,
            'invested_amount' => (float) $up->invested_amount,
            'daily_earning' => (float) $up->daily_earning,
            'earned_so_far' => (float) $up->earned_so_far,
            'max_earning' => (float) $up->max_earning,
            'progress' => $up->progressPercentage(),
            'status' => $up->status,
            'can_claim' => $up->canClaim(),
            'seconds_until_next_claim' => $up->secondsUntilNextClaim(),
            'last_claimed_at' => $up->last_claimed_at?->toIso8601String(),
        ]);

        return response()->json(['user_plans' => $userPlans]);
    }

    public function buyPlan(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'source' => ['nullable', 'in:deposit,earnings'],
        ]);

        try {
            $userPlan = $this->walletService->purchasePlan($request->user(), $plan, $validated['source'] ?? 'deposit');
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Plan {$plan->name} adquirido correctamente.",
            'user_plan' => $userPlan->load('plan'),
            'user' => $this->formatUser($request->user()->fresh()),
        ], 201);
    }

    public function claimPlan(Request $request, UserPlan $userPlan): JsonResponse
    {
        try {
            $result = $this->walletService->claimDaily($request->user(), $userPlan);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Reclamo diario acreditado exitosamente.',
            'payout' => $result['payout'],
            'completed' => $result['completed'],
            'new_balance' => $result['new_balance'],
            'withdrawable_balance' => $result['withdrawable_balance'],
        ]);
    }

    public function depositInfo(Request $request): JsonResponse
    {
        $methods = PaymentMethod::where('status', true)->get()->map(fn (PaymentMethod $m) => [
            'id' => $m->id,
            'name' => $m->name,
            'type' => $m->type,
            'account_number' => $m->account_number,
            'account_holder' => $m->account_holder,
            'account_type' => $m->account_type,
            'qr_url' => $m->qr_image ? url("/payment-methods/{$m->id}/qr") : null,
        ]);

        $deposits = $request->user()->deposits()->latest()->take(20)->get();

        return response()->json([
            'min_deposit' => WalletService::MIN_DEPOSIT,
            'payment_methods' => $methods,
            'deposits' => $deposits,
        ]);
    }

    public function submitDeposit(Request $request): JsonResponse
    {
        $rawAmount = preg_replace('/[^\d]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount]);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.WalletService::MIN_DEPOSIT],
            'payment_method' => ['required', 'string', 'max:100'],
            'transaction_hash' => ['required', 'string', 'alpha_num', 'max:150'],
            'proof_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $uploadDir = public_path('uploads/proofs');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file = $request->file('proof_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'proof_'.$request->user()->id.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$ext;
        $file->move($uploadDir, $filename);

        $deposit = Deposit::create([
            'user_id' => $request->user()->id,
            'amount' => (float) $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'transaction_hash' => $validated['transaction_hash'] ?: null,
            'proof_image' => 'uploads/proofs/'.$filename,
            'status' => 'pending',
        ]);

        $this->telegramService->notifyNewDeposit($deposit);

        return response()->json([
            'message' => 'Recarga enviada correctamente y pendiente de revisión.',
            'deposit' => $deposit,
        ], 201);
    }

    public function withdrawalInfo(Request $request): JsonResponse
    {
        $user = $request->user();
        $bogotaNow = now()->setTimezone('America/Bogota');

        return response()->json([
            'is_window_open' => $this->walletService->isWithdrawalWindowOpen($bogotaNow),
            'bogota_time' => $bogotaNow->format('h:i A'),
            'schedule' => '08:00 - 12:00 y 14:00 - 18:00 (Hora Colombia)',
            'min_withdrawal' => WalletService::MIN_WITHDRAWAL,
            'min_activation_deposit' => WalletService::MIN_ACTIVATION_DEPOSIT,
            'fee_percentage' => WalletService::WITHDRAWAL_FEE_RATE * 100,
            'is_activated' => $user->totalRealDeposits() >= WalletService::MIN_ACTIVATION_DEPOSIT,
            'total_real_deposits' => $user->totalRealDeposits(),
            'withdrawable_balance' => $user->withdrawableBalance(),
            'withdrawals' => $user->withdrawals()->latest()->take(20)->get(),
        ]);
    }

    public function submitWithdrawal(Request $request): JsonResponse
    {
        $rawAmount = preg_replace('/[^\d]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount]);

        $paymentMethod = (string) $request->input('payment_method', '');
        $walletRules = match ($paymentMethod) {
            'Nequi', 'Daviplata' => ['required', 'string', 'digits:10'],
            'Bancolombia' => ['required', 'string', 'regex:/^\d{6,20}$/'],
            default => ['required', 'string', 'alpha_num', 'min:10', 'max:64'],
        };

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.WalletService::MIN_WITHDRAWAL],
            'payment_method' => ['required', 'string', 'max:100'],
            'account_holder_name' => ['required', 'string', 'max:120', 'regex:/^[\pL\s]+$/u'],
            'wallet_or_account' => $walletRules,
        ]);

        try {
            $withdrawal = $this->walletService->requestWithdrawal(
                $request->user(),
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['account_holder_name'],
                $validated['wallet_or_account']
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->telegramService->notifyNewWithdrawal($withdrawal);

        return response()->json([
            'message' => 'Retiro solicitado correctamente.',
            'withdrawal' => $withdrawal,
            'withdrawable_balance' => $request->user()->fresh()->withdrawableBalance(),
        ], 201);
    }

    public function team(Request $request): JsonResponse
    {
        $user = $request->user();
        $commissionsByDownline = ReferralCommission::where('sponsor_id', $user->id)
            ->selectRaw('downline_id, level, SUM(amount) as total')
            ->groupBy('downline_id', 'level')
            ->get()
            ->keyBy(fn ($r) => $r->level.'_'.$r->downline_id);

        $level1 = $user->referrals()
            ->withCount(['userPlans as active_plans_count' => fn ($q) => $q->where('status', 'active')])
            ->withSum('userPlans as total_invested', 'invested_amount')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'email' => $r->email,
                'active_plans_count' => $r->active_plans_count,
                'total_invested' => (float) ($r->total_invested ?? 0),
                'commission_generated' => (float) ($commissionsByDownline->get('1_'.$r->id)?->total ?? 0),
            ]);

        $l1Ids = $level1->pluck('id');
        $level2 = $l1Ids->isEmpty() ? collect() : User::whereIn('referred_by', $l1Ids)
            ->withCount(['userPlans as active_plans_count' => fn ($q) => $q->where('status', 'active')])
            ->withSum('userPlans as total_invested', 'invested_amount')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'active_plans_count' => $r->active_plans_count,
                'total_invested' => (float) ($r->total_invested ?? 0),
                'commission_generated' => (float) ($commissionsByDownline->get('2_'.$r->id)?->total ?? 0),
            ]);

        return response()->json([
            'referral_code' => $user->referral_code,
            'referral_link' => url('/register?ref='.$user->referral_code),
            'total_commissions' => (float) $user->commissionsEarned()->sum('amount'),
            'referrals' => $level1,
        ]);
    }

    protected function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'referral_code' => $user->referral_code,
            'status' => $user->status,
            'balance' => (float) $user->balance,
            'recharge_balance' => $user->rechargeBalance(),
            'withdrawable_balance' => $user->withdrawableBalance(),
            'roulette_spins' => $user->roulette_spins,
            'claimed_red_packet' => $user->claimed_red_packet,
        ];
    }
}
