@extends('layouts.client')

@section('title', 'Bono de Bienvenida — FrutoTropicales')

@section('content')
<div class="max-w-md mx-auto space-y-4">
    <h1 class="font-display font-bold text-xl sm:text-2xl text-slate-900">Bono de Bienvenida</h1>

    <div class="bg-white border border-slate-200 rounded-xl p-6 text-center space-y-4">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 109.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1114.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
        </div>

        <div class="space-y-1">
            <h2 class="font-display font-bold text-lg text-slate-900">Reclama tu bono único</h2>
            <p class="text-sm text-slate-500">
                Obtén un premio al azar entre <strong class="text-slate-800">$1.000 y $5.000 COP</strong> acreditado a tu saldo para planes. Disponible una sola vez por cuenta.
            </p>
        </div>

        <form method="POST" action="{{ route('rewards.red-packet.claim') }}" class="pt-1">
            @csrf
            <button type="submit" class="w-full py-3 rounded-lg aurelia-btn-primary text-sm font-semibold">
                Reclamar bono ahora
            </button>
        </form>
    </div>
</div>
@endsection
