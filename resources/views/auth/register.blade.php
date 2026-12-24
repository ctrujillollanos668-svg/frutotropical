@extends('layouts.guest')

@section('title', 'Crear Cuenta — FrutoTropicales')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-lg">
        <div class="text-center mb-6">
            <a href="{{ route('login') }}" class="inline-flex flex-col items-center gap-3">
                <img src="{{ asset('images/frutotropicales.jpg') }}" alt="FrutoTropicales"
                     class="w-20 h-20 rounded-2xl object-cover shadow-lg border-2 border-amber-500/50">
                <div>
                    <span class="font-display font-extrabold text-2xl text-[#0F172A] block leading-none">FrutoTropicales</span>
                    <span class="text-[10px] uppercase tracking-[0.22em] text-amber-700 font-semibold">Registro VIP</span>
                </div>
            </a>
        </div>

        <div class="aurelia-card p-7 sm:p-8">
            <div>
                <h1 class="font-display font-bold text-2xl text-[#0F172A]">Crear tu cuenta</h1>
            </div>

            @if($errors->any())
                <div class="mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                    @foreach($errors->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" novalidate
                  x-data="{
                    name: @js(old('name', '')),
                    email: @js(old('email', '')),
                    phone: @js(old('phone', '')),
                    password: '',
                    confirm: '',
                    submitted: false,
                    get nameErr() { return this.submitted && this.name.trim().length < 3 ? 'Ingresa tu nombre completo (solo letras).' : ''; },
                    get emailErr() { return this.submitted && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim()) ? 'Ingresa un correo electrónico válido.' : ''; },
                    get phoneErr() {
                        const d = this.phone.replace(/\D/g, '');
                        if (!this.submitted && d.length === 0) return '';
                        return d.length !== 10 ? 'El teléfono debe tener exactamente 10 dígitos.' : '';
                    },
                    get passErr() {
                        if (!this.submitted && this.password.length === 0) return '';
                        return this.password.length < 6 ? 'La contraseña debe tener mínimo 6 caracteres.' : '';
                    },
                    get confirmErr() {
                        if (!this.submitted && this.confirm.length === 0) return '';
                        return this.confirm !== this.password ? 'Las contraseñas no coinciden.' : '';
                    },
                    check(e) {
                        this.submitted = true;
                        if (this.nameErr || this.emailErr || this.phoneErr || this.passErr || this.confirmErr) e.preventDefault();
                    }
                  }"
                  @submit="check($event)"
                  class="mt-6 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nombre completo</label>
                    <input type="text" name="name" x-model="name" required data-only-letters maxlength="120" placeholder="Ej. Carlos Mendoza"
                           :class="nameErr ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                           class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                    <p x-show="nameErr" x-cloak x-text="nameErr" class="mt-1 text-xs font-semibold text-red-600"></p>
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Correo personal</label>
                        <input type="email" name="email" x-model="email" required placeholder="correo@gmail.com"
                               :class="emailErr ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                        <p x-show="emailErr" x-cloak x-text="emailErr" class="mt-1 text-xs font-semibold text-red-600"></p>
                        @error('email') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Teléfono / WhatsApp</label>
                        <input type="tel" name="phone" x-model="phone" required data-phone-10 inputmode="numeric" maxlength="10" pattern="[0-9]{10}" placeholder="3001234567"
                               :class="phoneErr ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                        <p x-show="phoneErr" x-cloak x-text="phoneErr" class="mt-1 text-xs font-semibold text-red-600"></p>
                        @error('phone') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Contraseña</label>
                        <input type="password" name="password" x-model="password" required placeholder="Mínimo 6 caracteres"
                               :class="passErr ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                        <p x-show="passErr" x-cloak x-text="passErr" class="mt-1 text-xs font-semibold text-red-600"></p>
                        @error('password') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Confirmar contraseña</label>
                        <input type="password" name="password_confirmation" x-model="confirm" required placeholder="Repite tu contraseña"
                               :class="confirmErr ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                        <p x-show="confirmErr" x-cloak x-text="confirmErr" class="mt-1 text-xs font-semibold text-red-600"></p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Código de referido (opcional)</label>
                    <input type="text" name="referral_code" value="{{ old('referral_code', $ref) }}" data-alphanumeric maxlength="20" placeholder="Ej. VIPXXXXXX"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-[#FAF9F6] focus:bg-white focus:border-amber-500 outline-none text-sm uppercase">
                    @error('referral_code') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl aurelia-btn-gold text-sm font-bold shadow-md mt-2">
                    Crear Cuenta VIP
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}" class="font-bold text-[#0F172A] hover:text-amber-700">Inicia sesión aquí</a>
            </p>
        </div>
    </div>
</div>
@endsection
