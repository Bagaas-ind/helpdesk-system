<?php

namespace App\Providers;

use App\Events\TicketCommentAdded;
use App\Events\TicketCreated;
use App\Events\TicketStatusChanged;
use App\Listeners\SendTicketNotifications;
use App\Models\Ticket;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Schema::defaultStringLength(191); // safe for older MariaDB/XAMPP builds

        Gate::policy(Ticket::class, TicketPolicy::class);

        Event::listen(TicketCreated::class, [SendTicketNotifications::class, 'onCreated']);
        Event::listen(TicketStatusChanged::class, [SendTicketNotifications::class, 'onStatusChanged']);
        Event::listen(TicketCommentAdded::class, [SendTicketNotifications::class, 'onComment']);
    }
}
