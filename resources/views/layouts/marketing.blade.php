<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'HelpDesk Service') — {{ config('app.name', 'HelpDesk Service') }}</title>
    <meta name="description" content="@yield('meta_description', 'Platform helpdesk untuk mengelola customer support, tiket, SLA, dan performa tim secara profesional.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind Play CDN: untuk development/prototyping. Compile Tailwind untuk production. -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#172554'
                        }
                    }
                }
            }
        };
    </script>

    <style>
        html { scroll-behavior: smooth; }
        body { font-family: Inter, sans-serif; }
        [x-cloak] { display: none !important; }
        .focus-ring:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
        }
    </style>

    @stack('head')
</head>
<body class="bg-white text-slate-900 antialiased">
    <header class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
        <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between px-5 sm:px-8" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="HelpDesk Service beranda">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-white">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 13v-2a8 8 0 0 1 16 0v2"/>
                        <path d="M4 13h3v6H6a2 2 0 0 1-2-2v-4Zm16 0h-3v6h1a2 2 0 0 0 2-2v-4Z"/>
                        <path d="M12 19h2"/>
                    </svg>
                </span>
                <span class="text-[15px] font-bold tracking-tight">HelpDesk <span class="font-medium text-slate-500">Service</span></span>
            </a>

            <div class="hidden items-center gap-8 md:flex">
                <a href="{{ route('home') }}#fitur" class="text-sm font-medium text-slate-600 transition hover:text-slate-950">Fitur</a>
                <a href="{{ route('home') }}#cara-kerja" class="text-sm font-medium text-slate-600 transition hover:text-slate-950">Cara Kerja</a>
                <a href="{{ route('home') }}#harga" class="text-sm font-medium text-slate-600 transition hover:text-slate-950">Harga</a>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="hidden px-3 py-2 text-sm font-semibold text-slate-700 transition hover:text-slate-950 sm:inline-flex">Masuk</a>
                <a href="{{ route('trial') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    Coba Gratis
                </a>
            </div>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>© {{ date('Y') }} HelpDesk Service. Hak cipta dilindungi.</p>
            <div class="flex gap-5">
                <a href="{{ route('home') }}#fitur" class="hover:text-slate-900">Fitur</a>
                <a href="{{ route('trial') }}" class="hover:text-slate-900">Mulai Trial</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900">Masuk</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
