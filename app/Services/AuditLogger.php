<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Central audit trail. Never stores secrets: any metadata key that looks sensitive is redacted.
 */
class AuditLogger
{
    private const SENSITIVE = ['password', 'pass', 'otp', 'code', 'token', 'secret', 'api_key', 'authorization', 'cookie', 'remember'];

    public function log(string $action, ?User $actor = null, ?Model $subject = null, array $metadata = []): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata ? $this->sanitize($metadata) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    public function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            } elseif (is_string($value) && mb_strlen($value) > 500) {
                $data[$key] = mb_substr($value, 0, 500).'…';
            }
        }

        return $data;
    }

    private function isSensitive(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SENSITIVE as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
