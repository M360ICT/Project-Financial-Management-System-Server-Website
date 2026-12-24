<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Project;
use App\Services\ProjectMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ProjectMetricsService $metricsService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $metrics = $this->metricsService->forUser($user);

        $recentProjects = Project::query()
            ->visibleTo($user)
            ->withCount('activeAssignments')
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (Project $project): array {
                return [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'client_name' => $project->client_name,
                    'allocated_budget' => (string) $project->allocated_budget,
                    'currency' => $project->currency,
                    'status' => $project->status->value,
                    'status_label' => $project->status->label(),
                    'active_assignments_count' => $project->active_assignments_count,
                    'metrics' => $this->metricsService->forProject($project),
                ];
            })
            ->values()
            ->all();

        $recentAuditLogs = AuditLog::query()
            ->visibleTo($user)
            ->with(['actor:id,name,role', 'project:id,code,name'])
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name ?? 'System',
                'actor_role' => $log->actor_role,
                'project' => $log->project ? [
                    'id' => $log->project->id,
                    'code' => $log->project->code,
                    'name' => $log->project->name,
                ] : null,
                'created_at' => $log->created_at?->toIso8601String(),
                'created_at_human' => $log->created_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        return Inertia::render('Dashboard/Index', [
            'scope' => $user->role === UserRole::Admin ? 'global' : 'assigned_projects',
            'metrics' => $metrics,
            'recentProjects' => $recentProjects,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
