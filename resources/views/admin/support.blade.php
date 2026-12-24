@extends('layouts.admin')

@section('title', 'Soporte — FrutoTropicales Admin')
@section('page_title', 'Configuración de Soporte')

@section('content')
<div class="max-w-lg space-y-4">
    <div class="aurelia-card p-5 sm:p-6">
        <h2 class="font-display font-bold text-lg text-slate-900">Canales de atención al cliente</h2>
        <p class="text-xs text-slate-500 mt-0.5">Los cambios se reflejan de inmediato en la sección de Soporte de todos los clientes.</p>

        <form method="POST" action="{{ route('admin.support.update') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Número de WhatsApp (Colombia)</label>
                <input type="tel" name="support_whatsapp" value="{{ old('support_whatsapp', $whatsapp) }}" required data-phone-10 inputmode="numeric" maxlength="10" placeholder="3001002000"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-green-500 outline-none text-sm font-semibold">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Usuario o enlace de Telegram (opcional)</label>
                <input type="text" name="support_telegram" value="{{ old('support_telegram', $telegram) }}" placeholder="@TuSoporte o https://t.me/..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-green-500 outline-none text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Horario de atención</label>
                <input type="text" name="support_hours" value="{{ old('support_hours', $hours) }}" required placeholder="Lunes a Sábado · 8:00 AM – 6:00 PM"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-green-500 outline-none text-sm">
            </div>

            <div class="pt-2 border-t border-slate-100">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Clave API Gemini para el chat (opcional)</label>
                <input type="password" name="support_gemini_key" value="{{ old('support_gemini_key', $geminiKey) }}" autocomplete="off" placeholder="AIza..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-green-500 outline-none text-sm">
                <p class="text-[11px] text-slate-500 mt-1">Sin clave, el chat ya funciona con el motor inteligente local usando los datos reales de cada cliente.</p>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl aurelia-btn-primary text-sm font-semibold">
                Guardar configuración
            </button>
        </form>
    </div>
</div>
@endsection
