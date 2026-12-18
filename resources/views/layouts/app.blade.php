@php
    $user = auth()->user();
    $setting = \App\Models\CooperativeSetting::current();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $setting->foundation_name)</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-isvill.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden" onclick="toggleSidebar(false)"></div>

        <!-- Sidebar -->
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-emerald-950 text-emerald-50 transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:self-start lg:inset-auto flex flex-col shrink-0 print:hidden">
            <div class="px-4 py-4 border-b border-emerald-800/70 flex items-center justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ asset('images/logo-isvill.jpg') }}" alt="Logo {{ $setting->foundation_name }}" class="w-11 h-11 rounded-xl bg-white p-0.5 object-contain shrink-0 shadow-sm">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-semibold">Koperasi Pesantren</p>
                        <h1 class="text-sm font-bold text-white leading-snug">{{ $setting->foundation_name }}</h1>
                    </div>
                </div>
                <button type="button" class="lg:hidden text-emerald-200 hover:text-white p-1" onclick="toggleSidebar(false)" aria-label="Tutup menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
                @if($user && $user->hasRole(\App\Models\User::ROLE_ADMIN_KEUANGAN))
                    @php($adminMenuExpanded = request()->routeIs('admin.*'))
                    <div class="space-y-1">
                        <button type="button" id="admin-menu-toggle" onclick="toggleAdminMenu()"
                            class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg transition text-emerald-100 hover:bg-emerald-900"
                            aria-expanded="{{ $adminMenuExpanded ? 'true' : 'false' }}" aria-controls="admin-submenu">
                            <span>Admin Keuangan</span>
                            <svg id="admin-menu-chevron" class="w-4 h-4 transition-transform {{ $adminMenuExpanded ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="admin-submenu" class="{{ $adminMenuExpanded ? '' : 'hidden' }} ml-2 border-l border-emerald-800 pl-2 space-y-1">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>Dashboard Keuangan</span>
                            </a>
                            <a href="{{ route('admin.ledger') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('admin.ledger*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>Buku Besar Keuangan</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if($user && $user->hasRole(\App\Models\User::ROLE_ADMIN_WEBSITE))
                    @php($websiteMenuExpanded = request()->routeIs('website.*'))
                    <div class="space-y-1">
                        <button type="button" id="website-menu-toggle" onclick="toggleWebsiteMenu()"
                            class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg transition text-emerald-100 hover:bg-emerald-900"
                            aria-expanded="{{ $websiteMenuExpanded ? 'true' : 'false' }}" aria-controls="website-submenu">
                            <span>Admin Website</span>
                            <svg id="website-menu-chevron" class="w-4 h-4 transition-transform {{ $websiteMenuExpanded ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="website-submenu" class="{{ $websiteMenuExpanded ? '' : 'hidden' }} ml-2 border-l border-emerald-800 pl-2 space-y-1">
                            <a href="{{ route('website.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('website.dashboard') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>Parameter Biaya Transaksi</span>
                            </a>
                            <a href="{{ route('website.users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('website.users*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>User Baru</span>
                            </a>
                            <a href="{{ route('website.roles') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('website.roles') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>Role</span>
                            </a>
                            <a href="{{ route('website.user-roles') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('website.user-roles') || request()->routeIs('website.users.roles.*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-200 hover:bg-emerald-900 hover:text-white' }}">
                                <span>User Role</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if($user && $user->hasRole([\App\Models\User::ROLE_PENGURUS_SANTRI, \App\Models\User::ROLE_ADMIN_KEUANGAN]))
                    <a href="{{ route('pengurus.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('pengurus.*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-900' }}">
                        <span>Pengurus & ACC Santri</span>
                    </a>
                @endif

                @if($user && $user->hasRole([\App\Models\User::ROLE_KASIR_KOPERASI, \App\Models\User::ROLE_ADMIN_KEUANGAN]))
                    <a href="{{ route('kasir.pos') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('kasir.pos') || request()->routeIs('kasir.receipt') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-900' }}">
                        <span>Kasir Koperasi (POS)</span>
                    </a>
                    <a href="{{ route('kasir.products') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('kasir.products') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-900' }}">
                        <span>Barang & Stok Toko</span>
                    </a>
                @endif

                @if($user && $user->hasRole([\App\Models\User::ROLE_WALI_DONATUR, \App\Models\User::ROLE_ADMIN_KEUANGAN]))
                    <a href="{{ route('wali.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('wali.*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-900' }}">
                        <span>Portal Wali & Donatur</span>
                    </a>
                @endif

                @if($user && $user->hasRole(\App\Models\User::ROLE_SANTRI))
                    <a href="{{ route('santri.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('santri.*') ? 'bg-emerald-800 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-900' }}">
                        <span>Dompet Santri</span>
                    </a>
                @endif
            </nav>

            @if($user)
                <div class="p-4 border-t border-emerald-800/70 bg-emerald-900/40">
                    <div class="text-xs text-emerald-300">{{ $user->rolesLabel() }}</div>
                    <div class="font-semibold text-white truncate">{{ $user->name }}</div>
                    <form action="{{ route('logout') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full py-2 px-3 rounded-lg bg-emerald-800 hover:bg-rose-700 text-xs font-semibold text-white transition cursor-pointer">
                            Keluar Akun
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3 sticky top-0 z-20 print:hidden">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleSidebar(true)" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="truncate">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('page_title', 'Dashboard')</h2>
                        @hasSection('page_subtitle')
                            <p class="text-xs text-slate-500 truncate">@yield('page_subtitle')</p>
                        @endif
                    </div>
                </div>
                @if($user)
                    <div class="hidden sm:flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold">{{ $user->rolesLabel() }}</span>
                    </div>
                @endif
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-6">
                @if(session('success'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm font-medium print:hidden">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm print:hidden">
                        <p class="font-semibold mb-1">Terjadi kesalahan:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function toggleAdminMenu() {
            const button = document.getElementById('admin-menu-toggle');
            const submenu = document.getElementById('admin-submenu');
            const chevron = document.getElementById('admin-menu-chevron');
            if (!button || !submenu || !chevron) return;

            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            submenu.classList.toggle('hidden', expanded);
            chevron.classList.toggle('rotate-180', !expanded);
        }

        function toggleWebsiteMenu() {
            const button = document.getElementById('website-menu-toggle');
            const submenu = document.getElementById('website-submenu');
            const chevron = document.getElementById('website-menu-chevron');
            if (!button || !submenu || !chevron) return;

            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            submenu.classList.toggle('hidden', expanded);
            chevron.classList.toggle('rotate-180', !expanded);
        }

        function toggleSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
