<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Access\AuthorizationException;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            // Artisan/seeder dapat menentukan tenant secara eksplisit.
            if (app()->runningInConsole()) {
                return;
            }

            $user = Auth::user();

            // Jika tidak ada akun aktif, jangan tampilkan data tenant mana pun.
            if (! $user || ! $user->tenant_id) {
                $builder->whereRaw('1 = 0');
                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                $user->tenant_id
            );
        });

        static::creating(function (Model $model) {
            $user = Auth::user();

            // Saat dijalankan melalui Artisan, tenant harus ditentukan eksplisit.
            if (app()->runningInConsole() || ! $user) {
                return;
            }

            if (! $user->tenant_id) {
                throw new LogicException(
                    'Akun ini belum terhubung dengan tenant.'
                );
            }

            if (
                $model->tenant_id !== null &&
                (int) $model->tenant_id !== (int) $user->tenant_id
            ) {
                throw new AuthorizationException(
                    'Anda tidak diizinkan membuat data untuk tenant lain.'
                );
            }

            $model->tenant_id = $user->tenant_id;
        });
    }
}
