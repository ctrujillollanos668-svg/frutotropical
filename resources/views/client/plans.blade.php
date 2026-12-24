@extends('layouts.client')

@section('title', 'Planes — FrutoTropicales')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <h1 class="font-display font-bold text-xl sm:text-2xl text-slate-900">Planes</h1>
        <a href="{{ route('my-plans') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-green-500 text-slate-800 hover:text-green-700 text-xs sm:text-sm font-semibold whitespace-nowrap transition">
            Ver mis planes
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5">
        @forelse($plans as $plan)
            <div class="aurelia-card overflow-hidden flex flex-col justify-between relative hover:border-green-400 transition min-w-0"
                 x-data="{ source: 'deposit' }">
                <div>
                    <div class="relative aspect-[4/3] bg-slate-100 overflow-hidden">
                        <img src="{{ $plan->imageUrl() }}" alt="{{ $plan->name }}" class="w-full h-full object-cover">
                        @if($plan->badge)
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/85 text-white text-[9px] sm:text-[10px] font-semibold uppercase">
                                {{ $plan->badge }}
                            </span>
                        @endif
                    </div>

                    <div class="p-3 sm:p-5">
                        <h2 class="font-display font-bold text-xs sm:text-base text-slate-900 leading-tight line-clamp-2">{{ $plan->name }}</h2>
                        <p class="hidden sm:block text-xs text-slate-500 mt-1">{{ $plan->description }}</p>

                        <div class="mt-2 sm:mt-3.5 pb-2 sm:pb-3 border-b border-slate-100">
                            <p class="font-display font-extrabold text-base sm:text-2xl text-slate-900 leading-tight">
                                ${{ number_format((float) $plan->price, 0, ',', '.') }} <span class="text-[9px] sm:text-xs font-medium text-slate-400">COP</span>
                            </p>
                        </div>

                        <dl class="mt-2 sm:mt-3 space-y-1 sm:space-y-1.5 text-[10px] sm:text-xs">
                            <div class="flex justify-between gap-1">
                                <dt class="text-slate-500">Diario ({{ number_format((float) $plan->daily_percentage, 1) }}%)</dt>
                                <dd class="font-semibold text-green-700">${{ number_format($plan->dailyEarningAmount(), 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between gap-1">
                                <dt class="text-slate-500">Duración</dt>
                                <dd class="font-semibold text-slate-800">{{ $plan->duration_days }}d</dd>
                            </div>
                            <div class="flex justify-between gap-1">
                                <dt class="text-slate-500">Retorno</dt>
                                <dd class="font-semibold text-slate-900">${{ number_format((float) $plan->max_return, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between gap-1">
                                <dt class="text-slate-500">Cupos</dt>
                                <dd class="font-semibold {{ $plan->hasAvailableStock() ? 'text-slate-700' : 'text-red-600' }}">
                                    {{ $plan->stock === null ? '∞' : ($plan->stock > 0 ? $plan->stock : '0') }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <form method="POST" action="{{ route('plans.buy', $plan) }}" class="px-3 pb-3 sm:px-5 sm:pb-5 space-y-2.5">
                    @csrf
                    <input type="hidden" name="source" :value="source">

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-1 text-[10px] sm:text-[11px]">
                            <span class="font-medium text-slate-500">Pagar con</span>
                            <span class="font-semibold text-slate-700 tabular-nums"
                                  x-text="source === 'deposit' ? '${{ number_format($totalBalance, 0, ',', '.') }}' : '${{ number_format($withdrawableBalance, 0, ',', '.') }}'">
                            </span>
                        </div>
                        <div class="grid grid-cols-2 p-0.5 rounded-lg bg-slate-100 border border-slate-200/80">
                            <button type="button" @click="source = 'deposit'"
                                    class="py-1.5 px-1 rounded-md text-[10px] sm:text-xs font-semibold transition text-center truncate"
                                    :class="source === 'deposit' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700'">
                                Recargas
                            </button>
                            <button type="button" @click="source = 'earnings'"
                                    class="py-1.5 px-1 rounded-md text-[10px] sm:text-xs font-semibold transition text-center truncate"
                                    :class="source === 'earnings' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700'">
                                Ganancias
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            @if(! $plan->hasAvailableStock()) disabled @endif
                            class="w-full py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-semibold {{ $plan->hasAvailableStock() ? 'aurelia-btn-primary' : 'bg-slate-200 text-slate-500 cursor-not-allowed' }}">
                        {{ $plan->hasAvailableStock() ? 'Activar' : 'Agotado' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="col-span-full aurelia-card p-10 text-center text-slate-500">
                No hay planes activos en este momento.
            </div>
        @endforelse
    </div>
</div>
@endsection
