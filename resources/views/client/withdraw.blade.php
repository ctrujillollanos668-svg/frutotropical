@extends('layouts.client')

@section('title', 'Retirar Ganancias — FrutoTropicales')

@section('content')
<div class="space-y-7" x-data="{ amount: {{ old('amount', 0) }}, feeRate: {{ $feeRate / 100 }}, method: @js(old('payment_method', 'Nequi')) }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Retirar</h1>
            <p class="text-sm text-slate-600 mt-1">Horario: <strong>8:00 AM – 12:00 PM</strong> y <strong>2:00 PM – 6:00 PM</strong></p>
        </div>
        <span class="px-4 py-1.5 rounded-full text-xs font-bold self-start sm:self-auto {{ $isWindowOpen ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-red-100 text-red-700 border border-red-200' }}">
            {{ $isWindowOpen ? '● Retiros disponibles' : '● Fuera de horario' }}
        </span>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Resumen -->
        <div class="lg:col-span-5 space-y-4">
            <div class="aurelia-card p-6 bg-white">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Disponible para retirar</span>
                <p class="font-display font-extrabold text-3xl text-[#0F172A] mt-1"><span data-live-withdrawable>${{ number_format($withdrawableBalance, 0, ',', '.') }}</span> <span class="text-sm text-slate-400">COP</span></p>
                <p class="text-xs text-slate-500 mt-2">Saldo para planes: <strong data-live-recharge class="text-slate-700">${{ number_format($rechargeBalance, 0, ',', '.') }} COP</strong></p>
            </div>

            <div class="aurelia-card p-5 space-y-3 text-sm">
                <h2 class="font-display font-bold text-base text-[#0F172A]">Información de retiros</h2>
                <div class="flex items-center justify-between py-2 border-b border-stone-100">
                    <span class="text-slate-600">Estado de cuenta</span>
                    <span class="font-bold {{ $isActivated ? 'text-amber-700' : 'text-red-600' }}">
                        {{ $isActivated ? 'Activa' : 'Falta recarga de $'.number_format(max(0, $minActivation - $totalRealDeposits), 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-stone-100">
                    <span class="text-slate-600">Mínimo para retirar</span>
                    <span class="font-bold text-[#0F172A]">${{ number_format($minWithdrawal, 0, ',', '.') }} COP</span>
                </div>
                <div class="flex items-center justify-between py-2">
                    <span class="text-slate-600">Comisión</span>
                    <span class="font-bold text-[#0F172A]">{{ $feeRate }}%</span>
                </div>
            </div>
        </div>

        <!-- Formulario de retiro con validación inline -->
        <div class="lg:col-span-7" x-data="{
            holder: @js(old('account_holder_name', $user->name)),
            wallet: @js(old('wallet_or_account', $user->phone)),
            submitted: false,
            minWdr: {{ $minWithdrawal }},
            maxWdr: {{ (float) $withdrawableBalance }},
            isActivated: {{ $isActivated ? 'true' : 'false' }},
            isWindowOpen: {{ $isWindowOpen ? 'true' : 'false' }},
            get amountNum() { return Number(String(amount || '').replace(/\D/g, '')) || 0; },
            get amountError() {
                if (!this.submitted && this.amountNum === 0) return '';
                if (this.amountNum === 0) return 'Ingresa el monto que deseas retirar.';
                if (this.amountNum < this.minWdr) return 'El monto mínimo para retirar es $' + this.minWdr.toLocaleString('es-CO') + ' COP.';
                if (this.amountNum > this.maxWdr) return 'Supera tu saldo disponible para retirar ($' + Math.floor(this.maxWdr).toLocaleString('es-CO') + ' COP).';
                return '';
            },
            get holderError() {
                if (!this.submitted) return '';
                return this.holder.trim().length < 3 ? 'Ingresa el nombre completo del titular.' : '';
            },
            get walletError() {
                const digits = String(this.wallet || '').replace(/\D/g, '');
                if (!this.submitted && digits.length === 0) return '';
                if (method === 'Nequi' && digits.length !== 10) return 'El número de Nequi debe tener exactamente 10 dígitos.';
                if (method === 'Bancolombia' && (digits.length < 6 || digits.length > 20)) return 'Ingresa un número de cuenta Bancolombia válido (6 a 20 dígitos).';
                return '';
            },
            get generalError() {
                if (!this.submitted) return '';
                if (!this.isWindowOpen) return 'Los retiros solo están habilitados de 8:00 AM a 12:00 PM y de 2:00 PM a 6:00 PM.';
                if (!this.isActivated) return 'Debes tener al menos $15.000 COP en recargas aprobadas para retirar.';
                return '';
            },
            validateAndSubmit(e) {
                this.submitted = true;
                if (this.amountError || this.holderError || this.walletError || this.generalError) {
                    e.preventDefault();
                }
            }
        }">
            <div class="aurelia-card p-6 sm:p-7">
                <h2 class="font-display font-bold text-lg text-[#0F172A]">Datos para transferencia</h2>
                <form method="POST" action="{{ route('withdraw.store') }}" novalidate @submit="validateAndSubmit($event)" class="mt-5 space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Método de pago</label>
                            <select name="payment_method" x-model="method" required class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-[#FAF9F6] text-sm font-semibold">
                                <option value="Nequi">Nequi</option>
                                <option value="Bancolombia">Bancolombia</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Monto a retirar ($ COP)</label>
                            <input type="text" name="amount" x-model="amount" data-only-numbers inputmode="numeric" maxlength="10" required
                                   placeholder="Ej. 25000"
                                   :class="amountError ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                                   class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm font-bold">
                            <p x-show="amountError" x-cloak x-text="amountError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                            @error('amount') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nombre del titular</label>
                            <input type="text" name="account_holder_name" x-model="holder" required data-only-letters maxlength="120"
                                   placeholder="Nombre completo"
                                   :class="holderError ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                                   class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                            <p x-show="holderError" x-cloak x-text="holderError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                            @error('account_holder_name') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                   x-text="method === 'Nequi' ? 'Celular Nequi' : 'Número de cuenta Bancolombia'"></label>
                            <input type="text" name="wallet_or_account" x-model="wallet" required
                                   :maxlength="method === 'Nequi' ? 10 : 20"
                                   inputmode="numeric"
                                   @input="$el.value = $el.value.replace(/\D/g, '').slice(0, method === 'Nequi' ? 10 : 20); wallet = $el.value;"
                                   placeholder="Número de cuenta o celular"
                                   :class="walletError ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                                   class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                            <p x-show="walletError" x-cloak x-text="walletError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                            @error('wallet_or_account') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Cálculo en vivo de comisión 8% -->
                    <div class="p-3 sm:p-4 rounded-xl bg-amber-50 border border-amber-200/80 grid grid-cols-3 gap-2 sm:gap-3 text-center text-[11px] sm:text-xs">
                        <div class="min-w-0">
                            <span class="text-amber-800 block truncate">Solicitado</span>
                            <strong class="font-display text-xs sm:text-sm text-[#0F172A] break-all" x-text="window.formatCop(amountNum)"></strong>
                        </div>
                        <div class="min-w-0">
                            <span class="text-amber-800 block truncate">Comisión ({{ $feeRate }}%)</span>
                            <strong class="font-display text-xs sm:text-sm text-red-700 break-all" x-text="window.formatCop(amountNum * feeRate)"></strong>
                        </div>
                        <div class="min-w-0">
                            <span class="text-amber-800 block truncate">Neto</span>
                            <strong class="font-display text-xs sm:text-sm text-amber-800 break-all" x-text="window.formatCop(amountNum * (1 - feeRate))"></strong>
                        </div>
                    </div>

                    <p x-show="generalError" x-cloak x-text="generalError" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700"></p>

                    <button type="submit" class="w-full py-3.5 rounded-xl aurelia-btn-primary text-sm font-bold shadow-md">
                        Confirmar retiro
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de retiros -->
    <div class="aurelia-card overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-stone-200">
            <h2 class="font-display font-bold text-lg text-[#0F172A]">Historial de Retiros</h2>
        </div>

        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($withdrawals as $w)
                <div class="p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display font-bold text-base text-amber-700">${{ number_format((float) $w->net_amount, 0, ',', '.') }} neto</span>
                        @if($w->status === 'approved')
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Pagado</span>
                        @elseif($w->status === 'rejected')
                            <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[11px] font-bold">Reembolsado</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-stone-200 text-slate-700 text-[11px] font-bold">Pendiente</span>
                        @endif
                    </div>
                    <p class="text-xs font-semibold text-[#0F172A]">{{ $w->payment_method ?: 'Cuenta' }} · {{ $w->account_holder_name }}</p>
                    <div class="flex justify-between text-[11px] text-slate-500">
                        <span class="font-mono">{{ $w->wallet_or_account }}</span>
                        <span>{{ $w->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400">Bruto: ${{ number_format((float) $w->amount, 0, ',', '.') }} · Fee: ${{ number_format((float) $w->fee, 0, ',', '.') }}</p>
                    @if($w->admin_notes)
                        <p class="text-[11px] text-slate-500">{{ $w->admin_notes }}</p>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aún no has realizado solicitudes de retiro.</div>
            @endforelse
        </div>

        <!-- Vista escritorio en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">Fecha</th>
                        <th class="px-5 py-3">Destino</th>
                        <th class="px-5 py-3">Bruto</th>
                        <th class="px-5 py-3">Comisión</th>
                        <th class="px-5 py-3">Neto</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3">Nota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($withdrawals as $w)
                        <tr>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $w->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#0F172A]">{{ $w->payment_method ?: 'Cuenta' }} · {{ $w->account_holder_name }}</p>
                                <p class="text-xs font-mono text-slate-500">{{ $w->wallet_or_account }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold">${{ number_format((float) $w->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-slate-500">${{ number_format((float) $w->fee, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 font-display font-bold text-amber-700">${{ number_format((float) $w->net_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5">
                                @if($w->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Pagado</span>
                                @elseif($w->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-bold">Rechazado (Reembolsado)</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-stone-200 text-slate-700 text-xs font-bold">Pendiente</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $w->admin_notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">Aún no has realizado solicitudes de retiro.</td></tr>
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
