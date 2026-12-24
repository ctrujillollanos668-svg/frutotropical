<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\UserPlan;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PlanController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $plans = Plan::where('status', true)->orderBy('price')->get();

        return view('client.plans', [
            'user' => $user,
            'plans' => $plans,
            'totalBalance' => (float) $user->balance,
            'rechargeBalance' => $user->rechargeBalance(),
            'withdrawableBalance' => $user->withdrawableBalance(),
        ]);
    }

    public function myPlans(Request $request): View
    {
        $user = $request->user();
        $userPlans = $user->userPlans()
            ->with('plan')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return view('client.my-plans', [
            'user' => $user,
            'userPlans' => $userPlans,
            'totalBalance' => (float) $user->balance,
            'withdrawableBalance' => $user->withdrawableBalance(),
        ]);
    }

    public function buy(Request $request, Plan $plan): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'source' => ['nullable', 'in:deposit,earnings'],
        ]);

        $source = $validated['source'] ?? 'deposit';

        try {
            $userPlan = $this->walletService->purchasePlan($request->user(), $plan, $source);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $msg = "¡Plan {$plan->name} activado con éxito! Tu primer reclamo estará listo en 24 horas.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $msg,
                'user_plan' => $userPlan->load('plan'),
            ]);
        }

        return redirect()->route('my-plans')->with('success', $msg);
    }

    public function claim(Request $request, UserPlan $userPlan): RedirectResponse|JsonResponse
    {
        try {
            $result = $this->walletService->claimDaily($request->user(), $userPlan);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $payoutFormatted = '$'.number_format($result['payout'], 0, ',', '.').' COP';
        $msg = $result['completed']
            ? "¡Reclamaste {$payoutFormatted}! Este plan ha completado su retorno total."
            : "¡Reclamaste {$payoutFormatted}! Próximo reclamo disponible en 24 horas.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'payout' => $result['payout'],
                'new_balance' => $result['new_balance'],
                'withdrawable_balance' => $result['withdrawable_balance'],
                'earned_so_far' => (float) $result['user_plan']->earned_so_far,
                'max_earning' => (float) $result['user_plan']->max_earning,
                'progress' => $result['user_plan']->progressPercentage(),
                'status' => $result['user_plan']->status,
                'seconds_until_next' => $result['user_plan']->secondsUntilNextClaim(),
            ]);
        }

        return back()->with('success', $msg);
    }
}
