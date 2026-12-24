@extends('layouts.admin')

@section('title', 'Gestión de Usuarios — FrutoTropicales Admin')
@section('page_title', 'Gestión de Usuarios')

@section('content')
<div class="space-y-6" x-data="{
    detailModal: false,
    loadingDetail: false,
    detail: null,
    balanceUser: null,
    passwordUser: null,
    async openDetail(userId) {
        this.detailModal = true;
        this.loadingDetail = true;
        this.detail = null;
        try {
            const res = await fetch('/admin/users/' + userId + '/details', { headers: { 'Accept': 'application/json' } });
            this.detail = await res.json();
        } finally {
            this.loadingDetail = false;
        }
    }
}">
    <!-- Buscador adaptable móvil/PC -->
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2.5 max-w-xl">
        <input type="text" name="search" value="{{ $search }}" placeholder="Buscar por nombre, correo, teléfono o código VIP..."
               class="flex-1 px-4 py-2.5 rounded-xl border border-stone-300 bg-white text-sm">
        <button type="submit" class="px-5 py-2.5 rounded-xl aurelia-btn-primary text-sm font-bold shrink-0">Buscar</button>
    </form>

    <div class="aurelia-card overflow-hidden">
        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($users as $u)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-[#0F172A] truncate">{{ $u->name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $u->email }} · {{ $u->phone }}</p>
                            <p class="text-[11px] font-mono text-amber-700 font-bold mt-0.5">{{ $u->referral_code }} · {{ $u->active_plans_count }} planes activos</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-display font-bold text-base text-[#0F172A]">${{ number_format((float) $u->balance, 0, ',', '.') }}</p>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $u->status === 'active' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700' }}">
                                {{ $u->status === 'active' ? 'Activo' : 'Bloqueado' }}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="openDetail({{ $u->id }})" class="py-2 rounded-lg bg-green-500 hover:bg-green-600 text-white text-xs font-semibold">Detalle</button>
                        <button type="button" @click="balanceUser = { id: {{ $u->id }}, name: @js($u->name) }" class="py-2 rounded-lg bg-amber-100 text-amber-900 text-xs font-semibold">Ajustar saldo</button>
                        <button type="button" @click="passwordUser = { id: {{ $u->id }}, name: @js($u->name) }" class="py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold">Cambiar clave</button>
                        <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded-lg {{ $u->status === 'active' ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }} text-xs font-semibold">
                                {{ $u->status === 'active' ? 'Bloquear' : 'Activar' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">No se encontraron usuarios.</div>
            @endforelse
        </div>

        <!-- Vista escritorio en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Código / Patrocinador</th>
                        <th class="px-5 py-3">Saldo Total</th>
                        <th class="px-5 py-3">Planes Activos</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($users as $u)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#0F172A]">{{ $u->name }}</p>
                                <p class="text-xs text-slate-500">{{ $u->email }} · {{ $u->phone }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-mono text-xs font-bold text-amber-700">{{ $u->referral_code }}</span>
                                <span class="block text-xs text-slate-500">Ref: {{ $u->sponsor?->name ?? 'Directo' }}</span>
                            </td>
                            <td class="px-5 py-4 font-display font-bold text-[#0F172A]">
                                ${{ number_format((float) $u->balance, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <span class="font-semibold">{{ $u->active_plans_count }} activos</span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $u->status === 'active' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700' }}">
                                    {{ $u->status === 'active' ? 'Activo' : 'Bloqueado' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-1">
                                <button type="button" @click="openDetail({{ $u->id }})" class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold">Detalle</button>
                                <button type="button" @click="balanceUser = { id: {{ $u->id }}, name: @js($u->name) }" class="px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-xs font-bold">Saldo</button>
                                <button type="button" @click="passwordUser = { id: {{ $u->id }}, name: @js($u->name) }" class="px-2.5 py-1.5 rounded-lg border border-stone-300 text-xs font-semibold">Clave</button>
                                <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg {{ $u->status === 'active' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-800' }} text-xs font-bold">
                                        {{ $u->status === 'active' ? 'Bloquear' : 'Activar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-4 border-t border-stone-200">{{ $users->links() }}</div>
        @endif
    </div>

    <!-- Modal Detalle Completo JSON -->
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4" @click.self="detailModal = false">
        <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[85vh] overflow-y-auto p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                <h3 class="font-display font-bold text-lg text-[#0F172A]">Detalle Contable del Cliente</h3>
                <button @click="detailModal = false" class="text-slate-500 font-bold">✕</button>
            </div>

            <div x-show="loadingDetail" class="py-10 text-center text-sm text-slate-500">Cargando información...</div>

            <template x-if="detail && !loadingDetail">
                <div class="space-y-5 text-sm">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-stone-200">
                            <span class="text-xs text-slate-500 block">Saldo Total</span>
                            <strong class="font-display text-lg text-[#0F172A]" x-text="window.formatCop(detail.balances.total)"></strong>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#FAF9F6] border border-stone-200">
                            <span class="text-xs text-slate-500 block">Recargas/Bonos (Bloqueado)</span>
                            <strong class="font-display text-lg text-slate-700" x-text="window.formatCop(detail.balances.recharge)"></strong>
                        </div>
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200">
                            <span class="text-xs text-amber-800 block">Ganancias Retirables</span>
                            <strong class="font-display text-lg text-amber-800" x-text="window.formatCop(detail.balances.withdrawable)"></strong>
                        </div>
                    </div>

                    <div>
                        <h4 class="font-display font-bold text-sm text-[#0F172A] mb-2">Planes (<span x-text="detail.plans.length"></span>)</h4>
                        <div class="space-y-1.5 text-xs">
                            <template x-for="p in detail.plans" :key="p.id">
                                <div class="p-2.5 rounded-lg bg-[#FAF9F6] flex justify-between">
                                    <span x-text="p.name + ' (' + p.status + ')'"></span>
                                    <span x-text="window.formatCop(p.earned_so_far) + ' / ' + window.formatCop(p.max_earning)"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <h4 class="font-display font-bold text-sm text-[#0F172A] mb-2">Últimas Transacciones</h4>
                        <div class="space-y-1.5 text-xs max-h-56 overflow-y-auto">
                            <template x-for="t in detail.transactions" :key="t.id">
                                <div class="p-2.5 rounded-lg border border-stone-100 flex justify-between gap-2">
                                    <div>
                                        <strong x-text="t.type"></strong> — <span class="text-slate-600" x-text="t.description"></span>
                                        <span class="block text-[10px] text-slate-400" x-text="t.created_at"></span>
                                    </div>
                                    <strong class="whitespace-nowrap" :class="t.amount >= 0 ? 'text-amber-700' : 'text-red-700'" x-text="(t.amount >= 0 ? '+' : '') + window.formatCop(t.amount)"></strong>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Modal Ajuste de Saldo -->
    <div x-show="balanceUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4" @click.self="balanceUser = null">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <h3 class="font-display font-bold text-lg text-[#0F172A]">Ajustar Saldo — <span x-text="balanceUser?.name"></span></h3>
            <form method="POST" :action="'/admin/users/' + (balanceUser?.id ?? '') + '/balance'" class="space-y-3">
                @csrf
                <select name="action" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                    <option value="credit">Sumar Saldo (Crédito Admin)</option>
                    <option value="debit">Restar Saldo (Débito Admin)</option>
                </select>
                <input type="text" name="amount" data-only-numbers inputmode="numeric" maxlength="10" required placeholder="Monto en COP (solo números)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                <input type="text" name="reason" required placeholder="Motivo del ajuste" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                <button type="submit" class="w-full py-3 rounded-xl aurelia-btn-gold text-sm font-bold">Aplicar Ajuste</button>
            </form>
        </div>
    </div>

    <!-- Modal Cambiar Contraseña -->
    <div x-show="passwordUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4" @click.self="passwordUser = null">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <h3 class="font-display font-bold text-lg text-[#0F172A]">Cambiar Contraseña — <span x-text="passwordUser?.name"></span></h3>
            <form method="POST" :action="'/admin/users/' + (passwordUser?.id ?? '') + '/password'" class="space-y-3">
                @csrf
                <input type="password" name="password" minlength="6" required placeholder="Nueva contraseña (mín. 6 caracteres)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                <button type="submit" class="w-full py-3 rounded-xl aurelia-btn-primary text-sm font-bold">Actualizar Contraseña</button>
            </form>
        </div>
    </div>
</div>
@endsection
