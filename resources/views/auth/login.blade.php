@extends('layouts.guest')

@section('title', 'Iniciar Sesión — FrutoTropicales')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <a href="{{ route('login') }}" class="inline-flex flex-col items-center gap-3">
                <img src="{{ asset('images/frutotropicales.jpg') }}" alt="FrutoTropicales"
                     class="w-24 h-24 rounded-2xl object-cover shadow-lg border-2 border-amber-500/50">
                <div>
                    <span class="font-display font-extrabold text-2xl text-[#0F172A] block leading-none">FrutoTropicales</span>
                    <span class="text-[10px] uppercase tracking-[0.22em] text-amber-700 font-semibold">Acceso Seguro VIP</span>
                </div>
            </a>
        </div>

        <div class="aurelia-card p-7 sm:p-8">
            <h1 class="font-display font-bold text-2xl text-[#0F172A]">Bienvenido de nuevo</h1>
            <p class="text-sm text-slate-500 mt-1">Ingresa a tu cuenta para gestionar tus planes VIP y rendimientos.</p>

            @if($errors->any())
                <div class="mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="tu@correo.com"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-[#FAF9F6] focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none text-sm transition">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Contraseña</label>
                    <input id="password" type="password" name="password" required
                           placeholder="••••••••"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-[#FAF9F6] focus:bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none text-sm transition">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-stone-300 text-[#0F172A] focus:ring-amber-500">
                        Mantener sesión iniciada
                    </label>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl aurelia-btn-primary text-sm font-bold shadow-md mt-2">
                    Iniciar Sesión
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                ¿Aún no tienes cuenta?
                <a href="{{ route('register') }}" class="font-bold text-amber-700 hover:text-amber-800">Regístrate gratis</a>
            </p>
        </div>
    </div>
</div>
@endsection
