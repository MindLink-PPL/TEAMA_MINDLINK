<?php

namespace App\Services;

use App\Models\DataAccessAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DataAccessAuditService
{
    /**
     * Record a sensitive data access event without storing clinical content or PII payloads.
     */
    public function log(
        Request $request,
        string $action,
        string $resourceType,
        ?string $resourceRef = null,
        string $outcome = 'allowed',
        ?string $contextSummary = null,
        ?User $fallbackActor = null
    ): ?DataAccessAuditLog {
        if (! Schema::hasTable('data_access_audit_logs')) {
            return null;
        }

        /** @var User|null $actor */
        $actor = $request->user() ?? $fallbackActor;
        $actorRole = $actor ? $actor->role_string : 'guest';
        $actorLabel = $actor
            ? ucfirst($actorRole) . ' • ' . Str::limit((string) $actor->name, 60)
            : 'Unauthenticated Guest';

        return DataAccessAuditLog::create([
            'actor_id' => $actor?->id,
            'actor_role' => $actorRole,
            'actor_label' => Str::limit($actorLabel, 120),
            'action' => Str::limit($action, 80),
            'resource_type' => Str::limit($resourceType, 80),
            'resource_ref' => $resourceRef !== null ? Str::limit($resourceRef, 100) : null,
            'outcome' => in_array($outcome, ['allowed', 'denied'], true) ? $outcome : 'allowed',
            'http_method' => strtoupper(Str::limit($request->method(), 10, '')),
            'route_name' => $request->route()?->getName() ? Str::limit((string) $request->route()->getName(), 120) : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? Str::limit((string) $request->userAgent(), 255) : null,
            'context_summary' => $contextSummary !== null ? Str::limit($contextSummary, 255) : null,
            'accessed_at' => now(),
        ]);
    }
}
