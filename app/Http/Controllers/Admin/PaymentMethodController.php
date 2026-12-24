<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $methods = PaymentMethod::orderBy('id')->get();

        return view('admin.payment-methods', compact('methods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:nequi,bancolombia'],
            'account_holder' => ['required', 'string', 'max:120', 'regex:/^[\pL\s]+$/u'],
            'qr_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'account_holder.required' => 'Ingresa el nombre del titular de la cuenta.',
            'account_holder.regex' => 'El nombre del titular solo puede contener letras y espacios.',
            'qr_image.required' => 'Debes subir la imagen del código QR.',
        ]);

        $type = strtolower($validated['type']);
        $data = [
            'name' => $type === 'bancolombia' ? 'Bancolombia' : 'Nequi',
            'type' => $type,
            'account_holder' => trim($validated['account_holder']),
            'status' => true,
            'color_theme' => $type === 'bancolombia' ? 'gold' : 'navy',
            'qr_image' => $this->storeQrFile($request),
        ];

        // Evita duplicados: mantiene máximo 1 Nequi y 1 Bancolombia
        PaymentMethod::updateOrCreate(
            ['type' => $type],
            $data
        );

        return back()->with('success', 'Método de pago guardado correctamente.');
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:nequi,bancolombia'],
            'account_holder' => ['required', 'string', 'max:120', 'regex:/^[\pL\s]+$/u'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'account_holder.required' => 'Ingresa el nombre del titular de la cuenta.',
            'account_holder.regex' => 'El nombre del titular solo puede contener letras y espacios.',
        ]);

        $type = strtolower($validated['type']);
        $data = [
            'name' => $type === 'bancolombia' ? 'Bancolombia' : 'Nequi',
            'type' => $type,
            'account_holder' => trim($validated['account_holder']),
            'status' => $request->has('status') ? $request->boolean('status') : $paymentMethod->status,
            'color_theme' => $type === 'bancolombia' ? 'gold' : 'navy',
        ];

        if ($request->hasFile('qr_image')) {
            $data['qr_image'] = $this->storeQrFile($request);
        }

        $paymentMethod->update($data);

        return back()->with('success', "Método {$paymentMethod->name} actualizado.");
    }

    public function toggleStatus(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update(['status' => ! $paymentMethod->status]);

        return back()->with('success', 'Estado del método de pago actualizado.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->qr_image) {
            $path = public_path(ltrim($paymentMethod->qr_image, '/'));
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $paymentMethod->delete();

        return back()->with('success', 'Método de pago eliminado.');
    }

    protected function storeQrFile(Request $request): string
    {
        $dir = public_path('uploads/qr');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = $request->file('qr_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'qr_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$ext;
        $file->move($dir, $filename);

        return 'uploads/qr/'.$filename;
    }
}
