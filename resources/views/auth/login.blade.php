<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.auth.sign_in') }} - HelpDesk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .login-right { background: var(--bs-body-bg) !important; color: var(--bs-body-color); }
        .login-theme { position:absolute;top:1.25rem;right:1.25rem;z-index:2;width:42px;height:42px;border-radius:12px;border:1px solid var(--bs-border-color);background:var(--bs-tertiary-bg);color:var(--bs-body-color); }
        .login-right .form-control { background:var(--bs-tertiary-bg);color:var(--bs-body-color);border-color:var(--bs-border-color); }
        .split-left {
            background-color:#1e1e2f;
            background-image:radial-gradient(circle at 80% 20%,rgba(118,85,217,.22),transparent 35%),linear-gradient(135deg,#1e1e2f 0%,#2a2a40 100%);
            min-height:100vh; position:relative; isolation:isolate; overflow:hidden;
        }
        .split-left:before { content:''; position:absolute; inset:0; z-index:-1; opacity:.16; background-image:linear-gradient(rgba(255,255,255,.12) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.12) 1px,transparent 1px); background-size:42px 42px; }
        .serif-title {
            font-family: 'Georgia', serif; /* Font elegan untuk judul besar */
            line-height: 1.2;
        }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        
        <!-- SISI KIRI (Informasi & Branding) -->
        <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-center p-5 text-white split-left">
            <div class="mb-5">
                <div class="bg-primary rounded-3 mb-3" style="width: 50px; height: 50px; background-color: #8b5cf6 !important;"></div>
                <h4 class="fw-bold">HelpDesk</h4>
            </div>
            
            <h1 class="display-4 fw-bold mb-5 serif-title">Dukungan IT yang tertata dan akuntabel.</h1>
            
            <ul class="list-unstyled fs-5 mt-4 opacity-75">
                <li class="mb-4 d-flex align-items-start">
                    <i class="bi bi-check-circle-fill text-primary me-3 mt-1" style="color: #8b5cf6 !important;"></i> 
                    <span>Laporkan masalah dan pantau hingga selesai</span>
                </li>
                <li class="mb-4 d-flex align-items-start">
                    <i class="bi bi-check-circle-fill text-primary me-3 mt-1" style="color: #8b5cf6 !important;"></i> 
                    <span>Teknisi yang ditugaskan dengan jejak audit lengkap</span>
                </li>
                <li class="mb-4 d-flex align-items-start">
                    <i class="bi bi-check-circle-fill text-primary me-3 mt-1" style="color: #8b5cf6 !important;"></i> 
                    <span>Tersedia dalam Bahasa Indonesia dan Inggris</span>
                </li>
            </ul>
        </div>

        <!-- SISI KANAN (Form Login) -->
        <div class="col-lg-6 d-flex flex-column justify-content-center align-items-center p-4 login-right position-relative">
            <button type="button" class="login-theme" data-theme-toggle aria-label="Ganti tema"><i class="bi bi-moon-stars" data-theme-icon></i></button>
            <div class="w-100" style="max-width: 420px;">
                
                <!-- Tombol Bahasa -->
                <div class="d-flex justify-content-end mb-4 gap-2">
                    <a href="#" class="btn btn-sm btn-outline-secondary px-3">ID</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary px-3">EN</a>
                </div>

                <h1 class="h3 fw-bold mb-2">{{ __('messages.auth.sign_in') }}</h1>
                <p class="text-muted mb-4">{{ __('messages.auth.sign_in_subtitle') }}</p>

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="email">{{ __('validation.attributes.email') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus autocomplete="username" placeholder="admin@gmail.com">
                        <x-field-error name="email" />
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label fw-semibold" for="password">{{ __('validation.attributes.password') }}</label>
                            <a href="{{ route('password.request') }}" class="small text-decoration-none">{{ __('messages.auth.forgot_password') }}</a>
                        </div>
                        <input id="password" type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" required autocomplete="current-password" placeholder="••••••••">
                        <x-field-error name="password" />
                    </div>

                    <!-- Remember Me -->
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label text-muted" for="remember">{{ __('messages.auth.remember_me') }}</label>
                    </div>

                    <!-- Submit Button -->
                    <button class="btn btn-primary btn-lg w-100 fw-bold" type="submit" style="background-color: #8b5cf6; border-color: #8b5cf6;">
                        {{ __('messages.auth.sign_in') }}
                    </button>
                </form>

                <!-- Google Login -->
                @if (config('services.google.client_id'))
                    <div class="text-center text-muted my-4 small">{{ __('messages.auth.or') }}</div>
                    <a href="{{ route('google.redirect') }}" class="btn btn-outline-secondary w-100 btn-lg">
                        <i class="bi bi-google me-2"></i>{{ __('messages.auth.google_sign_in') }}
                    </a>
                @endif

                <!-- Register Link -->
                @if (\App\Models\Setting::bool('allow_registration'))
                    <p class="text-center mt-4 mb-0">{{ __('messages.auth.no_account') }} <a href="{{ route('register') }}" class="text-decoration-none fw-bold">{{ __('messages.auth.register') }}</a></p>
                @endif

            </div>
        </div>

    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>