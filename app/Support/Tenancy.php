<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

/**
 * Tenancy helpers.
 *
 * Single-source-of-truth for resolving the tenant that new database rows belong to:
 * the tenant of the currently authenticated user, falling back to the shared
 * "default" tenant (used by the seeder, artisan commands and guests that may
 * create rows, e.g. during registration).
 */
class Tenancy
{
    /** Id of the "default" tenant, created lazily on first use. */
    public static function defaultTenantId(): int
    {
        static $cachedId = null;

        // Re-resolve when the cached tenant disappeared (fresh migrations / tests).
        $tenant = $cachedId !== null ? Tenant::find($cachedId) : null;

        if (! $tenant) {
            $tenant = Tenant::query()->where('subdomain', 'default')->first();
        }

        if (! $tenant) {
            $tenant = Tenant::create([
                'name' => 'Default Workspace',
                'subdomain' => 'default',
                'plan' => 'free',
            ]);
        }

        $cachedId = (int) $tenant->id;

        return $cachedId;
    }

    /** Current tenant id: authenticated user's tenant, otherwise the default one. */
    public static function currentTenantId(): int
    {
        return (int) (Auth::user()?->tenant_id ?? 0) ?: static::defaultTenantId();
    }
}