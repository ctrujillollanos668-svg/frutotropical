@extends('layouts.client')

@section('title', 'Inicio — FrutoTropicales')

@section('content')
<div class="space-y-6">
    <!-- Barra de accesos rápidos limpia estilo app real (SVG finos, cero emojis) -->
    <div class="bg-white border border-slate-200 rounded-xl p-3 sm:p-4 shadow-xs">
        <div class="grid grid-cols-5 gap-1.5 sm:gap-3">
            <a href="{{ route('my-plans') }}"
               class="relative py-2.5 px-1 sm:p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-800 text-center transition flex flex-col items-center justify-center gap-1.5">
                @if($claimablePlansCount > 0)
                    <span class="absolute -top-1.5 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shadow ring-2 ring-white">
                        {{ $claimablePlansCount }}
                    </span>
                @endif
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Planes</span>
            </a>

            <a href="{{ route('withdraw.index') }}"
               class="py-2.5 px-1 sm:p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-800 text-center transition flex flex-col items-center justify-center gap-1.5">
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Retirar</span>
            </a>

            <a href="{{ route('deposit.index') }}"
               class="py-2.5 px-1 sm:p-3 rounded-xl bg-green-500 hover:bg-green-600 text-white text-center transition flex flex-col items-center justify-center gap-1.5 shadow-xs">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Recargar</span>
            </a>

            <a href="{{ route('my-team') }}"
               class="relative py-2.5 px-1 sm:p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-800 text-center transition flex flex-col items-center justify-center gap-1.5">
                @if($level1Count > 0)
                    <span class="absolute -top-1.5 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-green-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
                        {{ $level1Count }}
                    </span>
                @endif
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Mi Red</span>
            </a>

            @if($user->claimed_red_packet)
                <button type="button" disabled title="Bono ya reclamado"
                        class="py-2.5 px-1 sm:p-3 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 text-center cursor-not-allowed flex flex-col items-center justify-center gap-1.5 select-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Bono</span>
                </button>
            @else
                <a href="{{ route('rewards.red-packet') }}"
                   class="relative py-2.5 px-1 sm:p-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 text-center transition flex flex-col items-center justify-center gap-1.5">
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500"></span>
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 109.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1114.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                    <span class="text-[10px] sm:text-xs font-semibold truncate max-w-full">Bono</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Planes Destacados (2 en 2 en móvil, hasta 4 en escritorio) -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-lg sm:text-xl text-slate-900">Planes disponibles</h2>
            <a href="{{ route('plans.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Ver todos →</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
            @foreach($featuredPlans as $plan)
                <div class="aurelia-card overflow-hidden flex flex-col justify-between min-w-0">
                    <div>
                        <div class="relative aspect-[4/3] bg-slate-100 overflow-hidden">
                            <img src="{{ $plan->imageUrl() }}" alt="{{ $plan->name }}" class="w-full h-full object-cover">
                            @if($plan->badge)
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/85 text-white text-[9px] sm:text-[10px] font-semibold uppercase">
                                    {{ $plan->badge }}
                                </span>
                            @endif
                        </div>
                        <div class="p-3 sm:p-4">
                            <h3 class="font-display font-bold text-xs sm:text-base text-slate-900 leading-tight line-clamp-2">{{ $plan->name }}</h3>
                            <p class="font-display font-extrabold text-base sm:text-xl text-slate-900 mt-1 leading-tight">
                                ${{ number_format((float) $plan->price, 0, ',', '.') }}
                                <span class="text-[9px] sm:text-xs font-medium text-slate-400">COP</span>
                            </p>
                            <p class="text-[10px] sm:text-xs text-slate-500 mt-1 leading-snug">
                                Diario: <strong class="text-amber-700">${{ number_format($plan->dailyEarningAmount(), 0, ',', '.') }}</strong>
                                <span class="block sm:inline">({{ number_format((float) $plan->daily_percentage, 1) }}%) · {{ $plan->duration_days }}d</span>
                            </p>
                        </div>
                    </div>
                    <div class="px-3 pb-3 sm:px-4 sm:pb-4">
                        <a href="{{ route('plans.index') }}" class="block text-center py-2 sm:py-2.5 rounded-lg aurelia-btn-primary text-[11px] sm:text-xs font-semibold">
                            Ver plan
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
