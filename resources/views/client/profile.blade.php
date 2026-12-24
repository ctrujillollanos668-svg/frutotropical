@extends('layouts.client')

@section('title', 'Perfil — FrutoTropicales')

@section('content')
<div class="max-w-lg mx-auto space-y-4" x-data="{ openTab: @js($errors->has('current_password') || $errors->has('password') ? 'password' : ($errors->any() ? 'info' : '')) }">
    <!-- Cabecera sobria del usuario -->
    <div class="bg-white border border-slate-200/90 rounded-xl p-4 flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-full bg-green-500 text-white flex items-center justify-center font-display font-bold text-lg shrink-0">
            {{ strtoupper(substr($user->name, 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <h1 class="font-display font-bold text-base text-slate-900 truncate">{{ $user->name }}</h1>
            <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ $user->phone }}</p>
        </div>
        <button type="button" onclick="window.copyToClipboard(@js($user->referral_code), 'Código copiado')"
                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-mono text-xs font-semibold text-slate-700 transition shrink-0">
            {{ $user->referral_code }}
        </button>
    </div>

    <!-- Lista agrupada estilo configuración real (cero emojis, solo SVG limpios) -->
    <div class="bg-white border border-slate-200/90 rounded-xl divide-y divide-slate-100 overflow-hidden">
        <!-- Editar datos -->
        <div x-data="{
            name: @js(old('name', $user->name)),
            phone: @js(old('phone', $user->phone)),
            submitted: false,
            get nameErr() { return this.submitted && this.name.trim().length < 3 ? 'Ingresa tu nombre completo.' : ''; },
            get phoneErr() {
                const d = this.phone.replace(/\D/g, '');
                return d.length !== 10 ? 'El teléfono debe tener exactamente 10 dígitos.' : '';
            },
            checkProfile(e) {
                this.submitted = true;
                if (this.nameErr || this.phoneErr) e.preventDefault();
            }
        }">
            <button type="button" @click="openTab = (openTab === 'info' ? '' : 'info')"
                    class="w-full px-4 py-3.5 flex items-center justify-between text-left hover:bg-slate-50 transition">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                    <span class="text-sm font-medium text-slate-800">Datos personales</span>
                </div>
                <svg class="w-4 h-4 text-slate-400 transition-transform" :class="openTab === 'info' ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>

            <div x-show="openTab === 'info'" x-cloak class="px-4 pb-4 pt-1 bg-slate-50/60 border-t border-slate-100">
                <form method="POST" action="{{ route('profile.update') }}" novalidate @submit="checkProfile($event)" class="space-y-3 pt-2">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nombre completo</label>
                        <input type="text" name="name" x-model="name" required data-only-letters maxlength="120"
                               :class="nameErr ? 'border-red-500 bg-red-50/40' : 'border-slate-300 bg-white'"
                               class="w-full px-3 py-2 rounded-lg border focus:border-slate-900 outline-none text-sm">
                        <p x-show="nameErr" x-cloak x-text="nameErr" class="mt-1 text-xs font-medium text-red-600"></p>
                        @error('name') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Teléfono</label>
                        <input type="tel" name="phone" x-model="phone" required data-phone-10 inputmode="numeric" maxlength="10" pattern="[0-9]{10}"
                               :class="phoneErr ? 'border-red-500 bg-red-50/40' : 'border-slate-300 bg-white'"
                               class="w-full px-3 py-2 rounded-lg border focus:border-slate-900 outline-none text-sm">
                        <p x-show="phoneErr" x-cloak x-text="phoneErr" class="mt-1 text-xs font-medium text-red-600"></p>
                        @error('phone') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-green-500 hover:bg-green-600 text-white text-sm font-semibold transition">
                        Guardar
                    </button>
                </form>
            </div>
        </div>

        <!-- Seguridad / Contraseña -->
        <div x-data="{
            cur: '',
            pass: '',
            conf: '',
            submitted: false,
            get curErr() { return this.submitted && !this.cur ? 'Ingresa tu contraseña actual.' : ''; },
            get passErr() {
                if (!this.submitted && !this.pass) return '';
                return this.pass.length < 6 ? 'Mínimo 6 caracteres.' : '';
            },
            get confErr() {
                if (!this.submitted && !this.conf) return '';
                return this.conf !== this.pass ? 'Las contraseñas no coinciden.' : '';
            },
            checkPass(e) {
                this.submitted = true;
                if (this.curErr || this.passErr || this.confErr) e.preventDefault();
            }
        }">
            <button type="button" @click="openTab = (openTab === 'password' ? '' : 'password')"
                    class="w-full px-4 py-3.5 flex items-center justify-between text-left hover:bg-slate-50 transition">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    <span class="text-sm font-medium text-slate-800">Cambiar contraseña</span>
                </div>
                <svg class="w-4 h-4 text-slate-400 transition-transform" :class="openTab === 'password' ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>

            <div x-show="openTab === 'password'" x-cloak class="px-4 pb-4 pt-1 bg-slate-50/60 border-t border-slate-100">
                <form method="POST" action="{{ route('profile.password') }}" novalidate @submit="checkPass($event)" class="space-y-3 pt-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Contraseña actual</label>
                        <input type="password" name="current_password" x-model="cur" required
                               :class="curErr ? 'border-red-500 bg-red-50/40' : 'border-slate-300 bg-white'"
                               class="w-full px-3 py-2 rounded-lg border focus:border-slate-900 outline-none text-sm">
                        <p x-show="curErr" x-cloak x-text="curErr" class="mt-1 text-xs font-medium text-red-600"></p>
                        @error('current_password') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nueva contraseña</label>
                        <input type="password" name="password" x-model="pass" required
                               :class="passErr ? 'border-red-500 bg-red-50/40' : 'border-slate-300 bg-white'"
                               class="w-full px-3 py-2 rounded-lg border focus:border-slate-900 outline-none text-sm">
                        <p x-show="passErr" x-cloak x-text="passErr" class="mt-1 text-xs font-medium text-red-600"></p>
                        @error('password') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Confirmar contraseña</label>
                        <input type="password" name="password_confirmation" x-model="conf" required
                               :class="confErr ? 'border-red-500 bg-red-50/40' : 'border-slate-300 bg-white'"
                               class="w-full px-3 py-2 rounded-lg border focus:border-slate-900 outline-none text-sm">
                        <p x-show="confErr" x-cloak x-text="confErr" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-green-500 hover:bg-green-600 text-white text-sm font-semibold transition">
                        Actualizar contraseña
                    </button>
                </form>
            </div>
        </div>

        <!-- Enlaces directos limpios -->
        <a href="{{ route('my-plans') }}" class="px-4 py-3.5 flex items-center justify-between hover:bg-slate-50 transition">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                <span class="text-sm font-medium text-slate-800">Mis planes</span>
            </div>
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>

        <a href="{{ route('withdraw.index') }}" class="px-4 py-3.5 flex items-center justify-between hover:bg-slate-50 transition">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                <span class="text-sm font-medium text-slate-800">Retirar saldo</span>
            </div>
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>

        <a href="{{ route('support.index') }}" class="px-4 py-3.5 flex items-center justify-between hover:bg-slate-50 transition">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                <span class="text-sm font-medium text-slate-800">Soporte</span>
            </div>
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>

        <!-- Cerrar sesión sobrio -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full px-4 py-3.5 flex items-center gap-3 text-left text-sm font-medium text-red-600 hover:bg-red-50/60 transition">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                <span>Cerrar sesión</span>
            </button>
        </form>
    </div>
</div>
@endsection
