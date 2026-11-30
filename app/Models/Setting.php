<?php

namespace App\Models;

use App\Traits\FillsTenantId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use FillsTenantId;

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    public const DEFAULTS = [
        'org_name' => 'HelpDesk',
        'support_email' => '',
        'allow_registration' => '1',
        'allowed_email_domain' => '',
        'default_locale' => 'id',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all_();

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function bool(string $key): bool
    {
        return (string) static::get($key) === '1';
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        Cache::forget('helpdesk.settings');
    }

    /** @return array<string, string|null> */
    public static function all_(): array
    {
        return Cache::remember('helpdesk.settings', 300, fn () => static::query()->pluck('value', 'key')->all());
    }
}
