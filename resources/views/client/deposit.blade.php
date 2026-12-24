@extends('layouts.client')

@section('title', 'Recargar Saldo — FrutoTropicales')

@section('content')
<div class="space-y-7" x-data="{ selectedMethod: @js($paymentMethods->first() ? (strtolower($paymentMethods->first()->type) === 'bancolombia' ? 'Bancolombia' : 'Nequi') : '') }">
    <div>
        <span class="text-xs uppercase tracking-[0.2em] text-amber-700 font-bold">Billetera de Recargas</span>
        <h1 class="font-display font-extrabold text-3xl text-[#0F172A] mt-1">Recargar Saldo en COP</h1>
        <p class="text-sm text-slate-500 mt-1">Escanea el código QR oficial de Nequi o Bancolombia, realiza tu transferencia y adjunta la referencia junto con el comprobante.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Métodos de pago activos (Solo QR + nombre abajo: Nequi / Bancolombia) -->
        <div class="lg:col-span-7 space-y-4">
            <h2 class="font-display font-bold text-lg text-[#0F172A]">1. Escanea el código QR</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                @forelse($paymentMethods as $method)
                    @php
                        $bankLabel = strtolower($method->type) === 'bancolombia' ? 'Bancolombia' : 'Nequi';
                        $holderName = $method->account_holder ?: ($method->name !== $bankLabel ? $method->name : null);
                    @endphp
                    <div @click="selectedMethod = @js($bankLabel)"
                         :class="selectedMethod === @js($bankLabel) ? 'ring-2 ring-amber-500 border-amber-500 shadow-md' : 'border-stone-200'"
                         class="aurelia-card p-3.5 sm:p-5 cursor-pointer transition flex flex-col items-center justify-between text-center gap-2.5">
                        <div class="w-full aspect-square max-w-[200px] rounded-2xl bg-slate-50 border border-stone-200 flex items-center justify-center overflow-hidden p-2">
                            @if($method->qr_image)
                                <img src="{{ route('payment-methods.qr', $method) }}" alt="QR {{ $bankLabel }}"
                                     class="w-full h-full object-contain">
                            @else
                                <span class="text-xs text-slate-400 px-2">QR pendiente por subir</span>
                            @endif
                        </div>

                        <div class="w-full space-y-1">
                            <span class="block w-full py-1.5 px-3 rounded-xl font-display font-bold text-sm sm:text-base transition"
                                  :class="selectedMethod === @js($bankLabel) ? 'bg-[#0F172A] text-amber-300' : 'bg-stone-100 text-[#0F172A]'">
                                {{ $bankLabel }}
                            </span>
                            @if($holderName)
                                <p class="text-[11px] sm:text-xs text-slate-600 font-semibold truncate">
                                    Titular: <span class="text-[#0F172A]">{{ $holderName }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 aurelia-card p-8 text-center text-sm text-slate-500">
                        No hay códigos QR disponibles en este momento.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Formulario de recarga con validación inline -->
        <div class="lg:col-span-5" x-data="{
            amount: @js(old('amount', '')),
            refHash: @js(old('transaction_hash', '')),
            hasFile: false,
            submitted: false,
            minDep: {{ $minDeposit }},
            get amountNum() { return Number(String(this.amount || '').replace(/\D/g, '')) || 0; },
            get amountError() {
                if (!this.submitted && this.amountNum === 0) return '';
                if (this.amountNum === 0) return 'Ingresa el monto de tu recarga.';
                if (this.amountNum < this.minDep) return 'El monto mínimo de recarga es $' + this.minDep.toLocaleString('es-CO') + ' COP.';
                return '';
            },
            get refError() {
                if (!this.submitted) return '';
                return this.refHash.trim().length < 3 ? 'Ingresa el número de referencia de la transferencia.' : '';
            },
            get fileError() {
                if (!this.submitted) return '';
                return !this.hasFile ? 'Debes adjuntar la foto del comprobante.' : '';
            },
            validateDeposit(e) {
                this.submitted = true;
                if (this.amountError || this.refError || this.fileError) {
                    e.preventDefault();
                }
            }
        }">
            <div class="aurelia-card p-6 sticky top-24">
                <h2 class="font-display font-bold text-lg text-[#0F172A]">2. Reporta tu transferencia</h2>
                <p class="text-xs text-slate-500 mt-1">Monto mínimo: <strong>${{ number_format($minDeposit, 0, ',', '.') }} COP</strong></p>

                <form method="POST" action="{{ route('deposit.store') }}" enctype="multipart/form-data" novalidate @submit="validateDeposit($event)" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Método utilizado</label>
                        <select name="payment_method" x-model="selectedMethod" required
                                class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-[#FAF9F6] text-sm font-semibold">
                            @foreach($paymentMethods as $method)
                                @php $bankLabel = strtolower($method->type) === 'bancolombia' ? 'Bancolombia' : 'Nequi'; @endphp
                                <option value="{{ $bankLabel }}">{{ $bankLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Monto recargado ($ COP)</label>
                        <input type="text" name="amount" x-model="amount" data-only-numbers inputmode="numeric" maxlength="10" required
                               placeholder="Ej. 50000"
                               :class="amountError ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm font-semibold">
                        <p x-show="amountError" x-cloak x-text="amountError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                        @error('amount') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Referencia / Hash</label>
                        <input type="text" name="transaction_hash" x-model="refHash" data-alphanumeric maxlength="60" required
                               placeholder="Ej. M12345678"
                               :class="refError ? 'border-red-500 bg-red-50/40' : 'border-stone-300 bg-[#FAF9F6]'"
                               class="w-full px-4 py-3 rounded-xl border focus:bg-white focus:border-amber-500 outline-none text-sm">
                        <p x-show="refError" x-cloak x-text="refError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                        @error('transaction_hash') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Comprobante de pago (JPG/PNG/WEBP)</label>
                        <input type="file" name="proof_image" accept=".jpg,.jpeg,.png,.webp" required @change="hasFile = $event.target.files.length > 0"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-[#0F172A] file:text-white file:font-semibold hover:file:bg-slate-800">
                        <p x-show="fileError" x-cloak x-text="fileError" class="mt-1.5 text-xs font-semibold text-red-600"></p>
                        @error('proof_image') <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl aurelia-btn-gold text-sm font-bold shadow-md">
                        Enviar Comprobante de Recarga
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de recargas -->
    <div class="aurelia-card overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-stone-200">
            <h2 class="font-display font-bold text-lg text-[#0F172A]">Historial de Recargas</h2>
        </div>

        <!-- Vista móvil en tarjetas -->
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($deposits as $dep)
                <div class="p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display font-bold text-base text-[#0F172A]">${{ number_format((float) $dep->amount, 0, ',', '.') }} COP</span>
                        @if($dep->status === 'approved')
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Aprobada</span>
                        @elseif($dep->status === 'rejected')
                            <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[11px] font-bold">Rechazada</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-stone-200 text-slate-700 text-[11px] font-bold">Pendiente</span>
                        @endif
                    </div>
                    <div class="flex justify-between text-xs text-slate-500">
                        <span class="font-semibold text-slate-700">{{ $dep->payment_method }}</span>
                        <span>{{ $dep->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($dep->transaction_hash || $dep->admin_notes)
                        <p class="text-[11px] text-slate-500">
                            @if($dep->transaction_hash) Ref: <span class="font-mono">{{ $dep->transaction_hash }}</span> @endif
                            @if($dep->admin_notes) · {{ $dep->admin_notes }} @endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aún no has realizado recargas.</div>
            @endforelse
        </div>

        <!-- Vista escritorio en tabla -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">Fecha</th>
                        <th class="px-5 py-3">Método</th>
                        <th class="px-5 py-3">Monto</th>
                        <th class="px-5 py-3">Referencia</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3">Nota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($deposits as $dep)
                        <tr>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $dep->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $dep->payment_method }}</td>
                            <td class="px-5 py-3.5 font-display font-bold text-[#0F172A]">${{ number_format((float) $dep->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $dep->transaction_hash ?: '—' }}</td>
                            <td class="px-5 py-3.5">
                                @if($dep->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Aprobada</span>
                                @elseif($dep->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-bold">Rechazada</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-stone-200 text-slate-700 text-xs font-bold">Pendiente</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $dep->admin_notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Aún no has realizado recargas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($deposits->hasPages())
            <div class="p-4 border-t border-stone-200">{{ $deposits->links() }}</div>
        @endif
    </div>
</div>
@endsection
