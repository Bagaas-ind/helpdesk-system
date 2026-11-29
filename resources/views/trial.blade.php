@extends('layouts.public')

@section('title', 'Mulai Trial Gratis — HelpDesk')
@section('meta_description', 'Buat workspace HelpDesk perusahaan Anda dan mulai trial gratis selama 14 hari.')

@push('head')
<style>
    .trial-page {
        min-height: 100vh;
        background: #111323;
        color: #fff;
        position: relative;
        overflow: hidden;
    }

    .trial-page::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background:
            radial-gradient(ellipse at 12% 20%, rgba(118,85,217,.22), transparent 42%),
            radial-gradient(ellipse at 88% 75%, rgba(83,105,190,.16), transparent 40%);
    }

    .trial-nav {
        position: relative;
        z-index: 2;
        border-bottom: 1px solid rgba(255,255,255,.09);
        background: rgba(17,19,35,.72);
        backdrop-filter: blur(18px);
    }

    .trial-nav .navbar-brand {
        color: #fff;
        font-weight: 800;
        letter-spacing: -.04em;
    }

    .trial-nav .nav-link {
        color: rgba(255,255,255,.72);
        font-weight: 600;
    }

    .trial-nav .nav-link:hover {
        color: #fff;
    }

    .trial-main {
        position: relative;
        z-index: 1;
        padding: 76px 0 90px;
    }

    .trial-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 9px 14px;
        border: 1px solid rgba(184,166,255,.3);
        border-radius: 100px;
        background: rgba(118,85,217,.13);
        color: #c9bbff;
        font-size: .76rem;
        font-weight: 800;
        letter-spacing: .1em;
    }

    .trial-copy h1 {
        max-width: 620px;
        margin-top: 25px;
        color: #fff;
        font-size: clamp(2.5rem, 5vw, 4.25rem);
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -.055em;
    }

    .trial-copy h1 span {
        color: #b8a6ff;
    }

    .trial-description {
        max-width: 530px;
        margin-top: 23px;
        color: #a9aec2;
        font-size: 1.08rem;
        line-height: 1.85;
    }

    .trial-benefits {
        display: grid;
        gap: 23px;
        margin-top: 42px;
    }

    .trial-benefit {
        display: flex;
        gap: 15px;
        align-items: flex-start;
    }

    .trial-benefit-icon {
        display: grid;
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        place-items: center;
        border: 1px solid rgba(184,166,255,.22);
        border-radius: 13px;
        background: rgba(118,85,217,.15);
        color: #c7b7ff;
        font-size: 1.1rem;
    }

    .trial-benefit h3 {
        margin: 1px 0 5px;
        color: #f4f2ff;
        font-size: .98rem;
        font-weight: 750;
        letter-spacing: -.02em;
    }

    .trial-benefit p {
        margin: 0;
        color: #9299b0;
        font-size: .88rem;
        line-height: 1.65;
    }

    .trial-card {
        padding: 34px;
        border: 1px solid rgba(255,255,255,.12);
        border-radius: 23px;
        background: #fff;
        color: #25263a;
        box-shadow: 0 30px 90px rgba(0,0,0,.3);
    }

    .trial-card h2 {
        margin: 0;
        color: #202136;
        font-size: 1.65rem;
        font-weight: 800;
        letter-spacing: -.045em;
    }

    .trial-card-intro {
        margin: 9px 0 25px;
        color: #73788b;
        font-size: .9rem;
        line-height: 1.7;
    }

    .trial-card .form-label {
        color: #303146;
        font-size: .86rem;
        font-weight: 700;
    }

    .trial-card .form-control,
    .trial-card .form-select {
        min-height: 47px;
        border-color: #e2e3ec;
        border-radius: 10px;
        color: #27283b;
        font-size: .9rem;
        box-shadow: none;
    }

    .trial-card .form-control:focus,
    .trial-card .form-select:focus {
        border-color: #9478e7;
        box-shadow: 0 0 0 3px rgba(118,85,217,.12);
    }

    .trial-card .form-text {
        color: #85899a;
        font-size: .78rem;
    }

    .trial-card .btn-hd {
        min-height: 51px;
    }

    .trial-secure-note {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        color: #777d90;
        font-size: .8rem;
    }

    .trial-secure-note i {
        color: #7655d9;
    }

    .trial-back {
        color: #a9aec2;
        text-decoration: none;
        font-size: .88rem;
        font-weight: 600;
    }

    .trial-back:hover {
        color: #fff;
    }

    @media (max-width: 991.98px) {
        .trial-main {
            padding-top: 52px;
        }

        .trial-copy {
            margin-bottom: 42px;
        }

        .trial-copy h1 {
            max-width: 700px;
        }
    }

    @media (max-width: 575.98px) {
        .trial-main {
            padding: 38px 0 55px;
        }

        .trial-card {
            padding: 24px 19px;
            border-radius: 18px;
        }

        .trial-copy h1 {
            font-size: 2.55rem;
        }
    }
</style>
@endpush

@section('body')
<div class="trial-page">

    <nav class="navbar navbar-expand-lg trial-nav">
        <div class="container py-2">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                <span class="brand-mark">
                    <i class="bi bi-headset"></i>
                </span>
                <span>HelpDesk</span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <a class="trial-back d-none d-sm-inline" href="{{ url('/') }}">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali ke beranda
                </a>
                <a href="{{ url('/login') }}" class="btn btn-outline-light btn-sm rounded-3 px-3">
                    Masuk
                </a>
            </div>
        </div>
    </nav>

    <main class="trial-main">
        <div class="container">
            <div class="row g-5 align-items-center">

                <div class="col-lg-6">
                    <div class="trial-copy">
                        <span class="trial-eyebrow">
                            <i class="bi bi-stars"></i>
                            GRATIS 14 HARI
                        </span>

                        <h1>
                            Kelola dukungan pelanggan dengan
                            <span>lebih terstruktur.</span>
                        </h1>

                        <p class="trial-description">
                            Mulai bangun workspace perusahaan Anda.
                            Kelola tiket, tim support, dan SLA dalam
                            satu platform HelpDesk yang terintegrasi.
                        </p>

                        <div class="trial-benefits">
                            <div class="trial-benefit">
                                <div class="trial-benefit-icon">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <div>
                                    <h3>Trial gratis selama 14 hari</h3>
                                    <p>Mulai eksplorasi platform tanpa biaya di awal.</p>
                                </div>
                            </div>

                            <div class="trial-benefit">
                                <div class="trial-benefit-icon">
                                    <i class="bi bi-buildings"></i>
                                </div>
                                <div>
                                    <h3>Workspace khusus perusahaan</h3>
                                    <p>Data dan operasional setiap perusahaan terisolasi.</p>
                                </div>
                            </div>

                            <div class="trial-benefit">
                                <div class="trial-benefit-icon">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <div>
                                    <h3>Verifikasi akun administrator</h3>
                                    <p>Lapisan verifikasi email untuk membantu menjaga keamanan akun.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="trial-card">
                        <div class="mb-4">
                            <div class="text-uppercase fw-bold mb-2" style="color:#7655d9;font-size:.72rem;letter-spacing:.12em">
                                MULAI SEKARANG
                            </div>
                            <h2>Buat workspace Anda</h2>
                            <p class="trial-card-intro">
                                Lengkapi informasi berikut untuk membuat akun perusahaan dan memulai trial.
                            </p>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success small" role="alert">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if (session('warning'))
                            <div class="alert alert-warning small" role="alert">
                                {{ session('warning') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger small" role="alert">
                                <strong>Periksa kembali data Anda.</strong>
                                <ul class="mb-0 mt-2 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @include('partials.trial-form')
                    </div>

                    <p class="text-center mt-4 mb-0" style="color:#9299b0;font-size:.8rem">
                        <i class="bi bi-lock me-1"></i>
                        Informasi pendaftaran Anda dikirim melalui koneksi aplikasi.
                    </p>
                </div>

            </div>
        </div>
    </main>
</div>
@endsection
