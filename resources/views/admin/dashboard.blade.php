@extends('layouts.admin')

@section('title', 'Resumen Administrativo — FrutoTropicales')
@section('page_title', 'Resumen General')

@section('content')
<div class="space-y-7">
    <!-- KPIs (2 columnas compactas en celular, 3 en escritorio) -->
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5">
        <div class="aurelia-card p-4 sm:p-5">
            <span class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Clientes</span>
            <p class="font-display font-extrabold text-2xl sm:text-3xl text-[#0F172A] mt-1">{{ number_format($stats['total_clients']) }}</p>
        </div>
        <div class="aurelia-card p-4 sm:p-5">
            <span class="text-[11px] uppercase tracking-wider text-green-700 font-bold">Depositado</span>
            <p class="font-display font-extrabold text-xl sm:text-3xl text-green-700 mt-1 break-all">${{ number_format($stats['total_deposited'], 0, ',', '.') }}</p>
        </div>
        <div class="aurelia-card p-4 sm:p-5">
            <span class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Retirado</span>
            <p class="font-display font-extrabold text-xl sm:text-3xl text-[#0F172A] mt-1 break-all">${{ number_format($stats['total_withdrawn'], 0, ',', '.') }}</p>
        </div>
        <div class="aurelia-card p-4 sm:p-5 border-l-4 border-l-amber-500">
            <span class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Dep. Pend.</span>
            <div class="flex items-end justify-between mt-1 gap-1">
                <p class="font-display font-extrabold text-2xl sm:text-3xl text-[#0F172A]">{{ $stats['pending_deposits'] }}</p>
                <a href="{{ route('admin.deposits.index', ['status' => 'pending']) }}" class="text-[11px] font-bold text-amber-700 hover:underline">Ver →</a>
            </div>
        </div>
        <div class="aurelia-card p-4 sm:p-5 border-l-4 border-l-red-500">
            <span class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Ret. Pend.</span>
            <div class="flex items-end justify-between mt-1 gap-1">
                <p class="font-display font-extrabold text-2xl sm:text-3xl text-[#0F172A]">{{ $stats['pending_withdrawals'] }}</p>
                <a href="{{ route('admin.withdrawals.index', ['status' => 'pending']) }}" class="text-[11px] font-bold text-red-700 hover:underline">Ver →</a>
            </div>
        </div>
        <div class="aurelia-card p-4 sm:p-5">
            <span class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Planes Activos</span>
            <p class="font-display font-extrabold text-2xl sm:text-3xl text-[#0F172A] mt-1">{{ $stats['active_plans'] }}</p>
        </div>
    </div>

    <!-- Tablas recientes -->
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="aurelia-card overflow-hidden">
            <div class="p-5 border-b border-stone-200 flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-[#0F172A]">Últimos Depósitos</h2>
                <a href="{{ route('admin.deposits.index') }}" class="text-xs font-bold text-amber-700 hover:underline">Ver todos</a>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($recentDeposits as $d)
                    <div class="p-4 flex items-center justify-between text-sm">
                        <div>
                            <p class="font-semibold text-[#0F172A]">{{ $d->user?->name ?? 'Usuario' }}</p>
                            <p class="text-xs text-slate-500">{{ $d->payment_method }} · {{ $d->created_at->format('d/m H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-display font-bold text-[#0F172A]">${{ number_format((float) $d->amount, 0, ',', '.') }}</p>
                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $d->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($d->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                                {{ $d->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">Sin depósitos registrados.</div>
                @endforelse
            </div>
        </div>

        <div class="aurelia-card overflow-hidden">
            <div class="p-5 border-b border-stone-200 flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-[#0F172A]">Últimos Retiros</h2>
                <a href="{{ route('admin.withdrawals.index') }}" class="text-xs font-bold text-amber-700 hover:underline">Ver todos</a>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($recentWithdrawals as $w)
                    <div class="p-4 flex items-center justify-between text-sm">
                        <div>
                            <p class="font-semibold text-[#0F172A]">{{ $w->user?->name ?? 'Usuario' }}</p>
                            <p class="text-xs text-slate-500">{{ $w->payment_method }} · {{ $w->wallet_or_account }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-display font-bold text-amber-700">${{ number_format((float) $w->net_amount, 0, ',', '.') }} neto</p>
                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $w->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($w->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                                {{ $w->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">Sin retiros registrados.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
