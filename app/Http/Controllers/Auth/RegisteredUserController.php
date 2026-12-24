<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\NotDisposableEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $ref = strtoupper(trim((string) $request->query('ref', '')));

        return view('auth.register', compact('ref'));
    }

    public function store(Request $request): RedirectResponse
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
        ], [
            'name.required' => 'El nombre completo es obligatorio.',
            'name.regex' => 'El nombre solo puede contener letras y espacios (sin números ni símbolos).',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo ya está registrado.',
            'phone.required' => 'El número de teléfono es obligatorio.',
            'phone.digits' => 'El número de teléfono debe tener exactamente 10 dígitos numéricos.',
            'phone.unique' => 'Este número de teléfono ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'referral_code.alpha_num' => 'El código de referido solo permite letras y números.',
            'referral_code.exists' => 'El código de referido ingresado no es válido.',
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

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', '¡Bienvenido a FrutoTropicales! Tu cuenta ha sido creada exitosamente.');
    }
}
