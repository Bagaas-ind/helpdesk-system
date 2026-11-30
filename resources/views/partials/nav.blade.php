@php 
    $u = auth()->user(); 
@endphp

<!-- Brand / Logo -->
<a href="{{ route('dashboard') }}" class="brand text-decoration-none">
    <span class="logo"><i class="bi bi-headset"></i></span>
    <span>{{ $u->tenant?->name ?? config('app.name') }}</span>
</a>

<!-- Menu Navigasi -->
<nav class="hd-nav">
    
    <!-- Dasbor -->
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>{{ __('messages.nav.dashboard') }}
    </a>

    <!-- Tiket -->
    <div class="section">{{ __('messages.nav.tickets') }}</div>
    <a href="{{ route('tickets.index') }}" class="{{ request()->routeIs('tickets.index', 'tickets.show') ? 'active' : '' }}">
        <i class="bi bi-ticket-detailed"></i>
        {{ $u->isEmployee() ? __('messages.nav.my_tickets') : ($u->isTechnician() ? __('messages.nav.assigned_tickets') : __('messages.nav.all_tickets')) }}
    </a>
    @can('create', \App\Models\Ticket::class)
        <a href="{{ route('tickets.create') }}" class="{{ request()->routeIs('tickets.create') ? 'active' : '' }}">
            <i class="bi bi-plus-circle"></i>{{ __('messages.nav.new_ticket') }}
        </a>
    @endcan

    <!-- Administrasi (Hanya Admin) -->
    @if ($u->isAdmin())
        <div class="section">{{ __('messages.nav.administration') }}</div>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>{{ __('messages.nav.users') }}
        </a>
        <a href="{{ route('admin.invitations.index') }}" class="{{ request()->routeIs('admin.invitations.*') ? 'active' : '' }}">
            <i class="bi bi-envelope-plus"></i>{{ __('messages.nav.invitations') }}
        </a>
        <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i>{{ __('messages.nav.categories') }}
        </a>
        <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-line"></i>{{ __('messages.nav.reports') }}
        </a>
        <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">
            <i class="bi bi-shield-check"></i>{{ __('messages.nav.audit_logs') }}
        </a>
        <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i>{{ __('messages.nav.settings') }}
        </a>
    @endif

    <!-- Akun -->
    <div class="section">{{ __('messages.nav.account') }}</div>
    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
        <i class="bi bi-bell"></i>{{ __('messages.nav.notifications') }}
    </a>
    <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
        <i class="bi bi-person-circle"></i>{{ __('messages.nav.profile') }}
    </a>
    
</nav>