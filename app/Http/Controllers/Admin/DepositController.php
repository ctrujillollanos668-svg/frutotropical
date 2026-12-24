<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DepositController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = Deposit::with('user')->latest();
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $deposits = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Deposit::count(),
            'pending' => Deposit::where('status', 'pending')->count(),
            'approved' => Deposit::where('status', 'approved')->count(),
            'rejected' => Deposit::where('status', 'rejected')->count(),
        ];

        return view('admin.deposits', compact('deposits', 'status', 'counts'));
    }

    public function approve(Request $request, Deposit $deposit): RedirectResponse
    {
        try {
            $this->walletService->approveDeposit($deposit, $request->input('admin_notes'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Depósito #{$deposit->id} aprobado y saldo acreditado correctamente.");
    }

    public function reject(Request $request, Deposit $deposit): RedirectResponse
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->walletService->rejectDeposit($deposit, $request->input('admin_notes'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Depósito #{$deposit->id} rechazado.");
    }

    public function destroy(Deposit $deposit): RedirectResponse
    {
        if ($deposit->proof_image) {
            $path = public_path(ltrim($deposit->proof_image, '/'));
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $deposit->delete();

        return back()->with('success', 'Registro de depósito eliminado correctamente.');
    }
}
