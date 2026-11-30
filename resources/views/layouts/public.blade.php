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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root { --hd-ink:#1e1e2f; }
        html { scroll-behavior:smooth; scroll-padding-top:90px; }
        body { font-family:Inter, sans-serif; }
        h1,h2,h3,h4,.navbar-brand { font-family:"Plus Jakarta Sans",Inter,sans-serif; letter-spacing:-.035em; }
        .public-nav { backdrop-filter:blur(18px); background:color-mix(in srgb,var(--bs-body-bg) 86%,transparent); border-bottom:1px solid var(--bs-border-color); }
        .brand-mark { width:38px;height:38px;display:inline-grid;place-items:center;border-radius:12px;background:linear-gradient(145deg,#a48af8,#5d3fce);color:#fff;box-shadow:0 8px 22px #6d4fd64d; }
        .btn-hd { --bs-btn-bg:var(--hd-primary);--bs-btn-border-color:var(--hd-primary);--bs-btn-hover-bg:var(--hd-primary-hover);--bs-btn-hover-border-color:var(--hd-primary-hover);--bs-btn-color:#fff;--bs-btn-hover-color:#fff;--bs-btn-padding-x:1.25rem;--bs-btn-padding-y:.78rem;font-weight:700;border-radius:12px;background-image:linear-gradient(180deg,rgba(255,255,255,.16),rgba(255,255,255,0));box-shadow:0 8px 20px -6px rgba(109,79,214,.5);transition:transform .16s ease,box-shadow .2s ease; }
        .btn-hd:hover { transform:translateY(-1px);box-shadow:0 12px 26px -6px rgba(109,79,214,.55); }
        .btn-ghost { --bs-btn-color:var(--bs-body-color);--bs-btn-border-color:var(--bs-border-color);--bs-btn-hover-bg:var(--hd-surface-soft);--bs-btn-hover-color:var(--hd-primary);--bs-btn-hover-border-color:var(--hd-primary);--bs-btn-border-radius:12px;--bs-btn-padding-x:1.25rem;--bs-btn-padding-y:.78rem;font-weight:700;background:var(--hd-surface); }
        .theme-button { width:42px;height:42px;border-radius:12px;border:1px solid var(--bs-border-color);background:var(--hd-surface);color:var(--bs-body-color);transition:border-color .16s ease,color .16s ease; }
        .theme-button:hover { border-color:var(--hd-primary);color:var(--hd-primary); }
        .public-footer { border-top:1px solid var(--bs-border-color);background:var(--hd-surface-soft); }
        [data-reveal] { opacity:0; transform:translateY(22px); transition:opacity .7s ease,transform .7s ease; }
        [data-reveal].is-visible { opacity:1; transform:none; }
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}[data-reveal]{opacity:1;transform:none;transition:none}}
    </style>
    @stack('head')
</head>
<body>
    @yield('body')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
