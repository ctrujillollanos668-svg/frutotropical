<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Administrativo — FrutoTropicales')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-[#0F172A] pb-24 lg:pb-0" x-data="{ sidebarOpen: false, pendingDeposits: 0, pendingWithdrawals: 0 }">
    <div class="min-h-screen flex">
        <!-- Backdrop móvil suave -->
        <div x-show="sidebarOpen" x-cloak
             x-transition.opacity.duration.200ms
             @click="sidebarOpen = false"
             class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs z-40 lg:hidden"></div>

        <!-- Sidebar limpio adaptable a cualquier teléfono y escritorio (oculto desde frame 0 en móvil) -->
        <aside :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
               class="fixed lg:sticky top-0 left-0 z-50 w-[268px] max-w-[82vw] h-[100dvh] bg-white text-slate-800 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out border-r border-slate-200 shadow-xl lg:shadow-none">
            <div class="h-15 sm:h-16 px-4 flex items-center justify-between border-b border-slate-100 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/frutotropicales.jpg') }}" alt="FrutoTropicales"
                         class="w-9 h-9 rounded-xl object-cover border border-slate-200 shrink-0">
                    <div class="truncate">
                        <span class="font-display font-bold text-base text-slate-900 block leading-none truncate">FrutoTropicales</span>
                        <span class="text-[10px] uppercase tracking-[0.16em] text-green-600 font-semibold">Administración</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" aria-label="Cerrar menú"
                        class="lg:hidden w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
                <a href="{{ route('admin.dashboard') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.dashboard') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        <span>Resumen</span>
                    </span>
                </a>

                <a href="{{ route('admin.deposits.index') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.deposits.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                        <span>Depósitos</span>
                    </span>
                    <span x-show="pendingDeposits > 0" x-cloak x-text="pendingDeposits" class="px-2 py-0.5 text-xs font-bold rounded-full bg-red-500 text-white"></span>
                </a>

                <a href="{{ route('admin.withdrawals.index') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.withdrawals.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Retiros</span>
                    </span>
                    <span x-show="pendingWithdrawals > 0" x-cloak x-text="pendingWithdrawals" class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-500 text-white"></span>
                </a>

                <a href="{{ route('admin.plans.index') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.plans.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                        <span>Planes VIP</span>
                    </span>
                </a>

                <a href="{{ route('admin.users.index') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.users.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        <span>Usuarios</span>
                    </span>
                </a>

                <a href="{{ route('admin.payment-methods.index') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.payment-methods.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                        <span>Métodos y QR</span>
                    </span>
                </a>

                <a href="{{ route('admin.support.edit') }}" @click="sidebarOpen = false"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.support.*') ? 'bg-green-50 text-green-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                        <span>Soporte</span>
                    </span>
                </a>
            </nav>

            <div class="p-3 border-t border-slate-100 space-y-2 shrink-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                <a href="{{ route('dashboard') }}" class="block text-center w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 transition">
                    Ver Portal Cliente
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-red-50 hover:bg-red-600 text-xs font-semibold text-red-700 hover:text-white transition">
                        Cerrar Sesión
                    </button>
                </form>
            </div>
        </aside>

        <!-- Área de contenido -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-14 sm:h-16 bg-white/95 backdrop-blur-md border-b border-slate-200 px-3.5 sm:px-8 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" @click="sidebarOpen = true" aria-label="Abrir menú"
                            class="lg:hidden w-9 h-9 rounded-xl border border-slate-200 text-slate-700 flex items-center justify-center shrink-0 hover:bg-slate-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <h1 class="font-display font-bold text-base sm:text-xl text-slate-900 truncate">@yield('page_title', 'Panel Administrativo')</h1>
                </div>
                <div class="flex items-center gap-2 text-sm shrink-0">
                    <span class="hidden md:inline text-slate-500">{{ auth()->user()->name }}</span>
                    <span class="hidden sm:inline-flex px-2.5 py-1 rounded-full bg-green-50 text-green-700 text-[11px] font-bold uppercase">Admin</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-red-50 border border-red-200 text-xs font-bold text-red-700 hover:bg-red-600 hover:text-white transition">
                            <span class="sm:hidden">Salir</span>
                            <span class="hidden sm:inline">Cerrar Sesión</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-3.5 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Barra inferior rápida móvil para Admin (Blanca limpia con acento verde) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md text-slate-500 border-t border-slate-200 px-2 pt-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
        <div class="grid grid-cols-5 gap-1 text-center max-w-md mx-auto">
            <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center py-1 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-green-50 text-green-600' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                <span class="text-[10px] font-medium mt-0.5">Resumen</span>
            </a>
            <a href="{{ route('admin.deposits.index') }}" class="relative flex flex-col items-center py-1 rounded-xl {{ request()->routeIs('admin.deposits.*') ? 'bg-green-50 text-green-600' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                <span class="text-[10px] font-medium mt-0.5">Depósitos</span>
                <span x-show="pendingDeposits > 0" x-cloak x-text="pendingDeposits" class="absolute top-0 right-2 px-1.5 text-[9px] font-bold rounded-full bg-red-500 text-white"></span>
            </a>
            <a href="{{ route('admin.withdrawals.index') }}" class="relative flex flex-col items-center py-1 rounded-xl {{ request()->routeIs('admin.withdrawals.*') ? 'bg-green-50 text-green-600' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="text-[10px] font-medium mt-0.5">Retiros</span>
                <span x-show="pendingWithdrawals > 0" x-cloak x-text="pendingWithdrawals" class="absolute top-0 right-2 px-1.5 text-[9px] font-bold rounded-full bg-amber-500 text-white"></span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex flex-col items-center py-1 rounded-xl {{ request()->routeIs('admin.users.*') ? 'bg-green-50 text-green-600' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                <span class="text-[10px] font-medium mt-0.5">Usuarios</span>
            </a>
            <button type="button" @click="sidebarOpen = true" class="flex flex-col items-center py-1 rounded-xl text-slate-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                <span class="text-[10px] font-medium mt-0.5">Menú</span>
            </button>
        </div>
    </nav>

    @if(session('success') || session('error') || $errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showNotify) {
                    @if(session('success'))
                        window.showNotify('success', 'Completado', @json(session('success')));
                    @elseif(session('error'))
                        window.showNotify('error', 'Error', @json(session('error')));
                    @elseif($errors->any())
                        window.showNotify('warning', 'Validación', @json($errors->first()));
                    @endif
                }
            });
        </script>
    @endif

    <!-- Polling ligero de notificaciones cada 5s para Admin -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let lastDepId = null;
            let lastWdrId = null;

            const checkPending = async () => {
                try {
                    const res = await fetch(@json(route('admin.notifications.check')), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();

                    const bodyData = Alpine.$data(document.body);
                    if (bodyData) {
                        bodyData.pendingDeposits = data.pending_deposits;
                        bodyData.pendingWithdrawals = data.pending_withdrawals;
                    }

                    if (lastDepId !== null && data.latest_deposit_id > lastDepId && window.showNotify) {
                        window.showNotify('info', 'Nueva recarga pendiente', 'Tienes un nuevo comprobante por revisar en Depósitos.');
                    }
                    if (lastWdrId !== null && data.latest_withdrawal_id > lastWdrId && window.showNotify) {
                        window.showNotify('warning', 'Nuevo retiro pendiente', 'Un cliente acaba de solicitar un retiro.');
                    }

                    lastDepId = data.latest_deposit_id;
                    lastWdrId = data.latest_withdrawal_id;
                } catch (e) {}
            };

            checkPending();
            setInterval(checkPending, 5000);
        });
    </script>

    @stack('scripts')
</body>
</html>
