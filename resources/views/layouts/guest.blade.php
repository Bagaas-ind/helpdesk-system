<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Mulai Uji Coba') — {{ config('app.name') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous"><link rel="stylesheet" href="{{ asset('css/app.css') }}">
<style>
body{font-family:Inter,sans-serif;background:var(--bs-tertiary-bg);min-height:100vh}.trial-wrapper{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
.trial-left{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;justify-content:center;padding:clamp(2rem,6vw,6rem);color:#fff;background:radial-gradient(circle at 75% 25%,#7655d966,transparent 38%),linear-gradient(135deg,#141326,#252044)}
.trial-left:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.2;background-image:linear-gradient(#fff1 1px,transparent 1px),linear-gradient(90deg,#fff1 1px,transparent 1px);background-size:42px 42px}
.trial-right{position:relative;display:flex;align-items:center;justify-content:center;padding:3rem clamp(1.5rem,5vw,5rem);background:var(--bs-body-bg)}
.premium-label{font-size:.84rem;font-weight:650;color:var(--bs-body-color);margin-bottom:.45rem}.premium-input{padding:.78rem 1rem;border-radius:11px;border:1px solid var(--bs-border-color);background:var(--bs-tertiary-bg);color:var(--bs-body-color);font-size:.94rem}
.premium-input:focus{background:var(--bs-body-bg);border-color:#7655d9;box-shadow:0 0 0 4px #7655d922}.btn-trial{background:#7655d9;color:white;border:0;border-radius:11px;padding:.85rem 1.2rem;font-weight:700}.btn-trial:hover{background:#6342c4;color:#fff}
.guest-theme{position:absolute;right:1.5rem;top:1.5rem;width:42px;height:42px;border-radius:12px;border:1px solid var(--bs-border-color);background:var(--bs-tertiary-bg);color:var(--bs-body-color)}
@media(max-width:991.98px){.trial-wrapper{grid-template-columns:1fr}.trial-left{padding:3rem 2rem;min-height:320px}.trial-right{padding:2.5rem 1.5rem}}
</style></head><body><div class="trial-wrapper">
<section class="trial-left"><a href="{{ route('home') }}" class="text-white text-decoration-none fw-bold fs-4 mb-5"><i class="bi bi-headset me-2"></i>{{ config('app.name', 'HelpDesk') }}</a>
<div class="text-uppercase small fw-bold mb-3" style="color:#c6b7ff;letter-spacing:.14em">IT service management</div><h1 class="display-5 fw-bolder mb-4" style="font-family:'Plus Jakarta Sans',sans-serif;line-height:1.12;letter-spacing:-.05em">Dukungan IT yang tertata dan akuntabel.</h1>
<p class="lead text-white-50 mb-4">Satu ruang kerja untuk mengelola permintaan, menyelaraskan tim teknis, dan menjaga kualitas layanan.</p>
<ul class="list-unstyled mt-2"><li class="mb-3"><i class="bi bi-check-circle-fill me-3" style="color:#a996ff"></i>Pelacakan tiket dari awal hingga selesai</li><li class="mb-3"><i class="bi bi-check-circle-fill me-3" style="color:#a996ff"></i>Penugasan teknisi dan jejak aktivitas</li><li class="mb-3"><i class="bi bi-check-circle-fill me-3" style="color:#a996ff"></i>Workspace yang siap untuk organisasi</li></ul></section>
<section class="trial-right"><button type="button" class="guest-theme" data-theme-toggle aria-label="Ganti tema"><i class="bi bi-moon-stars" data-theme-icon></i></button><div class="w-100" style="max-width:490px">
<a href="{{ route('home') }}" class="small text-decoration-none text-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke beranda</a><h2 class="h3 fw-bold mt-4 mb-2" style="font-family:'Plus Jakarta Sans',sans-serif">@yield('form-title', 'Ayo Mulai')</h2><p class="text-secondary mb-4">@yield('form-subtitle', 'Isi data diri Anda untuk memulai uji coba.')</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</div></section></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script><script src="{{ asset('js/app.js') }}"></script></body></html>