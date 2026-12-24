<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F172A">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FrutoTropicales — Portal VIP')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-[#0F172A] pb-28 lg:pb-10">
    <!-- Barra superior optimizada para móvil y escritorio -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200/80">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-15 sm:h-16 flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/frutotropicales.jpg') }}" alt="FrutoTropicales"
                     class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover shadow-sm border border-amber-500/40 shrink-0">
                <div class="truncate">
                    <span class="font-display font-bold text-base sm:text-lg tracking-tight text-[#0F172A] block leading-none truncate">FrutoTropicales</span>
                    <span class="text-[9px] sm:text-[10px] uppercase tracking-[0.18em] text-amber-700 font-semibold">Membresías VIP</span>
                </div>
            </a>

            <!-- Navegación Escritorio -->
            <nav class="hidden lg:flex items-center gap-1">
                @php
                    $claimableNavCount = auth()->user()->activePlans()->get()->filter(fn ($up) => $up->canClaim())->count();
                    $navItems = [
                        ['route' => 'dashboard', 'label' => 'Inicio'],
                        ['route' => 'plans.index', 'label' => 'Planes VIP'],
                        ['route' => 'my-plans', 'label' => 'Mis Planes', 'badge' => $claimableNavCount],
                        ['route' => 'deposit.index', 'label' => 'Recargar'],
                        ['route' => 'withdraw.index', 'label' => 'Retirar'],
                        ['route' => 'my-team', 'label' => 'Mi Red'],
                        ['route' => 'rewards.red-packet', 'label' => 'Bono'],
                        ['route' => 'support.index', 'label' => 'Soporte'],
                    ];
                @endphp
                @foreach($navItems as $item)
                    @if($item['route'] === 'rewards.red-packet' && auth()->user()->claimed_red_packet)
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium text-slate-400 cursor-not-allowed select-none" title="Bono ya reclamado">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <span>{{ $item['label'] }}</span>
                        </span>
                    @else
                        <a href="{{ route($item['route']) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs($item['route']) ? 'bg-green-500 text-white shadow-xs' : 'text-slate-600 hover:bg-green-50 hover:text-green-700' }}">
                            <span>{{ $item['label'] }}</span>
                            @if(! empty($item['badge']) && $item['badge'] > 0)
                                <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold inline-flex items-center justify-center">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </nav>

            <!-- Saldo siempre visible en móvil + acciones limpias -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <a href="{{ route('deposit.index') }}" class="flex items-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 rounded-full bg-green-50 border border-green-200/80">
                    <span class="hidden sm:inline text-[11px] uppercase tracking-wider text-green-800 font-semibold">Saldo</span>
                    <span data-live-balance class="font-display font-bold text-xs sm:text-sm text-slate-900 tabular-nums">${{ number_format((float) auth()->user()->balance, 0, ',', '.') }}</span>
                </a>

                <a href="{{ route('support.index') }}"
                   title="Asesor / Soporte"
                   aria-label="Asesor / Soporte"
                   class="relative w-9 h-9 rounded-full border flex items-center justify-center transition shrink-0 {{ request()->routeIs('support.index') ? 'bg-green-500 border-green-500 text-white' : 'bg-white border-slate-200 text-slate-700 hover:bg-green-50 hover:border-green-300 hover:text-green-700' }}">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 13v-1a8 8 0 0116 0v1m-16 0a2 2 0 00-2 2v2a2 2 0 002 2h1a1 1 0 001-1v-4a1 1 0 00-1-1H4zm16 0h-1a1 1 0 00-1 1v4a1 1 0 001 1h1a2 2 0 002-2v-2a2 2 0 00-2-2zm-2 6v1a2 2 0 01-2 2h-3"/>
                    </svg>
                    <span class="absolute top-0.5 right-0.5 w-2 h-2 rounded-full bg-green-500 ring-2 ring-white"></span>
                </a>

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-1.5 rounded-xl bg-amber-600 text-white text-[11px] font-bold hover:bg-amber-700 transition">
                        Admin
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}"
                   class="hidden sm:flex w-9 h-9 rounded-full bg-green-500 text-white items-center justify-center font-display font-bold text-sm hover:ring-2 hover:ring-green-200 transition"
                   title="Mi Perfil">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"
                            class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 rounded-full sm:rounded-xl bg-red-50 border border-red-200 text-xs font-bold text-red-600 hover:bg-red-600 hover:text-white transition flex items-center justify-center gap-1">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                        <span class="hidden sm:inline">Salir</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Contenido principal -->
    <main class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-8">
        @yield('content')
    </main>

    <!-- Navegación inferior móvil blanca limpia (sin fondo negro) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md text-slate-600 border-t border-slate-200 px-2 pt-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
        <div class="grid grid-cols-5 gap-1 text-center max-w-md mx-auto">
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center py-1.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'text-green-600 bg-green-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
                <span class="text-[10px] font-semibold mt-0.5">Inicio</span>
            </a>
            <a href="{{ route('plans.index') }}" class="flex flex-col items-center py-1.5 rounded-xl transition {{ request()->routeIs('plans.index', 'my-plans') ? 'text-green-600 bg-green-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="text-[10px] font-semibold mt-0.5">Planes</span>
            </a>
            <a href="{{ route('deposit.index') }}" class="flex flex-col items-center py-1.5 rounded-xl transition {{ request()->routeIs('deposit.index', 'withdraw.index') ? 'bg-green-600 text-white shadow-xs' : 'bg-green-500 text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span class="text-[10px] font-bold mt-0.5">Recargar</span>
            </a>
            <a href="{{ route('my-team') }}" class="flex flex-col items-center py-1.5 rounded-xl transition {{ request()->routeIs('my-team') ? 'text-green-600 bg-green-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                <span class="text-[10px] font-semibold mt-0.5">Mi Red</span>
            </a>
            <a href="{{ route('profile.edit') }}" class="flex flex-col items-center py-1.5 rounded-xl transition {{ request()->routeIs('profile.edit', 'rewards.*') ? 'text-green-600 bg-green-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                <span class="text-[10px] font-semibold mt-0.5">Perfil</span>
            </a>
        </div>
    </nav>

    @if(session('success') || session('error') || $errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showNotify) {
                    @if(session('success'))
                        window.showNotify('success', '¡Listo!', @json(session('success')));
                    @elseif(session('error'))
                        window.showNotify('error', 'Atención', @json(session('error')));
                    @elseif($errors->any())
                        window.showNotify('warning', 'Revisa los datos', @json($errors->first()));
                    @endif
                }
            });
        </script>
    @endif

    <!-- Sincronización en tiempo real (cada 5s sin recargar la página) -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let lastBalance = {{ (float) auth()->user()->balance }};
            let lastDepositsSig = null;
            let lastWithdrawalsSig = null;
            let lastPlansSig = null;

            const isUserTyping = () => {
                const tag = document.activeElement?.tagName;
                return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
            };

            const syncLive = async () => {
                if (document.hidden) return;
                try {
                    const res = await fetch(@json(route('live.sync')), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.status === 401 || res.status === 403) {
                        window.location.href = @json(route('login'));
                        return;
                    }
                    if (!res.ok) return;
                    const data = await res.json();

                    // 1. Actualiza saldo en vivo en toda la pantalla sin recargar
                    document.querySelectorAll('[data-live-balance]').forEach(el => {
                        el.textContent = data.balance_short;
                    });
                    document.querySelectorAll('[data-live-withdrawable]').forEach(el => {
                        el.textContent = data.withdrawable_short;
                    });
                    document.querySelectorAll('[data-live-recharge]').forEach(el => {
                        el.textContent = data.recharge_short;
                    });

                    if (Math.abs(data.balance - lastBalance) >= 1) {
                        const diff = data.balance - lastBalance;
                        lastBalance = data.balance;
                        if (window.showNotify) {
                            window.showNotify(
                                diff > 0 ? 'success' : 'info',
                                'Saldo actualizado',
                                'Tu saldo actual es ' + data.balance_short + ' COP'
                            );
                        }
                    }

                    // 2. Si el admin cambió planes/QR o aprobó un depósito/retiro y el usuario no está escribiendo
                    const path = window.location.pathname;
                    if (lastDepositsSig && data.deposits_sig !== lastDepositsSig && path === '/deposit' && !isUserTyping()) {
                        window.location.reload();
                        return;
                    }
                    if (lastWithdrawalsSig && data.withdrawals_sig !== lastWithdrawalsSig && path === '/withdraw' && !isUserTyping()) {
                        window.location.reload();
                        return;
                    }
                    if (lastPlansSig && data.plans_sig !== lastPlansSig && (path === '/dashboard' || path === '/plans' || path === '/deposit') && !isUserTyping()) {
                        window.location.reload();
                        return;
                    }

                    lastDepositsSig = data.deposits_sig;
                    lastWithdrawalsSig = data.withdrawals_sig;
                    lastPlansSig = data.plans_sig;
                } catch (e) {}
            };

            syncLive();
            setInterval(syncLive, 5000);
        });
    </script>

    @stack('scripts')
</body>
</html>
