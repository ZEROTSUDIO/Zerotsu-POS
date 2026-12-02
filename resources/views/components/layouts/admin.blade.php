<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'ZerotsuPOS // Backoffice' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Archivo:wght@400;500;600;700;800;900&family=Space+Mono:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/pos-tailwind.css') }}?v={{ filemtime(public_path('css/pos-tailwind.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/zerotsudios.css') }}?v={{ filemtime(public_path('css/zerotsudios.css')) }}">

    @livewireStyles
</head>
<body class="min-h-screen bg-[#F4F1FA] text-[#0A090D] font-body antialiased flex flex-col">

    <!-- Top Backoffice HUD -->
    <header class="bg-[#0A0812] text-white border-b-2 border-[#0A090D] px-4 py-2.5 flex items-center justify-between gap-4 flex-shrink-0">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 group focus:outline-none">
                <img
                    src="{{ asset('assets/zero-studios-icon.svg') }}"
                    alt="Zerotsudios Logo"
                    width="28"
                    height="28"
                    style="width: 28px; height: 28px;"
                    class="w-7 h-7 flex-shrink-0"
                    onerror="this.style.display='none'"
                >
                <div class="title-bar-stacked">
                    <span class="title-bar-tag !text-[9px] !py-0.5 !px-2 leading-none">
                        ADMIN // BACKOFFICE
                    </span>
                    <span class="title-bar-main !text-sm !py-1 !px-2.5 leading-none tracking-wide text-white font-display">
                        ZEROTSU<span class="text-[#7C3AED]">POS</span>
                    </span>
                </div>
            </a>

            <span class="hidden md:inline-flex badge-lilac !text-[9px] !py-0.5 !px-2">
                MANAGEMENT CONSOLE
            </span>
        </div>

        <div class="flex items-center gap-2.5 font-mono text-xs">
            <a
                href="{{ route('pos') }}"
                class="px-3 py-1.5 bg-[#7C3AED] hover:bg-[#5B1AA0] text-white border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px] tracking-wider transition-colors"
            >
                OPEN POS TERMINAL →
            </a>

            <div class="hidden sm:flex items-center gap-2 bg-[#140C24] px-3 py-1 border border-[#38225C]">
                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                <span class="font-bold text-white text-[11px]">{{ auth()->user()->name ?? 'Admin' }}</span>
                <span class="text-[9px] text-[#C06BF0] uppercase font-bold">ADMIN</span>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="px-2.5 py-1.5 bg-[#140C24] hover:bg-[#FF5C5C] text-[#DDD6FE] hover:text-[#0A090D] border border-[#38225C] font-bold text-[10px] tracking-wider transition-colors"
                >
                    LOGOUT
                </button>
            </form>
        </div>
    </header>

    <div class="flex-1 flex flex-col md:flex-row min-h-0">
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 bg-white border-b-2 md:border-b-0 md:border-r-2 border-[#0A090D] p-4 flex-shrink-0 space-y-5">
            <div>
                <div class="font-mono text-[10px] font-bold text-[#8C849B] uppercase tracking-widest mb-2 px-1">
                    NAVIGATION
                </div>
                <nav class="space-y-1.5">
                    <a
                        href="{{ route('admin.users') }}"
                        class="sidebar-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}"
                    >
                        <span>CASHIER &amp; USERS</span>
                        <span class="text-[10px]">→</span>
                    </a>

                    <a
                        href="{{ route('admin.menu') }}"
                        class="sidebar-item {{ request()->routeIs('admin.menu*') ? 'active' : '' }}"
                    >
                        <span>MENU &amp; CATEGORIES</span>
                        <span class="text-[10px]">→</span>
                    </a>

                    <div class="sidebar-item opacity-45 cursor-not-allowed">
                        <span>STOCK &amp; INGREDIENTS</span>
                        <span class="text-[9px]">BATCH 8.2+</span>
                    </div>

                    <div class="sidebar-item opacity-45 cursor-not-allowed">
                        <span>FINANCE &amp; REPORTS</span>
                        <span class="text-[9px]">PHASE 9</span>
                    </div>
                </nav>
            </div>

            <div class="p-3 bg-[#F4F1FA] border-1.5 border-[#0A090D] font-mono text-[10px] space-y-1">
                <div class="font-bold text-[#7C3AED]">SYSTEM STATUS</div>
                <div class="text-[#4B4556]">RBAC: <strong class="text-[#0A090D]">ENFORCED</strong></div>
                <div class="text-[#4B4556]">POS: <strong class="text-[#0A090D]">TERMINAL-01</strong></div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main class="flex-1 p-4 sm:p-6 overflow-y-auto">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
    <script src="{{ asset('js/zerotsudios.js') }}"></script>
</body>
</html>
