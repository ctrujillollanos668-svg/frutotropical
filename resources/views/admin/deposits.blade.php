@extends('layouts.admin')

@section('title', 'Gestión de Depósitos — FrutoTropicales Admin')
@section('page_title', 'Gestión de Depósitos')

@section('content')
<div class="space-y-6" x-data="{ proofModal: false, proofSrc: '' }">
    <!-- Filtros deslizables en móvil -->
    <div class="flex overflow-x-auto no-scrollbar gap-2 pb-1">
        @foreach(['all' => 'Todos', 'pending' => 'Pendientes', 'approved' => 'Aprobados', 'rejected' => 'Rechazados'] as $key => $label)
            <a href="{{ route('admin.deposits.index', ['status' => $key]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition {{ $status === $key ? 'bg-green-500 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </div>

    <div class="aurelia-card overflow-hidden">
        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($deposits as $dep)
                @php $base64 = $dep->proofBase64(); @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-slate-500">#{{ $dep->id }} · {{ $dep->created_at->format('d/m/Y H:i') }}</span>
                            <p class="font-display font-bold text-lg text-[#0F172A]">${{ number_format((float) $dep->amount, 0, ',', '.') }} COP</p>
                            <p class="text-xs font-semibold text-slate-700">{{ $dep->user?->name }} · {{ $dep->payment_method }}</p>
                            <p class="text-[11px] text-slate-500">{{ $dep->user?->email }} {{ $dep->transaction_hash ? '· Ref: '.$dep->transaction_hash : '' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $dep->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($dep->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                            {{ $dep->status === 'approved' ? 'Aprobado' : ($dep->status === 'rejected' ? 'Rechazado' : 'Pendiente') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        @if($base64)
                            <button type="button" @click="proofSrc = @js($base64); proofModal = true"
                                    class="col-span-2 py-2.5 px-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                                Ver Comprobante
                            </button>
                        @endif
                        @if($dep->status === 'pending')
                            <form method="POST" action="{{ route('admin.deposits.approve', $dep) }}">
                                @csrf
                                <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-[#0F172A] text-white text-xs font-bold">Aprobar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.deposits.reject', $dep) }}"
                                  onsubmit="return window.promptReject(event, 'Rechazar depósito #{{ $dep->id }}', 'Motivo del rechazo (opcional)')">
                                @csrf
                                <input type="hidden" name="admin_notes" value="">
                                <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-red-600 text-white text-xs font-bold">Rechazar</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.deposits.destroy', $dep) }}" class="col-span-2"
                              onsubmit="return window.confirmAction(event, '¿Eliminar depósito?', 'Esta acción borrará el registro #{{ $dep->id }}.', 'Eliminar')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2 px-3 rounded-xl border border-stone-300 text-slate-600 text-xs font-semibold">Eliminar registro</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">No hay depósitos en esta categoría.</div>
            @endforelse
        </div>

        <!-- Vista escritorio en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">ID / Fecha</th>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Monto / Método</th>
                        <th class="px-5 py-3">Comprobante</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($deposits as $dep)
                        @php $base64 = $dep->proofBase64(); @endphp
                        <tr>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-[#0F172A]">#{{ $dep->id }}</span>
                                <span class="block text-xs text-slate-500">{{ $dep->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#0F172A]">{{ $dep->user?->name }}</p>
                                <p class="text-xs text-slate-500">{{ $dep->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-display font-bold text-base text-[#0F172A]">${{ number_format((float) $dep->amount, 0, ',', '.') }} COP</p>
                                <p class="text-xs text-slate-500">{{ $dep->payment_method }} · Ref: {{ $dep->transaction_hash ?: 'N/A' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if($base64)
                                    <button type="button" @click="proofSrc = @js($base64); proofModal = true"
                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold hover:bg-amber-100">
                                        Ver Comprobante
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">No disponible</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $dep->status === 'approved' ? 'bg-amber-100 text-amber-800' : ($dep->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-stone-200 text-slate-700') }}">
                                    {{ $dep->status === 'approved' ? 'Aprobado' : ($dep->status === 'rejected' ? 'Rechazado' : 'Pendiente') }}
                                </span>
                                @if($dep->admin_notes)
                                    <p class="text-[11px] text-slate-500 mt-1 max-w-xs">{{ $dep->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                @if($dep->status === 'pending')
                                    <form method="POST" action="{{ route('admin.deposits.approve', $dep) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-bold">
                                            Aprobar
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.deposits.reject', $dep) }}" class="inline"
                                          onsubmit="return window.promptReject(event, 'Rechazar depósito #{{ $dep->id }}', 'Motivo del rechazo (opcional)')">
                                        @csrf
                                        <input type="hidden" name="admin_notes" value="">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                                            Rechazar
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.deposits.destroy', $dep) }}" class="inline"
                                      onsubmit="return window.confirmAction(event, '¿Eliminar depósito?', 'Se borrará el registro #{{ $dep->id }}.', 'Eliminar')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-stone-300 text-slate-600 hover:bg-red-50 hover:text-red-700 text-xs font-semibold">
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No hay depósitos en esta categoría.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($deposits->hasPages())
            <div class="p-4 border-t border-stone-200">{{ $deposits->links() }}</div>
        @endif
    </div>

    <!-- Modal Base64 del comprobante -->
    <div x-show="proofModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/75 flex items-center justify-center p-4" @click.self="proofModal = false">
        <div class="bg-white rounded-2xl max-w-xl w-full p-4 space-y-3 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-base text-[#0F172A]">Comprobante de Recarga</h3>
                <button @click="proofModal = false" class="text-slate-500 hover:text-slate-900 font-bold">✕</button>
            </div>
            <img :src="proofSrc" alt="Comprobante" class="w-full max-h-[75vh] object-contain rounded-xl border border-stone-200">
        </div>
    </div>
</div>
@endsection
