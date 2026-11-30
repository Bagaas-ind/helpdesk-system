<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
@php
    $u = auth()->user();
    $unread = $u->unreadNotifications()->count();
    $latest = $u->notifications()->limit(6)->get();
@endphp
<body>

<div class="d-flex w-100" style="min-height: 100vh;">
    <!-- SIDEBAR DESKTOP -->
    <aside class="hd-sidebar d-none d-lg-block">
        @include('partials.nav')
    </aside>

    <!-- SIDEBAR MOBILE (Offcanvas) -->
    <div class="offcanvas offcanvas-start hd-offcanvas" tabindex="-1" id="mobileNav">
        <div class="offcanvas-header border-bottom border-dark">
            <h5 class="offcanvas-title fw-bold">Menu</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            @include('partials.nav')
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="hd-main d-flex flex-column w-100">
        <!-- TOPBAR -->
        <header class="hd-topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileNav">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-lg-flex align-items-center gap-2">
                    <span class="hd-org-chip"><i class="bi bi-building me-1"></i>{{ \App\Models\Setting::get('org_name', config('app.name')) }}</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <!-- Theme Toggle -->
                <button type="button" class="btn btn-icon" data-theme-toggle title="Toggle theme">
                    <i class="bi bi-moon-stars" data-theme-icon></i>
                </button>
                
                <!-- Lang Switch -->
                <x-lang-switch />

                <!-- NOTIFIKASI -->
                <div class="dropdown">
                    <button class="btn btn-icon position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        <i class="bi bi-bell"></i>
                        @if ($unread)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem; transform: translate(-30%, -30%) !important;">
                                {{ $unread > 99 ? '99+' : $unread }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 notification-panel">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong class="small fw-bold">{{ __('messages.nav.notifications') }}</strong>
                            @if ($unread)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:.75rem;">{{ __('messages.notifications.mark_all') }}</button>
                                </form>
                            @endif
                        </div>
                        <div style="max-height: 320px; overflow-y: auto;">
                            @forelse ($latest as $n)
                                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                    @csrf
                                    <button class="dropdown-item py-2 text-wrap border-bottom {{ $n->read_at ? '' : 'notification-unread fw-semibold' }}">
                                        <div class="small text-navy mb-1">{{ __('messages.notify.'.($n->data['event'] ?? 'comment').'.title') }} · {{ $n->data['reference'] ?? '' }}</div>
                                        <div class="small text-muted-2 text-truncate">{{ $n->data['subject'] ?? '' }}</div>
                                        <div class="text-muted-2 mt-1" style="font-size:.7rem;"><i class="bi bi-clock me-1"></i>{{ $n->created_at->diffForHumans() }}</div>
                                    </button>
                                </form>
                            @empty
                                <div class="empty-state py-4"><i class="bi bi-bell-slash"></i><small>{{ __('messages.notifications.empty') }}</small></div>
                            @endforelse
                        </div>
                        <a href="{{ route('notifications.index') }}" class="dropdown-item text-center small py-2 fw-bold text-primary border-top">{{ __('messages.notifications.view_all') }}</a>
                    </div>
                </div>

                <!-- PROFIL -->
                <div class="dropdown">
                    <button class="btn btn-light profile-trigger d-flex align-items-center gap-2 border-0 p-1 pe-2 rounded-pill" data-bs-toggle="dropdown">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        <span class="d-none d-md-inline text-start lh-sm">
                            <span class="d-block fw-bold small text-navy">{{ $u->name }}</span>
                            <span class="d-block text-muted-2" style="font-size:.72rem">{{ $u->role->label() }}</span>
                        </span>
                        <i class="bi bi-chevron-down text-muted-2 ms-1" style="font-size:.7rem;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2 text-muted-2"></i>{{ __('messages.nav.profile') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('messages.nav.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- KONTEN HALAMAN -->
        <main class="hd-content flex-grow-1">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>