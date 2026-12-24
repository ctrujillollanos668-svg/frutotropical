@extends('layouts.client')

@section('title', 'Mi Red — FrutoTropicales')

@section('content')
<div class="space-y-6">
    <!-- Tarjeta compacta de referidos -->
    @php
        $waMessage = urlencode("¡Hola! Te invito a registrarte en FrutoTropicales usando mi enlace oficial: {$referralLink}");
        $waUrl = "https://wa.me/?text={$waMessage}";
    @endphp
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1 class="font-display font-bold text-lg text-[#0F172A] leading-tight">Invita y gana 10%</h1>
                <p class="text-xs text-slate-500">Por cada plan que compren tus invitados.</p>
            </div>
            <button type="button" onclick="window.copyToClipboard(@js($user->referral_code), 'Código copiado')"
                    class="font-mono font-bold text-xs text-[#0F172A] px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 transition shrink-0">
                {{ $user->referral_code }}
            </button>
        </div>

        <div class="grid grid-cols-2 gap-2 text-center">
            <div class="py-1.5 px-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Invitados</span>
                <strong class="font-display text-base text-[#0F172A]">{{ $level1->count() }}</strong>
            </div>
            <div class="py-1.5 px-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Ganado</span>
                <strong class="font-display text-base text-[#0F172A]">${{ number_format($totalL1Commissions, 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
               class="py-2 px-3 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white text-xs font-bold text-center transition flex items-center justify-center gap-1.5">
                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.33-1.66a11.86 11.86 0 005.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42zM12.07 21.8h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.76.99 1-3.66-.24-.38a9.86 9.86 0 01-1.51-5.26c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 012.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
                <span>WhatsApp</span>
            </a>
            <button type="button" onclick="window.copyToClipboard(@js($referralLink), 'Enlace copiado')"
                    class="py-2 px-3 rounded-xl bg-green-500 hover:bg-green-600 text-white text-xs font-bold transition">
                Copiar enlace
            </button>
        </div>
    </div>

    <!-- Mis Referidos Directos (10%) -->
    <div class="aurelia-card overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-stone-200 flex items-center justify-between">
            <div>
                <h2 class="font-display font-bold text-lg text-[#0F172A]">Mis Referidos</h2>
                <p class="text-xs text-slate-500">Total ganado en comisiones: <strong class="text-amber-700">${{ number_format($totalL1Commissions, 0, ',', '.') }} COP</strong></p>
            </div>
        </div>
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($level1 as $ref)
                <div class="p-4 space-y-1.5">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <p class="font-semibold text-sm text-[#0F172A]">{{ $ref->name }}</p>
                            <p class="text-xs text-slate-500">{{ $ref->email }}</p>
                        </div>
                        <span class="font-display font-bold text-sm text-amber-700">+${{ number_format($ref->commission_generated, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-500 pt-1">
                        <span>Planes activos: <strong>{{ $ref->active_plans_count }}</strong></span>
                        <span>Invertido: <strong>${{ number_format((float) ($ref->total_invested ?? 0), 0, ',', '.') }}</strong></span>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aún no tienes invitados. ¡Comparte tu enlace!</div>
            @endforelse
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF9F6] text-xs uppercase text-slate-500 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3">Invitado</th>
                        <th class="px-5 py-3">Planes Activos</th>
                        <th class="px-5 py-3">Inversión Total</th>
                        <th class="px-5 py-3">Comisión Generada</th>
                        <th class="px-5 py-3">Registro</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($level1 as $ref)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#0F172A]">{{ $ref->name }}</p>
                                <p class="text-xs text-slate-500">{{ $ref->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold">{{ $ref->active_plans_count }}</td>
                            <td class="px-5 py-3.5 font-semibold">${{ number_format((float) ($ref->total_invested ?? 0), 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 font-display font-bold text-amber-700">${{ number_format($ref->commission_generated, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $ref->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Aún no tienes invitados. ¡Comparte tu enlace!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
