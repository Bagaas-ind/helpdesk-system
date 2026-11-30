@extends('layouts.public')

@section('title', 'HelpDesk — Dukungan IT Enterprise yang Tertata')
@section('meta_description', 'Kelola layanan IT, SLA, tiket, dan tim dukungan dalam satu platform HelpDesk multi-tenant.')

@section('body')
<style>
    .hero-shell{position:relative;overflow:hidden;isolation:isolate;background:linear-gradient(150deg,#151322 0%,#1c1830 55%,#241c44 100%);color:#fff;min-height:690px}
    .hero-shell:before,.hero-shell:after{content:"";position:absolute;z-index:-1;pointer-events:none;filter:blur(2px)}
    .hero-shell:before{width:760px;height:760px;right:-120px;top:-250px;background:radial-gradient(circle,rgba(118,85,217,.5),transparent 66%)}
    .hero-shell:after{width:620px;height:620px;left:-260px;bottom:-380px;background:radial-gradient(circle,rgba(14,165,164,.22),transparent 68%)}
    .hero-grid{position:absolute;inset:0;z-index:-1;opacity:.18;background-image:linear-gradient(rgba(255,255,255,.12) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.12) 1px,transparent 1px);background-size:52px 52px;mask-image:linear-gradient(to bottom,black,transparent 92%)}
    .hero-copy{max-width:680px}.hero-title{font-size:clamp(2.8rem,6vw,5.35rem);line-height:1.04;font-weight:800;letter-spacing:-.065em}
    .hero-title span{color:#b8a6ff}.hero-lead{max-width:590px;color:#c3c6d6;font-size:1.12rem;line-height:1.8}
    .hero-chip{display:inline-flex;align-items:center;gap:.55rem;padding:.5rem .8rem;border:1px solid #ffffff28;background:#ffffff0c;border-radius:999px;color:#ded9ff;font-size:.82rem;font-weight:600}
    .product-window{position:relative;margin-top:2rem;padding:12px;border-radius:20px;background:linear-gradient(145deg,#ffffff38,#ffffff08);border:1px solid #ffffff38;box-shadow:0 35px 100px #0008;transform:perspective(1200px) rotateY(-8deg) rotateX(3deg)}
    .product-screen{min-height:330px;border-radius:13px;background:#f6f7fb;color:#20243a;overflow:hidden}
    .screen-top{height:42px;background:#fff;border-bottom:1px solid #e9eaf0;display:flex;align-items:center;padding:0 14px;gap:6px}
    .screen-dot{width:7px;height:7px;border-radius:50%;background:#d8d9e2}
    .screen-body{display:grid;grid-template-columns:105px 1fr;min-height:285px}
    .screen-side{background:#20213a;padding:15px 10px;color:#a8abc0;font-size:9px}
    .screen-side div{padding:8px 7px;border-radius:6px;margin-bottom:5px}.screen-side .active{background:#7655d9;color:#fff}
    .screen-main{padding:18px}.screen-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}.screen-kpi{background:#fff;border:1px solid #ececf2;border-radius:9px;padding:12px}.screen-kpi b{display:block;font-size:19px}.screen-kpi small{font-size:8px;color:#81869a}
    .screen-table{margin-top:12px;background:#fff;border:1px solid #ececf2;border-radius:9px;padding:12px}.screen-row{display:flex;justify-content:space-between;border-bottom:1px solid #f0f0f4;padding:9px 0;font-size:9px}.screen-row:last-child{border:0}
    .status-pill{padding:4px 7px;border-radius:20px;background:#e9f8ef;color:#27834d;font-size:8px}
    .section-eyebrow{color:var(--hd-primary);font-weight:800;text-transform:uppercase;letter-spacing:.13em;font-size:.75rem}
    .feature-card{height:100%;padding:28px;border:1px solid var(--bs-border-color);border-radius:18px;background:var(--hd-surface);box-shadow:0 2px 6px rgba(24,20,46,.04);transition:transform .25s,border-color .25s,box-shadow .25s}
    .feature-card:hover{transform:translateY(-6px);border-color:#6d4fd666;box-shadow:0 18px 45px #25213a14}
    .feature-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:14px;background:linear-gradient(140deg,#6d4fd61a,#6d4fd608);color:var(--hd-primary);font-size:1.35rem;box-shadow:inset 0 0 0 1px rgba(109,79,214,.14)}
    .solution-band{background:linear-gradient(120deg,#221e3c,#302456 58%,#1e334c);color:#fff;border-radius:24px;overflow:hidden;position:relative;box-shadow:0 24px 60px -20px rgba(40,32,72,.5)}
    .solution-band:after{content:"";position:absolute;width:360px;height:360px;right:-100px;top:-180px;border-radius:50%;background:#9c7aff33;filter:blur(5px)}
    .pricing-card{border:1px solid var(--bs-border-color);border-radius:20px;padding:30px;background:var(--hd-surface);box-shadow:0 2px 6px rgba(24,20,46,.04)}
    .pricing-card.featured{border:2px solid var(--hd-primary);box-shadow:0 18px 50px #6d4fd61f}
    .btn-glass{--bs-btn-color:#fff;--bs-btn-border-color:#ffffff33;--bs-btn-hover-bg:#ffffff14;--bs-btn-hover-color:#fff;--bs-btn-hover-border-color:#ffffff59;--bs-btn-border-radius:12px;--bs-btn-padding-x:1.35rem;--bs-btn-padding-y:.72rem;font-weight:700;backdrop-filter:blur(8px);background:rgba(255,255,255,.08)}
    @media(max-width:991px){.hero-shell{min-height:auto}.product-window{transform:none;margin:3rem 0 0}.hero-section{padding-top:5rem!important;padding-bottom:5rem!important}}
    @media(max-width:575px){.screen-body{grid-template-columns:70px 1fr}.screen-main{padding:10px}.screen-kpi{padding:8px}.screen-kpi b{font-size:15px}.product-screen{min-height:270px}}
</style>

<nav class="navbar navbar-expand-lg public-nav sticky-top">
    <div class="container py-2">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
            <span class="brand-mark"><i class="bi bi-headset fs-5"></i></span> HelpDesk
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav mx-auto gap-lg-3">
                <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                <li class="nav-item"><a class="nav-link" href="#solusi">Solusi</a></li>
                <li class="nav-item"><a class="nav-link" href="#harga">Harga</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <button type="button" class="theme-button" data-theme-toggle aria-label="Ganti tema" title="Ganti tema"><i class="bi bi-moon-stars" data-theme-icon></i></button>
                @auth
                    <a class="btn btn-hd" href="{{ route('dashboard') }}">Dashboard <i class="bi bi-arrow-up-right ms-1"></i></a>
                @else
                    <a class="btn btn-link text-decoration-none fw-semibold" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-hd" href="{{ route('trial') }}">Coba Gratis <i class="bi bi-arrow-right ms-1"></i></a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<header class="hero-shell">
    <div class="hero-grid"></div>
    <div class="container hero-section py-5">
        <div class="row align-items-center g-5 py-lg-5">
            <div class="col-lg-6">
                <div class="hero-copy">
                    <div class="hero-chip mb-4"><i class="bi bi-stars"></i> IT SERVICE MANAGEMENT, SIMPLIFIED</div>
                    <h1 class="hero-title mb-4">Dukungan IT Enterprise yang <span>tertata dan akuntabel.</span></h1>
                    <p class="hero-lead mb-4">Satukan permintaan layanan, tim teknis, dan pemantauan SLA dalam satu ruang kerja. Lebih sedikit pekerjaan yang terlewat, lebih banyak kendali atas kualitas layanan.</p>
                    <div class="d-flex flex-wrap gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-hd btn-lg">Buka Dashboard <i class="bi bi-arrow-right ms-2"></i></a>
                        @else
                            <a href="{{ route('trial') }}" class="btn btn-hd btn-lg">Mulai uji coba gratis <i class="bi bi-arrow-right ms-2"></i></a>
                            <a href="{{ route('login') }}" class="btn btn-glass btn-lg px-4">Masuk ke akun</a>
                        @endauth
                    </div>
                    <div class="d-flex flex-wrap gap-4 mt-4 small text-white-50">
                        <span><i class="bi bi-check-circle-fill text-success me-2"></i>Multi-tenant workspace</span>
                        <span><i class="bi bi-check-circle-fill text-success me-2"></i>Audit-ready workflow</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="product-window" aria-label="Pratinjau dashboard HelpDesk">
                    <div class="product-screen">
                        <div class="screen-top"><i class="screen-dot"></i><i class="screen-dot"></i><i class="screen-dot"></i><span class="ms-2 small fw-semibold">HelpDesk / Overview</span><span class="ms-auto small text-secondary">● Live workspace</span></div>
                        <div class="screen-body">
                            <aside class="screen-side"><div class="text-white fw-bold mb-3">HELPDESK</div><div class="active">▦ Overview</div><div>▤ Tickets</div><div>◷ SLA Monitor</div><div>♙ Team</div><div>⚙ Settings</div></aside>
                            <div class="screen-main">
                                <div class="d-flex justify-content-between align-items-center mb-3"><div><div class="fw-bold small">Service overview</div><small class="text-secondary" style="font-size:9px">Your support operations at a glance</small></div><span class="badge text-bg-light">This month</span></div>
                                <div class="screen-kpis"><div class="screen-kpi"><small>OPEN TICKETS</small><b>128</b><small class="text-success">↓ 12% this week</small></div><div class="screen-kpi"><small>SLA RESOLVED</small><b>96.8%</b><small class="text-success">↑ 3.2%</small></div><div class="screen-kpi"><small>AVG. RESPONSE</small><b>18m</b><small class="text-success">On target</small></div></div>
                                <div class="screen-table"><div class="d-flex justify-content-between fw-bold small mb-2">Recent requests <span class="text-primary">View all</span></div><div class="screen-row"><span>#HD-2048 &nbsp; VPN access issue</span><span class="status-pill">In progress</span></div><div class="screen-row"><span>#HD-2047 &nbsp; New employee setup</span><span class="status-pill">On track</span></div><div class="screen-row"><span>#HD-2046 &nbsp; Email configuration</span><span class="status-pill">Resolved</span></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<main>
    <section id="fitur" class="py-5">
        <div class="container py-lg-5">
            <div class="text-center mx-auto mb-5" style="max-width:650px" data-reveal>
                <div class="section-eyebrow mb-3">Dibangun untuk tim yang bergerak</div>
                <h2 class="display-6 fw-bold mb-3">Semua proses dukungan, dalam satu kendali.</h2>
                <p class="text-secondary mb-0">Perangkat kerja yang membantu tim IT bekerja konsisten, transparan, dan siap berkembang bersama bisnis.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-reveal><article class="feature-card"><div class="feature-icon mb-4"><i class="bi bi-buildings"></i></div><h3 class="h5 fw-bold">Arsitektur Multi-Tenant</h3><p class="text-secondary mb-0">Kelola organisasi dalam workspace terpisah dengan pengelolaan pengguna dan data yang terstruktur untuk kebutuhan SaaS B2B.</p></article></div>
                <div class="col-md-6 col-lg-4" data-reveal><article class="feature-card"><div class="feature-icon mb-4"><i class="bi bi-stopwatch"></i></div><h3 class="h5 fw-bold">SLA Tracking</h3><p class="text-secondary mb-0">Pantau prioritas dan progres penyelesaian tiket agar tim memahami apa yang perlu ditangani lebih dahulu.</p></article></div>
                <div class="col-md-6 col-lg-4" data-reveal><article class="feature-card"><div class="feature-icon mb-4"><i class="bi bi-diagram-3"></i></div><h3 class="h5 fw-bold">Alur Kerja Terarah</h3><p class="text-secondary mb-0">Bangun proses penanganan yang konsisten melalui penugasan, notifikasi, status tiket, dan jejak aktivitas.</p></article></div>
            </div>
        </div>
    </section>

    <section id="solusi" class="py-5">
        <div class="container pb-lg-5">
            <div class="solution-band p-4 p-lg-5" data-reveal>
                <div class="row align-items-center g-4 position-relative" style="z-index:1">
                    <div class="col-lg-8"><div class="text-uppercase small fw-bold mb-3" style="color:#c5b5ff;letter-spacing:.14em">Satu platform. Tim yang selaras.</div><h2 class="display-6 fw-bold mb-3">Ubah permintaan yang tersebar menjadi layanan yang terukur.</h2><p class="mb-0 text-white-50">Dari laporan pertama hingga penyelesaian, setiap pekerjaan memiliki konteks, pemilik, dan progres yang jelas.</p></div>
                    <div class="col-lg-4 text-lg-end"><a href="{{ route('trial') }}" class="btn btn-light btn-lg rounded-3 fw-bold px-4">Jelajahi HelpDesk <i class="bi bi-arrow-up-right ms-2"></i></a></div>
                </div>
            </div>
        </div>
    </section>

    <section id="harga" class="py-5">
        <div class="container py-lg-4">
            <div class="text-center mb-5" data-reveal><div class="section-eyebrow mb-3">Mulai dengan sederhana</div><h2 class="display-6 fw-bold">Coba sebelum berkomitmen.</h2><p class="text-secondary">Evaluasi alur kerja HelpDesk melalui masa uji coba.</p></div>
            <div class="row justify-content-center"><div class="col-md-8 col-lg-5" data-reveal><div class="pricing-card featured"><span class="badge rounded-pill mb-3" style="background:#6d4fd61a;color:var(--hd-primary)">TRIAL</span><h3 class="h4 fw-bold">Uji Coba 14 Hari</h3><p class="text-secondary">Rasakan pengalaman mengelola dukungan IT dalam workspace Anda sendiri.</p><ul class="list-unstyled my-4"><li class="mb-3"><i class="bi bi-check-circle-fill text-success me-2"></i>Workspace perusahaan tersendiri</li><li class="mb-3"><i class="bi bi-check-circle-fill text-success me-2"></i>Pengelolaan tiket dan tim</li><li class="mb-3"><i class="bi bi-check-circle-fill text-success me-2"></i>Pemantauan aktivitas</li></ul><a href="{{ route('trial') }}" class="btn btn-hd w-100">Mulai uji coba gratis <i class="bi bi-arrow-right ms-2"></i></a></div></div></div>
        </div>
    </section>
</main>

<footer class="public-footer py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-decoration-none" href="{{ route('home') }}"><span class="brand-mark"><i class="bi bi-headset"></i></span> HelpDesk</a>
        <div class="d-flex flex-wrap justify-content-center gap-4 small"><a class="link-secondary text-decoration-none" href="#fitur">Fitur</a><a class="link-secondary text-decoration-none" href="#solusi">Solusi</a><a class="link-secondary text-decoration-none" href="#harga">Harga</a><a class="link-secondary text-decoration-none" href="{{ route('login') }}">Masuk</a></div>
        <span class="small text-secondary">© {{ date('Y') }} HelpDesk. All rights reserved.</span>
    </div>
</footer>
@endsection

