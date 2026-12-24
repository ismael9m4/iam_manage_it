<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    private static array $sensitivePatterns = [
        'password', 'password_confirmation', 'current_password',
        'secret', 'token', 'app_key', 'api_key', 'private_key',
        'credit_card', 'cvv', 'ssn',
        // D09 (F9-C): documentos de identidad redactados en auditoría.
        'dni', 'cuit', 'tax_id', 'affiliation_number',
    ];

    public static function log(
        string $action,
        ?string $module = null,
        ?object $subject = null,
        ?array $valuesBefore = null,
        ?array $valuesAfter = null,
        ?string $reason = null,
        ?Request $request = null,
    ): AuditLog {
        $user = $request?->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'actor_type' => $user ? 'user' : 'system',
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->id,
            'values_before' => $valuesBefore ? static::filterSensitive($valuesBefore) : null,
            'values_after' => $valuesAfter ? static::filterSensitive($valuesAfter) : null,
            'reason' => $reason,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit($request->userAgent(), 500) : null,
        ]);
    }

    /**
     * Versión con actor explícito: necesaria cuando la acción no nace de una
     * petición web autenticada (webhook de Google Chat, comandos Artisan).
     */
    public static function logActor(
        string $action,
        string $module,
        ?object $subject,
        ?User $actor,
        ?array $valuesAfter = null,
        ?string $reason = null,
        ?Request $request = null,
    ): AuditLog {
        $resolved = $actor ?? $request?->user();

        return AuditLog::create([
            'user_id' => $resolved?->id,
            'actor_type' => $resolved ? 'user' : 'system',
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->id,
            'values_before' => null,
            'values_after' => $valuesAfter ? static::filterSensitive($valuesAfter) : null,
            'reason' => $reason,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit($request->userAgent(), 500) : null,
        ]);
    }

    public static function logCreated(object $model, ?Request $request = null): AuditLog
    {
        return static::log(
            action: 'created',
            module: static::extractModule($model),
            subject: $model,
            valuesAfter: $model->getAttributes(),
            request: $request,
        );
    }

    public static function logUpdated(object $model, array $old, ?Request $request = null): AuditLog
    {
        return static::log(
            action: 'updated',
            module: static::extractModule($model),
            subject: $model,
            valuesBefore: $old,
            valuesAfter: $model->getAttributes(),
            request: $request,
        );
    }

    public static function logDeleted(object $model, ?Request $request = null): AuditLog
    {
        return static::log(
            action: 'deleted',
            module: static::extractModule($model),
            subject: $model,
            valuesBefore: $model->getAttributes(),
            request: $request,
        );
    }

    protected static function extractModule(object $model): string
    {
        $class = class_basename($model);

        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $class));
    }

    /**
     * Filter sensitive fields from audit data.
     * Replaces sensitive values with '[REDACTED]'.
     */
    protected static function filterSensitive(array $data): array
    {
        $filtered = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower($key);
            $isSensitive = false;
            foreach (static::$sensitivePatterns as $pattern) {
                if (str_contains($lowerKey, strtolower($pattern))) {
                    $isSensitive = true;
                    break;
                }
            }
            $filtered[$key] = $isSensitive ? '[REDACTED]' : $value;
        }

        return $filtered;
    }
}
