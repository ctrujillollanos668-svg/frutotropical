@extends('layouts.admin')

@section('title', 'Métodos de Pago y QR — FrutoTropicales Admin')
@section('page_title', 'Métodos de Pago y QR')

@section('content')
<div class="space-y-6" x-data="{ createModal: false, editingMethod: null }">
    <!-- Barra superior con botón para abrir el formulario -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-lg text-[#0F172A]">Códigos QR Activos (Nequi / Bancolombia)</h2>
            <p class="text-xs text-slate-500">El cliente verá únicamente la imagen del QR y debajo el nombre (Nequi o Bancolombia).</p>
        </div>
        <button type="button" @click="createModal = true"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl aurelia-btn-gold text-sm font-bold shadow-md shrink-0">
            + Agregar Método de Pago
        </button>
    </div>

    <!-- Modal Crear / Configurar QR -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" @click.self="createModal = false">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-[#0F172A]">Agregar Método de Pago</h3>
                <button type="button" @click="createModal = false" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 font-bold">✕</button>
            </div>
            <form method="POST" action="{{ route('admin.payment-methods.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Banco / Billetera</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                        <option value="nequi">Nequi</option>
                        <option value="bancolombia">Bancolombia</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nombre del titular de la cuenta (solo letras)</label>
                    <input type="text" name="account_holder" required data-only-letters maxlength="120" placeholder="Ej. Andrés Pérez" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Imagen del Código QR</label>
                    <input type="file" name="qr_image" accept=".jpg,.jpeg,.png,.webp" required class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#0F172A] file:text-white file:font-semibold">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl aurelia-btn-gold text-sm font-bold">Guardar QR</button>
            </form>
        </div>
    </div>

    <!-- Lista de métodos -->
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($methods as $m)
            <div class="aurelia-card p-5 space-y-4">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-display font-bold text-base text-[#0F172A]">{{ strtolower($m->type) === 'bancolombia' ? 'Bancolombia' : 'Nequi' }}</h3>
                        <span class="text-xs text-slate-600 font-semibold">Titular: {{ $m->account_holder ?: $m->name }}</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $m->status ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-slate-600' }}">
                        {{ $m->status ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>

                @if($m->qr_image)
                    <div class="p-3 rounded-xl bg-[#FAF9F6] border border-stone-200 flex justify-center">
                        <img src="{{ route('payment-methods.qr', $m) }}" alt="QR {{ $m->name }}" class="w-40 h-40 object-contain rounded-xl">
                    </div>
                @endif

                <div class="grid grid-cols-3 gap-2">
                    <button type="button" @click="editingMethod = {{ $m->toJson() }}" class="py-2 rounded-xl bg-[#0F172A] text-white text-xs font-bold">Editar</button>
                    <form method="POST" action="{{ route('admin.payment-methods.toggle-status', $m) }}">
                        @csrf
                        <button type="submit" class="w-full py-2 rounded-xl border border-stone-300 text-xs font-semibold">{{ $m->status ? 'Pausar' : 'Activar' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payment-methods.destroy', $m) }}"
                          onsubmit="return window.confirmAction(event, '¿Eliminar método?', 'Se eliminará {{ $m->name }}.', 'Eliminar')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 rounded-xl bg-red-50 text-red-700 text-xs font-bold">Eliminar</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal editar método -->
    <div x-show="editingMethod" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4" @click.self="editingMethod = null">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <h3 class="font-display font-bold text-lg text-[#0F172A]">Editar Método de Pago</h3>
            <form method="POST" :action="'/admin/payment-methods/' + (editingMethod?.id ?? '')" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Banco / Billetera</label>
                    <select name="type" :value="editingMethod?.type" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                        <option value="nequi">Nequi</option>
                        <option value="bancolombia">Bancolombia</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nombre del titular de la cuenta (solo letras)</label>
                    <input type="text" name="account_holder" :value="editingMethod?.account_holder || editingMethod?.name" required data-only-letters maxlength="120" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Cambiar imagen QR (opcional)</label>
                    <input type="file" name="qr_image" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#0F172A] file:text-white">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl aurelia-btn-primary text-sm font-bold">Actualizar Método</button>
            </form>
        </div>
    </div>
</div>
@endsection
