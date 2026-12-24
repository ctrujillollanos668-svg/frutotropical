<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\TelegramService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WithdrawalController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected TelegramService $telegramService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $withdrawals = $user->withdrawals()->latest()->paginate(10);
        $bogotaNow = now()->setTimezone('America/Bogota');

        return view('client.withdraw', [
            'user' => $user,
            'withdrawals' => $withdrawals,
            'withdrawableBalance' => $user->withdrawableBalance(),
            'rechargeBalance' => $user->rechargeBalance(),
            'totalRealDeposits' => $user->totalRealDeposits(),
            'isActivated' => $user->totalRealDeposits() >= WalletService::MIN_ACTIVATION_DEPOSIT,
            'isWindowOpen' => $this->walletService->isWithdrawalWindowOpen($bogotaNow),
            'bogotaTime' => $bogotaNow->format('h:i A'),
            'minWithdrawal' => WalletService::MIN_WITHDRAWAL,
            'minActivation' => WalletService::MIN_ACTIVATION_DEPOSIT,
            'feeRate' => WalletService::WITHDRAWAL_FEE_RATE * 100,
        ]);
    }

    public function store(Request $request): RedirectResponse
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
        ], [
            'amount.required' => 'Ingresa el monto a retirar.',
            'amount.integer' => 'El monto debe contener solo números enteros.',
            'amount.min' => 'El monto mínimo para retirar es de $25.000 COP.',
            'payment_method.required' => 'Selecciona el método de retiro.',
            'account_holder_name.required' => 'Ingresa el nombre completo del titular.',
            'account_holder_name.regex' => 'El nombre del titular solo puede contener letras y espacios.',
            'wallet_or_account.required' => 'Ingresa el número de cuenta o billetera.',
            'wallet_or_account.digits' => 'Para Nequi o Daviplata debes ingresar exactamente 10 dígitos numéricos.',
            'wallet_or_account.regex' => 'El número de cuenta Bancolombia debe contener solo números (6 a 20 dígitos).',
            'wallet_or_account.alpha_num' => 'La billetera solo permite letras y números sin espacios.',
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
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->telegramService->notifyNewWithdrawal($withdrawal);

        return redirect()->route('withdraw.index')
            ->with('success', 'Solicitud de retiro registrada. Recibirás $'.number_format((float) $withdrawal->net_amount, 0, ',', '.').' COP netos tras la validación.');
    }
}
