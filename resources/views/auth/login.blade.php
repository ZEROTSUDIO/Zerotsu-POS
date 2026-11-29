<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login // ZerotsuPOS</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Archivo:wght@400;500;600;700;800;900&family=Space+Mono:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/pos-tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/zerotsudios.css') }}">
</head>
<body class="min-h-screen bg-[#F4F1FA] text-[#0A090D] font-body antialiased flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden">
        <!-- Dossier Title Bar -->
        <div class="title-bar !py-3 !px-4">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#C06BF0]"></span>
                <span>ZEROTSUPOS // ACCESS CONTROL</span>
            </div>
            <span class="badge-lilac !text-[9px] !py-0.5 !px-2">OPERATOR AUTH</span>
        </div>

        <div class="p-6 space-y-5">
            <!-- Brand Header -->
            <div class="flex items-center gap-3 pb-4 border-b-2 border-[#0A090D]">
                <img
                    src="{{ asset('assets/zero-studios-icon.svg') }}"
                    alt="Zerotsudios Logo"
                    width="36"
                    height="36"
                    class="w-9 h-9 flex-shrink-0"
                    onerror="this.style.display='none'"
                >
                <div>
                    <h1 class="font-display text-2xl tracking-wide uppercase leading-none text-[#0A090D]">
                        ZEROTSU<span class="text-[#7C3AED]">POS</span>
                    </h1>
                    <p class="font-mono text-[10px] text-[#8C849B] mt-1 uppercase tracking-wider">
                        Sign in to open shift &amp; terminal
                    </p>
                </div>
            </div>

            @if ($errors->any())
                <div class="p-3 bg-[#FFF2F2] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] font-mono text-xs text-red-700 font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4 font-mono text-xs">
                @csrf

                <div>
                    <label for="login" class="block text-[10px] font-bold text-[#8C849B] uppercase mb-1">
                        EMAIL OR USERNAME
                    </label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        value="{{ old('login') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="e.g. cashier or admin@zerotsu.test"
                        class="input-brutal w-full !py-2.5 text-xs font-bold"
                    >
                </div>

                <div>
                    <label for="password" class="block text-[10px] font-bold text-[#8C849B] uppercase mb-1">
                        PASSWORD
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="input-brutal w-full !py-2.5 text-xs font-bold"
                    >
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-[11px] font-bold text-[#4B4556]">
                        <input type="checkbox" name="remember" class="checkbox-custom">
                        <span>Remember session</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full btn-solid !py-3 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[4px_4px_0_#0A090D]"
                >
                    SIGN IN TO TERMINAL
                </button>
            </form>

            @if (config('app.debug'))
                <div class="p-3 bg-[#F4F1FA] border border-[#0A090D] font-mono text-[10px] space-y-2">
                    <div class="font-bold text-[#7C3AED]">⚡ DEV QUICK FILL (LOCAL ONLY)</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            onclick="document.getElementById('login').value='cashier';document.getElementById('password').value='password';"
                            class="px-2 py-1.5 bg-white hover:bg-[#DDD6FE] border border-[#0A090D] font-bold text-[#0A090D] shadow-[2px_2px_0_#0A090D]"
                        >
                            FILL CASHIER
                        </button>
                        <button
                            type="button"
                            onclick="document.getElementById('login').value='admin';document.getElementById('password').value='password';"
                            class="px-2 py-1.5 bg-[#0A0812] hover:bg-[#7C3AED] border border-[#0A090D] font-bold text-white shadow-[2px_2px_0_#7C3AED]"
                        >
                            FILL ADMIN
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

</body>
</html>
