@extends('layouts.admin')

@section('title', 'Planes VIP — FrutoTropicales Admin')
@section('page_title', 'Gestión de Planes VIP')

@section('content')
<div class="space-y-5" x-data="{
    showCreateForm: false,
    editingPlan: null,
    editPrice: 0,
    editPct: 0,
    editDays: 0,
    editMaxReturn: 0,
    openEdit(plan) {
        this.editingPlan = plan;
        this.editPrice = Math.round(Number(plan.price) || 0);
        this.editPct = Number(plan.daily_percentage) || 0;
        this.editDays = Number(plan.duration_days) || 0;
        this.editMaxReturn = Math.round(Number(plan.max_return) || 0);
    },
    recalcEdit() {
        const daily = Math.round((Number(this.editPrice) || 0) * (Number(this.editPct) || 0) / 100);
        this.editMaxReturn = Math.round(daily * (Number(this.editDays) || 0));
    },
    get editDaily() {
        return Math.round((Number(this.editPrice) || 0) * (Number(this.editPct) || 0) / 100);
    }
}">
    <!-- Barra superior con botón para abrir formulario de crear plan -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-lg text-slate-900">Productos activos ({{ $plans->count() }})</h2>
            <p class="text-xs text-slate-500">Administra precios, porcentajes, cupos y fotos de cada fruta.</p>
        </div>
        <button type="button" @click="showCreateForm = !showCreateForm"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl aurelia-btn-gold text-sm font-semibold shrink-0">
            <span x-show="!showCreateForm">+ Crear Plan VIP</span>
            <span x-show="showCreateForm" x-cloak>Cerrar formulario</span>
        </button>
    </div>

    <!-- Crear nuevo plan con cálculo automático en vivo (plegable) -->
    <div x-show="showCreateForm" x-cloak class="aurelia-card p-5 sm:p-6" x-data="{
        price: '',
        pct: '',
        days: '30',
        maxReturn: '',
        manualMax: false,
        previewUrl: null,
        get dailyEarning() {
            return Math.round((Number(this.price) || 0) * (Number(this.pct) || 0) / 100);
        },
        get autoMaxReturn() {
            return Math.round(this.dailyEarning * (Number(this.days) || 0));
        },
        get effectiveMax() {
            return this.manualMax && this.maxReturn ? Number(this.maxReturn) : this.autoMaxReturn;
        },
        get netProfit() {
            return this.effectiveMax - (Number(this.price) || 0);
        },
        get roiPercent() {
            const p = Number(this.price) || 0;
            return p > 0 ? Math.round((this.effectiveMax / p) * 100) : 0;
        },
        syncMax() {
            if (!this.manualMax) {
                this.maxReturn = this.autoMaxReturn > 0 ? String(this.autoMaxReturn) : '';
            }
        },
        handlePreview(e) {
            const file = e.target.files?.[0];
            this.previewUrl = file ? URL.createObjectURL(file) : null;
        }
    }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-lg text-[#0F172A]">Crear Nuevo Plan VIP</h2>
                <p class="text-xs text-slate-500">Ingresa el precio, porcentaje diario y días: la ganancia diaria y el retorno total se calculan automáticamente.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.plans.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Nombre del producto</label>
                    <input type="text" name="name" required placeholder="Ej. Combo Mango VIP"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Precio ($ COP)</label>
                    <input type="text" name="price" x-model="price" @input="manualMax = false; syncMax()" required data-only-numbers inputmode="numeric" maxlength="10" placeholder="Ej. 100000"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">% Rendimiento Diario</label>
                    <input type="text" name="daily_percentage" x-model="pct" @input="manualMax = false; syncMax()" required data-only-decimal inputmode="decimal" maxlength="6" placeholder="Ej. 6"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Duración (Días)</label>
                    <input type="text" name="duration_days" x-model="days" @input="manualMax = false; syncMax()" required data-only-numbers inputmode="numeric" maxlength="4" placeholder="Ej. 30"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Retorno Total ($ COP)</label>
                    <input type="text" name="max_return" x-model="maxReturn" @input="manualMax = true" data-only-numbers inputmode="numeric" maxlength="12" placeholder="Se calcula automático"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-amber-50/50 text-sm font-bold text-amber-900">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Insignia (opcional)</label>
                    <input type="text" name="badge" list="badge-suggestions" data-only-letters maxlength="60" placeholder="Ej. Popular"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    <datalist id="badge-suggestions">
                        <option value="Inicial"></option>
                        <option value="Popular"></option>
                        <option value="Exclusivo"></option>
                        <option value="Nuevo"></option>
                        <option value="Oferta"></option>
                    </datalist>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cupos / Stock (vacío = ∞)</label>
                    <input type="text" name="stock" data-only-numbers inputmode="numeric" maxlength="6" placeholder="Ilimitado"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Descripción corta</label>
                    <input type="text" name="description" placeholder="Ej. Retorno diario estable"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
            </div>

            <!-- Resumen automático de lógica financiera en vivo -->
            <div x-show="Number(price) > 0 && Number(pct) > 0 && Number(days) > 0" x-cloak
                 class="p-4 rounded-2xl border grid grid-cols-2 sm:grid-cols-4 gap-3 text-center"
                 :class="netProfit < 0 ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-200'">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-500 block">Ganancia Diaria</span>
                    <strong class="font-display text-base text-amber-700" x-text="window.formatCop(dailyEarning)"></strong>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-500 block">Retorno Total</span>
                    <strong class="font-display text-base text-[#0F172A]" x-text="window.formatCop(effectiveMax)"></strong>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-500 block">Ganancia Neta</span>
                    <strong class="font-display text-base" :class="netProfit >= 0 ? 'text-emerald-700' : 'text-red-700'"
                            x-text="(netProfit >= 0 ? '+' : '') + window.formatCop(netProfit)"></strong>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-500 block">Retorno (ROI)</span>
                    <strong class="font-display text-base" :class="roiPercent >= 100 ? 'text-[#0F172A]' : 'text-red-700'" x-text="roiPercent + '%'"></strong>
                </div>
            </div>

            <!-- Subida de imagen con vista previa -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <div class="flex-1">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Imagen del producto (JPG/PNG/WEBP máx. 5MB)</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" @change="handlePreview($event)"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#0F172A] file:text-white file:font-semibold">
                </div>
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Vista previa" class="w-20 h-20 rounded-xl object-cover border border-stone-300 shadow-sm shrink-0">
                </template>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <div class="flex items-center gap-5 text-xs font-semibold text-slate-600">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="status" value="1" checked> Activo</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="show_on_home" value="1" checked> Mostrar en Inicio</label>
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl aurelia-btn-gold text-sm font-bold">Crear Plan VIP</button>
            </div>
        </form>
    </div>

    <!-- Listado de planes -->
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($plans as $plan)
            <div class="aurelia-card overflow-hidden flex flex-col">
                <div class="relative aspect-[16/9] bg-stone-100 overflow-hidden">
                    <img src="{{ $plan->imageUrl() }}" alt="{{ $plan->name }}" class="w-full h-full object-cover">
                    <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase shadow {{ $plan->status ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-slate-600' }}">
                        {{ $plan->status ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>
                <div class="p-5 space-y-4 flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#0F172A]">{{ $plan->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $plan->description }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-[#FAF9F6] p-3.5 rounded-xl border border-stone-200">
                        <div><span class="text-slate-400 block">Precio</span><strong class="text-[#0F172A]">${{ number_format((float) $plan->price, 0, ',', '.') }}</strong></div>
                        <div><span class="text-slate-400 block">Diario</span><strong class="text-amber-700">{{ $plan->daily_percentage }}% (${{ number_format($plan->dailyEarningAmount(), 0, ',', '.') }})</strong></div>
                        <div><span class="text-slate-400 block">Duración / Tope</span><strong>{{ $plan->duration_days }}d / ${{ number_format((float) $plan->max_return, 0, ',', '.') }}</strong></div>
                        <div><span class="text-slate-400 block">Stock / Ventas</span><strong>{{ $plan->stock === null ? '∞' : $plan->stock }} / {{ $plan->user_plans_count }}</strong></div>
                    </div>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                        <button type="button" @click="openEdit({{ $plan->toJson() }})"
                                class="py-2 sm:py-1.5 px-3 rounded-xl sm:rounded-lg bg-[#0F172A] text-white text-xs font-bold text-center">Editar</button>
                        <form method="POST" action="{{ route('admin.plans.toggle-status', $plan) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 sm:py-1.5 px-3 rounded-xl sm:rounded-lg border border-stone-300 text-xs font-semibold hover:bg-stone-100">
                                {{ $plan->status ? 'Pausar' : 'Activar' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.plans.toggle-home', $plan) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 sm:py-1.5 px-3 rounded-xl sm:rounded-lg border border-stone-300 text-xs font-semibold hover:bg-stone-100">
                                {{ $plan->show_on_home ? 'Ocultar Inicio' : 'Mostrar Inicio' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}"
                              onsubmit="return window.confirmAction(event, '¿Eliminar plan?', 'Se eliminará {{ $plan->name }} del catálogo.', 'Eliminar')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2 sm:py-1.5 px-3 rounded-xl sm:rounded-lg bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100">Eliminar</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal editar plan con recálculo automático -->
    <div x-show="editingPlan" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4" @click.self="editingPlan = null">
        <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-[#0F172A]">Editar Plan VIP</h3>
                <button @click="editingPlan = null" class="text-slate-500 font-bold">✕</button>
            </div>
            <form method="POST" :action="'/admin/plans/' + (editingPlan?.id ?? '')" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nombre</label>
                    <input type="text" name="name" :value="editingPlan?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Precio COP</label>
                        <input type="text" name="price" x-model="editPrice" @input="recalcEdit()" required data-only-numbers inputmode="numeric" maxlength="10" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">% Diario</label>
                        <input type="text" name="daily_percentage" x-model="editPct" @input="recalcEdit()" required data-only-decimal inputmode="decimal" maxlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Duración (Días)</label>
                        <input type="text" name="duration_days" x-model="editDays" @input="recalcEdit()" required data-only-numbers inputmode="numeric" maxlength="4" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Retorno Máx COP</label>
                        <input type="text" name="max_return" x-model="editMaxReturn" data-only-numbers inputmode="numeric" maxlength="12" class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-amber-50/50 text-sm font-bold">
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between text-xs">
                    <span>Diario calculado: <strong class="text-amber-700" x-text="window.formatCop(editDaily)"></strong></span>
                    <span>Retorno: <strong class="text-[#0F172A]" x-text="window.formatCop(editMaxReturn)"></strong></span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Insignia</label>
                        <input type="text" name="badge" :value="editingPlan?.badge" data-only-letters maxlength="60" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Stock (vacío = ∞)</label>
                        <input type="text" name="stock" :value="editingPlan?.stock" data-only-numbers inputmode="numeric" maxlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Descripción</label>
                    <input type="text" name="description" :value="editingPlan?.description" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Cambiar imagen del producto (opcional)</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#0F172A] file:text-white">
                </div>
                <div class="flex items-center gap-5 text-xs font-semibold">
                    <label><input type="checkbox" name="status" value="1" :checked="editingPlan?.status"> Activo</label>
                    <label><input type="checkbox" name="show_on_home" value="1" :checked="editingPlan?.show_on_home"> Mostrar en Inicio</label>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl aurelia-btn-primary text-sm font-bold">Guardar Cambios</button>
            </form>
        </div>
    </div>
</div>
@endsection
