<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WithdrawalController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = Withdrawal::with('user')->latest();
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $withdrawals = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Withdrawal::count(),
            'pending' => Withdrawal::where('status', 'pending')->count(),
            'approved' => Withdrawal::where('status', 'approved')->count(),
            'rejected' => Withdrawal::where('status', 'rejected')->count(),
        ];

        return view('admin.withdrawals', compact('withdrawals', 'status', 'counts'));
    }

    public function approve(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        try {
            $this->walletService->approveWithdrawal($withdrawal, $request->input('admin_notes'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Retiro #{$withdrawal->id} marcado como pagado.");
    }

    public function reject(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->walletService->rejectWithdrawal($withdrawal, $request->input('admin_notes'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Retiro #{$withdrawal->id} rechazado y monto reembolsado automáticamente al cliente.");
    }
}
