<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditTrailService
{
    /**
     * Append an immutable entry to the audit trail.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?User $actor,
        string $action,
        ?Model $auditable = null,
        ?int $projectId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): AuditLog {
        $resolvedRequest = $request ?? (! app()->runningInConsole() && app()->bound('request') ? request() : null);

        $actorRole = null;
        if ($actor !== null) {
            $actorRole = $actor->role instanceof UserRole
                ? $actor->role->value
                : (string) $actor->role;
        }

        $resolvedProjectId = $projectId;
        if ($resolvedProjectId === null && $auditable !== null) {
            if ($auditable instanceof \App\Models\Project) {
                $resolvedProjectId = (int) $auditable->getKey();
            } elseif (isset($auditable->project_id)) {
                $resolvedProjectId = (int) $auditable->project_id;
            }
        }

        $userAgent = $resolvedRequest?->userAgent();

        return AuditLog::query()->create([
            'actor_id' => $actor?->getKey(),
            'actor_role' => $actorRole,
            'project_id' => $resolvedProjectId,
            'action' => $action,
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 512) : null,
            'created_at' => now(),
        ]);
    }
}
