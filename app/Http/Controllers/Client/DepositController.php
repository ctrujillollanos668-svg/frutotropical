<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Services\TelegramService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function __construct(protected TelegramService $telegramService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $paymentMethods = PaymentMethod::where('status', true)
            ->whereIn('type', ['nequi', 'bancolombia'])
            ->whereNotNull('qr_image')
            ->where('qr_image', '!=', '')
            ->latest('id')
            ->get()
            ->unique('type')
            ->values();
        $deposits = $user->deposits()->latest()->paginate(10);

        return view('client.deposit', [
            'user' => $user,
            'paymentMethods' => $paymentMethods,
            'deposits' => $deposits,
            'minDeposit' => WalletService::MIN_DEPOSIT,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rawAmount = preg_replace('/[^\d]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount]);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.WalletService::MIN_DEPOSIT],
            'payment_method' => ['required', 'string', 'max:100'],
            'transaction_hash' => ['required', 'string', 'alpha_num', 'max:150'],
            'proof_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'amount.required' => 'Ingresa el monto de tu recarga.',
            'amount.integer' => 'El monto debe contener solo números.',
            'amount.min' => 'El monto mínimo de recarga es de $15.000 COP.',
            'payment_method.required' => 'Selecciona un método de pago.',
            'transaction_hash.required' => 'El número de referencia o hash es obligatorio.',
            'transaction_hash.alpha_num' => 'La referencia solo puede contener letras y números sin espacios.',
            'proof_image.required' => 'Debes adjuntar la captura del comprobante de pago.',
            'proof_image.mimes' => 'El comprobante debe ser una imagen JPG, PNG o WEBP.',
            'proof_image.max' => 'El comprobante no puede superar los 8 MB.',
        ]);

        $uploadDir = public_path('uploads/proofs');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file = $request->file('proof_image');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'proof_'.$request->user()->id.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$extension;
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

        return redirect()->route('deposit.index')
            ->with('success', 'Comprobante enviado correctamente. Tu recarga está en revisión.');
    }
}
