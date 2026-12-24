<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\User;
use App\Models\UserPlan;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_clients' => User::where('role', 'cliente')->count(),
            'total_deposited' => (float) Deposit::where('status', 'approved')->sum('amount'),
            'total_withdrawn' => (float) Withdrawal::where('status', 'approved')->sum('net_amount'),
            'pending_deposits' => Deposit::where('status', 'pending')->count(),
            'pending_withdrawals' => Withdrawal::where('status', 'pending')->count(),
            'active_plans' => UserPlan::where('status', 'active')->count(),
        ];

        $recentDeposits = Deposit::with('user')->latest()->take(6)->get();
        $recentWithdrawals = Withdrawal::with('user')->latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'recentDeposits', 'recentWithdrawals'));
    }

    public function checkNotifications(): JsonResponse
    {
        $pendingDeposits = Deposit::where('status', 'pending')->count();
        $pendingWithdrawals = Withdrawal::where('status', 'pending')->count();
        $latestDepositId = Deposit::where('status', 'pending')->max('id') ?? 0;
        $latestWithdrawalId = Withdrawal::where('status', 'pending')->max('id') ?? 0;

        return response()->json([
            'pending_deposits' => $pendingDeposits,
            'pending_withdrawals' => $pendingWithdrawals,
            'total_pending' => $pendingDeposits + $pendingWithdrawals,
            'latest_deposit_id' => $latestDepositId,
            'latest_withdrawal_id' => $latestWithdrawalId,
        ]);
    }
}
