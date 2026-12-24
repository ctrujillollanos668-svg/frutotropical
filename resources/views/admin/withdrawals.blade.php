@extends('layouts.admin')

@section('title', 'Gestión de Retiros — FrutoTropicales Admin')
@section('page_title', 'Gestión de Retiros')

@section('content')
<div class="space-y-6">
    <div class="flex overflow-x-auto no-scrollbar gap-2 pb-1">
        @foreach(['all' => 'Todos', 'pending' => 'Pendientes', 'approved' => 'Pagados', 'rejected' => 'Rechazados'] as $key => $label)
            <a href="{{ route('admin.withdrawals.index', ['status' => $key]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition {{ $status === $key ? 'bg-green-500 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </div>

    <div class="aurelia-card overflow-hidden">
        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($withdrawals as $w)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-slate-500">#{{ $w->id }} · {{ $w->created_at->format('d/m/Y H:i') }}</span>
                            <p class="font-display font-bold text-lg text-amber-700">${{ number_format((float) $w->net_amount, 0, ',', '.') }} COP neto</p>
                            <p class="text-[11px] text-slate-500">Bruto: ${{ number_format((float) $w->amount, 0, ',', '.') }} · Fee: ${{ number_format((float) $w->fee, 0, ',', '.') }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $w->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($w->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                            {{ $w->status === 'approved' ? 'Pagado' : ($w->status === 'rejected' ? 'Rechazado' : 'Pendiente') }}
                        </span>
                    </div>

                    <div class="p-3 rounded-xl bg-[#FAF9F6] border border-stone-200 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[#0F172A] truncate">{{ $w->payment_method ?: 'Cuenta' }} · {{ $w->account_holder_name }}</p>
                            <p class="font-mono text-xs text-slate-600 truncate">{{ $w->wallet_or_account }}</p>
                        </div>
                        <button type="button" onclick="window.copyToClipboard(@js($w->wallet_or_account), 'Cuenta copiada')"
                                class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white text-[11px] font-bold shrink-0">Copiar</button>
                    </div>

                    @if($w->status === 'pending')
                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('admin.withdrawals.approve', $w) }}">
                                @csrf
                                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#0F172A] text-white text-xs font-bold">Marcar Pagado</button>
                            </form>
                            <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}"
                                  onsubmit="return window.promptReject(event, 'Rechazar retiro #{{ $w->id }}', 'Motivo (el saldo se reembolsa al cliente)')">
                                @csrf
                                <input type="hidden" name="admin_notes" value="">
                                <button type="submit" class="w-full py-2.5 rounded-xl bg-red-600 text-white text-xs font-bold">Rechazar</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">No hay retiros en esta categoría.</div>
            @endforelse
        </div>

        <!-- Vista escritorio en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">ID / Fecha</th>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Titular y Cuenta</th>
                        <th class="px-5 py-3">Bruto / Com. / Neto</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($withdrawals as $w)
                        <tr>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-[#0F172A]">#{{ $w->id }}</span>
                                <span class="block text-xs text-slate-500">{{ $w->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#0F172A]">{{ $w->user?->name }}</p>
                                <p class="text-xs text-slate-500">{{ $w->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#0F172A]">{{ $w->payment_method ?: 'Cuenta' }} · {{ $w->account_holder_name }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ $w->wallet_or_account }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-xs text-slate-500">Bruto: ${{ number_format((float) $w->amount, 0, ',', '.') }} · Fee: ${{ number_format((float) $w->fee, 0, ',', '.') }}</p>
                                <p class="font-display font-bold text-base text-amber-700">Neto: ${{ number_format((float) $w->net_amount, 0, ',', '.') }} COP</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $w->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($w->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                                    {{ $w->status === 'approved' ? 'Pagado' : ($w->status === 'rejected' ? 'Rechazado' : 'Pendiente') }}
                                </span>
                                @if($w->admin_notes)
                                    <p class="text-[11px] text-slate-500 mt-1 max-w-xs">{{ $w->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                @if($w->status === 'pending')
                                    <form method="POST" action="{{ route('admin.withdrawals.approve', $w) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-bold">
                                            Marcar Pagado
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}" class="inline"
                                          onsubmit="return window.promptReject(event, 'Rechazar retiro #{{ $w->id }}', 'Motivo (el saldo se reembolsa al cliente)')">
                                        @csrf
                                        <input type="hidden" name="admin_notes" value="">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                                            Rechazar y Reembolsar
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Procesado</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No hay retiros en esta categoría.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($withdrawals->hasPages())
            <div class="p-4 border-t border-stone-200">{{ $withdrawals->links() }}</div>
        @endif
    </div>
</div>
@endsection
