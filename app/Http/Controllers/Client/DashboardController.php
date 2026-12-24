<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $featuredPlans = Plan::where('status', true)
            ->where('show_on_home', true)
            ->orderBy('price')
            ->get();

        $activePlans = $user->userPlans()
            ->with('plan')
            ->where('status', 'active')
            ->latest()
            ->get();

        $claimablePlansCount = $activePlans->filter(fn ($up) => $up->canClaim())->count();

        $recentTransactions = $user->transactions()
            ->latest()
            ->take(8)
            ->get();

        $level1Count = $user->referrals()->count();
        $level2Count = 0;
        $totalCommissions = (float) $user->commissionsEarned()->sum('amount');

        return view('client.dashboard', [
            'user' => $user,
            'totalBalance' => (float) $user->balance,
            'rechargeBalance' => $user->rechargeBalance(),
            'withdrawableBalance' => $user->withdrawableBalance(),
            'featuredPlans' => $featuredPlans,
            'activePlans' => $activePlans,
            'claimablePlansCount' => $claimablePlansCount,
            'recentTransactions' => $recentTransactions,
            'level1Count' => $level1Count,
            'level2Count' => $level2Count,
            'totalCommissions' => $totalCommissions,
        ]);
    }

    public function liveSync(Request $request): JsonResponse
    {
        $user = $request->user()->fresh();

        $balance = (float) $user->balance;
        $recharge = $user->rechargeBalance();
        $withdrawable = $user->withdrawableBalance();
        $claimable = $user->activePlans()->get()->filter(fn ($up) => $up->canClaim())->count();

        $plansSig = md5((string) Plan::max('updated_at').'|'.Plan::count().'|'.PaymentMethod::max('updated_at').'|'.PaymentMethod::count());
        $depositsSig = md5((string) $user->deposits()->max('updated_at').'|'.$user->deposits()->count());
        $withdrawalsSig = md5((string) $user->withdrawals()->max('updated_at').'|'.$user->withdrawals()->count());

        return response()->json([
            'balance' => $balance,
            'balance_short' => '$'.number_format($balance, 0, ',', '.'),
            'recharge_balance' => $recharge,
            'recharge_short' => '$'.number_format($recharge, 0, ',', '.').' COP',
            'withdrawable_balance' => $withdrawable,
            'withdrawable_short' => '$'.number_format($withdrawable, 0, ',', '.'),
            'claimable_plans_count' => $claimable,
            'claimed_red_packet' => (bool) $user->claimed_red_packet,
            'plans_sig' => $plansSig,
            'deposits_sig' => $depositsSig,
            'withdrawals_sig' => $withdrawalsSig,
        ]);
    }
}
