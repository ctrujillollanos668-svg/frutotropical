@extends('layouts.client')

@section('title', 'Soporte — FrutoTropicales')

@section('content')
<div class="w-full max-w-2xl mx-auto space-y-3.5 sm:space-y-4">
    <div>
        <h1 class="font-display font-bold text-xl sm:text-2xl text-slate-900">Soporte</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ $hours }}</p>
    </div>

    <!-- Canales directos (WhatsApp y Telegram) adaptados a cualquier pantalla -->
    @if($whatsappUrl || $telegramUrl)
        <div class="grid {{ ($whatsappUrl && $telegramUrl) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 sm:gap-3">
            @if($whatsappUrl)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                   class="py-3 px-3 sm:px-4 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] active:scale-[0.98] text-white text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 shadow-xs min-w-0">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 fill-current shrink-0" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.33-1.66a11.86 11.86 0 005.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42zM12.07 21.8h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.76.99 1-3.66-.24-.38a9.86 9.86 0 01-1.51-5.26c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 012.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
                    <span class="sm:hidden truncate">WhatsApp</span>
                    <span class="hidden sm:inline truncate">Escribir por WhatsApp</span>
                </a>
            @endif

            @if($telegramUrl)
                <a href="{{ $telegramUrl }}" target="_blank" rel="noopener"
                   class="py-3 px-3 sm:px-4 rounded-xl bg-sky-600 hover:bg-sky-700 active:scale-[0.98] text-white text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 shadow-xs min-w-0">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 fill-current shrink-0" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                    <span class="sm:hidden truncate">Telegram</span>
                    <span class="hidden sm:inline truncate">Escribir por Telegram</span>
                </a>
            @endif
        </div>
    @endif

    <!-- Chat inteligente adaptable a cualquier dispositivo -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs flex flex-col"
         x-data="supportChat({
             endpoint: @js(route('support.chat')),
             greeting: @js($initialGreeting),
             suggestions: @js($initialSuggestions)
         })">
        <!-- Encabezado del chat -->
        <div class="px-3.5 sm:px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-green-50 border border-green-200 text-green-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 leading-tight truncate">Asistente FrutoTropicales</p>
                    <p class="text-[11px] text-green-600 font-medium flex items-center gap-1 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 shrink-0"></span>
                        <span class="truncate">En línea</span>
                    </p>
                </div>
            </div>
            <button type="button" @click="resetChat()" x-show="messages.length > 1" x-cloak
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition shrink-0">
                Limpiar
            </button>
        </div>

        <!-- Mensajes con altura dinámica adaptable a móvil, tablet y escritorio -->
        <div x-ref="feed" class="p-3 sm:p-4 space-y-3 h-[46dvh] min-h-[260px] max-h-[420px] sm:h-[430px] sm:max-h-none lg:h-[470px] overflow-y-auto overscroll-contain bg-slate-50/70">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div class="flex flex-col" :class="msg.role === 'user' ? 'items-end' : 'items-start'">
                    <div class="max-w-[88%] sm:max-w-[78%] rounded-2xl px-3.5 py-2.5 text-[13px] sm:text-sm leading-relaxed whitespace-pre-line break-words"
                         :class="msg.role === 'user'
                            ? 'bg-green-500 text-white rounded-br-sm'
                            : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm shadow-[0_1px_2px_rgba(15,23,42,0.03)]'"
                         x-text="msg.text">
                    </div>

                    <template x-if="msg.role === 'bot' && msg.action">
                        <a :href="msg.action.url"
                           class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-green-50 border border-green-200 text-green-700 hover:bg-green-100 text-xs font-semibold transition">
                            <span x-text="msg.action.label"></span>
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </template>
                </div>
            </template>

            <!-- Indicador escribiendo -->
            <div x-show="loading" x-cloak class="flex items-start">
                <div class="bg-white border border-slate-200 rounded-2xl rounded-bl-sm px-3.5 py-2.5 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 0ms"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 150ms"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce" style="animation-delay: 300ms"></span>
                </div>
            </div>
        </div>

        <!-- Sugerencias rápidas: swipe táctil en celular, wrap limpio en escritorio -->
        <div class="px-3 sm:px-3.5 py-2 bg-white border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto sm:flex-wrap sm:overflow-visible no-scrollbar">
            <template x-for="(chip, i) in suggestions" :key="i">
                <button type="button" @click="send(chip)" :disabled="loading"
                        class="shrink-0 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-green-50 hover:text-green-700 active:scale-95 text-slate-700 text-xs font-medium transition disabled:opacity-50"
                        x-text="chip">
                </button>
            </template>
        </div>

        <!-- Barra de entrada táctil sin zoom en iOS -->
        <form @submit.prevent="send()" class="p-2.5 sm:p-3 bg-white border-t border-slate-100 flex items-center gap-2">
            <input type="text"
                   x-model="input"
                   maxlength="500"
                   enterkeyhint="send"
                   autocomplete="off"
                   placeholder="Escribe tu pregunta..."
                   :disabled="loading"
                   class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-green-500 outline-none text-base sm:text-sm text-slate-800 placeholder:text-slate-400">
            <button type="submit"
                    :disabled="loading || !input.trim()"
                    aria-label="Enviar"
                    class="w-11 h-11 rounded-xl bg-green-500 hover:bg-green-600 active:scale-95 disabled:bg-slate-200 disabled:text-slate-400 text-white flex items-center justify-center shrink-0 transition">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
            </button>
        </form>
    </div>

    <!-- Preguntas frecuentes compactas -->
    <div class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-100 overflow-hidden" x-data="{ q: '' }">
        @php
            $faqs = [
                ['id' => 'recarga', 'title' => '¿Cuánto tarda en aprobarse una recarga?', 'body' => 'Normalmente unos pocos minutos una vez verifiquemos el comprobante y la referencia. El monto mínimo es $15.000 COP.'],
                ['id' => 'retiro', 'title' => '¿Cuándo puedo retirar mis ganancias?', 'body' => 'De 8:00 AM a 12:00 PM y de 2:00 PM a 6:00 PM. El mínimo de retiro es $25.000 COP y aplica solo sobre ganancias de planes y referidos.'],
                ['id' => 'planes', 'title' => '¿Cada cuánto reclamo mi plan?', 'body' => 'Cada 24 horas exactas desde la activación o último reclamo en la sección Mis Planes.'],
            ];
        @endphp
        @foreach($faqs as $faq)
            <div>
                <button type="button" @click="q = (q === '{{ $faq['id'] }}' ? '' : '{{ $faq['id'] }}')"
                        class="w-full px-4 py-3.5 flex items-center justify-between text-left hover:bg-slate-50 transition">
                    <span class="text-xs sm:text-sm font-medium text-slate-800 pr-3">{{ $faq['title'] }}</span>
                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform" :class="q === '{{ $faq['id'] }}' ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="q === '{{ $faq['id'] }}'" x-cloak class="px-4 pb-3.5 text-xs text-slate-600 leading-relaxed">
                    {{ $faq['body'] }}
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    function supportChat(config) {
        return {
            endpoint: config.endpoint,
            greeting: config.greeting,
            initialSuggestions: config.suggestions || [],
            messages: [{ role: 'bot', text: config.greeting, action: null }],
            suggestions: config.suggestions || [],
            input: '',
            loading: false,
            lastTopic: '',

            scrollToBottom() {
                this.$nextTick(() => {
                    const el = this.$refs.feed;
                    if (el) el.scrollTop = el.scrollHeight;
                });
            },

            resetChat() {
                this.messages = [{ role: 'bot', text: this.greeting, action: null }];
                this.suggestions = [...this.initialSuggestions];
                this.lastTopic = '';
                this.scrollToBottom();
            },

            async send(preset = null) {
                const text = (preset !== null ? preset : this.input).trim();
                if (!text || this.loading) return;

                const historyPayload = this.messages.slice(-6).map(m => ({ role: m.role, text: m.text }));
                this.messages.push({ role: 'user', text, action: null });
                if (preset === null) this.input = '';
                this.loading = true;
                this.scrollToBottom();

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const res = await fetch(this.endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            message: text,
                            history: historyPayload,
                            last_topic: this.lastTopic,
                        }),
                    });

                    if (res.status === 419) {
                        window.location.reload();
                        return;
                    }

                    const data = await res.json();
                    if (!res.ok) {
                        this.messages.push({
                            role: 'bot',
                            text: data.message || 'No pude procesar tu mensaje en este momento. Intenta de nuevo o escríbenos por WhatsApp.',
                            action: null,
                        });
                    } else {
                        this.messages.push({
                            role: 'bot',
                            text: data.reply,
                            action: data.action || null,
                        });
                        if (Array.isArray(data.suggestions) && data.suggestions.length) {
                            this.suggestions = data.suggestions;
                        }
                        this.lastTopic = data.topic || '';
                    }
                } catch (e) {
                    this.messages.push({
                        role: 'bot',
                        text: 'Parece que hubo un problema de conexión. Intenta de nuevo o escríbenos por WhatsApp.',
                        action: null,
                    });
                } finally {
                    this.loading = false;
                    this.scrollToBottom();
                }
            },
        };
    }
</script>
@endpush
@endsection
