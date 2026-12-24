<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ReferralCommission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $commissionsByDownline = ReferralCommission::where('sponsor_id', $user->id)
            ->selectRaw('downline_id, level, SUM(amount) as total_commission')
            ->groupBy('downline_id', 'level')
            ->get()
            ->keyBy(fn ($row) => $row->level.'_'.$row->downline_id);

        $level1 = $user->referrals()
            ->withCount(['userPlans as active_plans_count' => fn ($q) => $q->where('status', 'active')])
            ->withSum('userPlans as total_invested', 'invested_amount')
            ->latest()
            ->get()
            ->map(function (User $ref) use ($commissionsByDownline) {
                $ref->commission_generated = (float) ($commissionsByDownline->get('1_'.$ref->id)?->total_commission ?? 0);

                return $ref;
            });

        $level1Ids = $level1->pluck('id');

        $level2 = $level1Ids->isEmpty()
            ? collect()
            : User::whereIn('referred_by', $level1Ids)
                ->with('sponsor:id,name')
                ->withCount(['userPlans as active_plans_count' => fn ($q) => $q->where('status', 'active')])
                ->withSum('userPlans as total_invested', 'invested_amount')
                ->latest()
                ->get()
                ->map(function (User $ref) use ($commissionsByDownline) {
                    $ref->commission_generated = (float) ($commissionsByDownline->get('2_'.$ref->id)?->total_commission ?? 0);

                    return $ref;
                });

        $totalL1Commissions = (float) $user->commissionsEarned()->where('level', 1)->sum('amount');
        $totalL2Commissions = (float) $user->commissionsEarned()->where('level', 2)->sum('amount');

        return view('client.my-team', [
            'user' => $user,
            'referralLink' => url('/register?ref='.$user->referral_code),
            'level1' => $level1,
            'level2' => $level2,
            'totalL1Commissions' => $totalL1Commissions,
            'totalL2Commissions' => $totalL2Commissions,
            'totalCommissions' => $totalL1Commissions + $totalL2Commissions,
        ]);
    }
}
