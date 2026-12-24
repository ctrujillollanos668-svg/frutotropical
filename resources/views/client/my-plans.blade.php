@extends('layouts.client')

@section('title', 'Mis Planes — FrutoTropicales')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-[0.2em] text-amber-700 font-bold">Rendimientos Diarios</span>
            <h1 class="font-display font-extrabold text-3xl text-[#0F172A] mt-1">Mis Membresías VIP</h1>
            <p class="text-sm text-slate-500 mt-1">Reclama tus ganancias cada 24 horas exactas. Cada reclamo pasa directamente a tu saldo retirable.</p>
        </div>
        <a href="{{ route('plans.index') }}" class="aurelia-btn-gold px-5 py-2.5 rounded-xl text-sm font-bold self-start sm:self-auto">
            + Adquirir Nuevo Plan
        </a>
    </div>

    <div class="grid md:grid-cols-2 gap-6">
        @forelse($userPlans as $up)
            <div class="aurelia-card p-6 flex flex-col justify-between"
                 x-data="{
                    seconds: {{ $up->secondsUntilNextClaim() }},
                    status: @js($up->status),
                    earned: {{ (float) $up->earned_so_far }},
                    maxEarning: {{ (float) $up->max_earning }},
                    progress: {{ $up->progressPercentage() }},
                    loading: false,
                    init() {
                        setInterval(() => {
                            if (this.seconds > 0 && this.status === 'active') {
                                this.seconds--;
                            }
                        }, 1000);
                    },
                    formatTimer() {
                        const h = String(Math.floor(this.seconds / 3600)).padStart(2, '0');
                        const m = String(Math.floor((this.seconds % 3600) / 60)).padStart(2, '0');
                        const s = String(this.seconds % 60).padStart(2, '0');
                        return `${h}:${m}:${s}`;
                    },
                    async claim() {
                        if (this.loading || this.seconds > 0 || this.status !== 'active') return;
                        this.loading = true;
                        try {
                            const res = await fetch(@js(route('plans.claim', $up)), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json'
                                }
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                Swal.fire({ icon: 'error', title: 'No disponible', text: data.message || 'Intenta más tarde.', confirmButtonColor: '#0F172A' });
                            } else {
                                this.earned = data.earned_so_far;
                                this.progress = data.progress;
                                this.status = data.status;
                                this.seconds = data.seconds_until_next;
                                Swal.fire({ icon: 'success', title: '¡Reclamo acreditado!', text: data.message, confirmButtonColor: '#0F172A' });
                            }
                        } catch (e) {
                            Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo procesar tu reclamo.', confirmButtonColor: '#0F172A' });
                        } finally {
                            this.loading = false;
                        }
                    }
                 }">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $up->plan ? $up->plan->imageUrl() : asset('images/frutotropicales.jpg') }}"
                                 alt="{{ $up->plan?->name ?? 'Plan VIP' }}"
                                 class="w-12 h-12 rounded-xl object-cover border border-stone-200 shrink-0">
                            <div class="min-w-0">
                                <h2 class="font-display font-bold text-lg sm:text-xl text-[#0F172A] truncate">{{ $up->plan?->name ?? 'Plan VIP' }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Activado el {{ $up->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase"
                              :class="status === 'active' ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-slate-700'"
                              x-text="status === 'active' ? 'Activo' : 'Completado'"></span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-3 mt-4 sm:mt-5 p-3 sm:p-4 rounded-2xl bg-[#FAF9F6] border border-stone-200/80 text-center">
                        <div class="min-w-0">
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Invertido</span>
                            <span class="font-display font-bold text-xs sm:text-sm text-[#0F172A] break-all">${{ number_format((float) $up->invested_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Diario</span>
                            <span class="font-display font-bold text-xs sm:text-sm text-amber-700 break-all">${{ number_format((float) $up->daily_earning, 0, ',', '.') }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Tope</span>
                            <span class="font-display font-bold text-xs sm:text-sm text-[#0F172A] break-all">${{ number_format((float) $up->max_earning, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs font-semibold mb-1.5">
                            <span class="text-slate-600">Acumulado: <strong class="text-[#0F172A]" x-text="window.formatCop(earned)"></strong></span>
                            <span class="text-amber-700" x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-stone-200 overflow-hidden">
                            <div class="h-full rounded-full bg-amber-500 transition-all duration-500" :style="`width: ${progress}%`"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-6">
                    <template x-if="status === 'completed'">
                        <div class="w-full py-3 rounded-xl bg-stone-100 text-slate-600 text-center text-sm font-bold">
                            Ciclo completado al 100%
                        </div>
                    </template>
                    <template x-if="status === 'active' && seconds === 0">
                        <button @click="claim()" :disabled="loading"
                                class="w-full py-3 rounded-xl aurelia-btn-gold text-sm font-bold shadow-md disabled:opacity-60">
                            <span x-show="!loading">Reclamar ${{ number_format((float) $up->daily_earning, 0, ',', '.') }} COP Ahora</span>
                            <span x-show="loading">Procesando reclamo...</span>
                        </button>
                    </template>
                    <template x-if="status === 'active' && seconds > 0">
                        <div class="w-full py-3 rounded-xl bg-[#0F172A] text-white text-center text-sm font-semibold flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Próximo reclamo en</span>
                            <span class="font-mono font-bold text-amber-300" x-text="formatTimer()"></span>
                        </div>
                    </template>
                </div>
            </div>
        @empty
            <div class="col-span-full aurelia-card p-10 text-center">
                <p class="font-display font-bold text-lg text-[#0F172A]">No tienes planes adquiridos</p>
                <p class="text-sm text-slate-500 mt-1">Explora nuestro catálogo y activa tu primera membresía VIP.</p>
                <a href="{{ route('plans.index') }}" class="inline-block mt-4 aurelia-btn-primary px-6 py-2.5 rounded-xl text-sm font-bold">
                    Explorar Planes VIP
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection
