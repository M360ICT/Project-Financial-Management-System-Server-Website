<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        $user = $request->user();
        $action = trim((string) $request->query('action', ''));
        $projectId = $request->filled('project_id') ? (int) $request->query('project_id') : null;

        if ($projectId !== null) {
            $project = Project::query()->find($projectId);
            if ($project !== null && ! $user->isAdmin() && ! $user->isAssignedTo($project)) {
                abort(403, 'You do not have permission to view audit logs for this project.');
            }
            if ($project === null) {
                $projectId = null;
            }
        }

        $auditLogs = AuditLog::query()
            ->visibleTo($user)
            ->with(['actor:id,name,email,role', 'project:id,code,name'])
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($projectId !== null, fn ($q) => $q->where('project_id', $projectId))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name ?? 'System',
                'actor_email' => $log->actor?->email,
                'actor_role' => $log->actor_role,
                'project' => $log->project ? [
                    'id' => $log->project->id,
                    'code' => $log->project->code,
                    'name' => $log->project->name,
                ] : null,
                'auditable_type' => $log->auditable_type ? class_basename($log->auditable_type) : null,
                'auditable_id' => $log->auditable_id,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
                'created_at_human' => $log->created_at?->diffForHumans(),
            ]);

        $availableActions = AuditLog::query()
            ->visibleTo($user)
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values()
            ->all();

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
            ])
            ->values()
            ->all();

        return Inertia::render('AuditLogs/Index', [
            'auditLogs' => $auditLogs,
            'filters' => [
                'action' => $action,
                'project_id' => $projectId,
            ],
            'availableActions' => $availableActions,
            'projects' => $projects,
        ]);
    }
}
