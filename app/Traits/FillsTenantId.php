<?php

namespace App\Traits;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Automatically stamps `tenant_id` on newly created rows.
 *
 * The schema declares tenant_id as NOT NULL on the ticket-domain tables, but no
 * caller can be trusted to remember it (services, factories, seeders, …). This
 * hook fills it exactly once, only when it has not been set explicitly:
 *   1. the tenant of the currently authenticated user (multi-tenant isolation), or
 *   2. the shared default tenant (artisan, seeder, guest registration).
 */
trait FillsTenantId
{
    protected static function bootFillsTenantId(): void
    {
        static::creating(function (Model $model) {
            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', Tenancy::currentTenantId());
            }
        });
    }
}