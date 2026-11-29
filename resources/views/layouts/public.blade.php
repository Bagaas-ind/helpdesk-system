<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'HelpDesk — platform layanan dukungan IT untuk tim dan perusahaan modern.')">
    <title>@yield('title', 'HelpDesk — IT Support, under control')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root { --hd-primary:#7655d9; --hd-ink:#1e1e2f; --hd-muted:#697386; }
        html { scroll-behavior:smooth; scroll-padding-top:90px; }
        body { font-family:Inter, sans-serif; }
        h1,h2,h3,h4,.navbar-brand { font-family:"Plus Jakarta Sans",Inter,sans-serif; letter-spacing:-.035em; }
        .public-nav { backdrop-filter:blur(18px); background:color-mix(in srgb,var(--bs-body-bg) 86%,transparent); border-bottom:1px solid var(--bs-border-color); }
        .brand-mark { width:38px;height:38px;display:inline-grid;place-items:center;border-radius:12px;background:var(--hd-primary);color:#fff;box-shadow:0 8px 22px #7655d944; }
        .btn-hd { --bs-btn-bg:var(--hd-primary);--bs-btn-border-color:var(--hd-primary);--bs-btn-hover-bg:#6342c4;--bs-btn-hover-border-color:#6342c4;--bs-btn-color:#fff;--bs-btn-hover-color:#fff;--bs-btn-padding-x:1.25rem;--bs-btn-padding-y:.78rem;font-weight:700;border-radius:12px; }
        .theme-button { width:42px;height:42px;border-radius:12px;border:1px solid var(--bs-border-color);background:var(--bs-tertiary-bg);color:var(--bs-body-color); }
        .public-footer { border-top:1px solid var(--bs-border-color); }
        [data-reveal] { opacity:0; transform:translateY(22px); transition:opacity .7s ease,transform .7s ease; }
        [data-reveal].is-visible { opacity:1; transform:none; }
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}[data-reveal]{opacity:1;transform:none;transition:none}}
    </style>
    @stack('head')
</head>
<body>
    @yield('body')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
