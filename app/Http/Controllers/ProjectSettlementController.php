<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\SettlementStatus;
use App\Http\Requests\StoreProjectSettlementRequest;
use App\Models\Project;
use App\Models\ProjectSettlement;
use App\Services\AuditTrailService;
use App\Services\ProjectMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProjectSettlementController extends Controller
{
    public function __construct(
        private readonly ProjectMetricsService $metricsService,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreProjectSettlementRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', [ProjectSettlement::class, $project]);

        $validated = $request->validated();
        $admin = $request->user();
        $closeProject = (bool) ($validated['close_project'] ?? false);
        $metrics = $this->metricsService->forProject($project);

        $settlement = DB::transaction(function () use ($project, $admin, $validated, $closeProject, $metrics): ProjectSettlement {
            $existing = ProjectSettlement::query()->where('project_id', $project->id)->lockForUpdate()->first();
            $status = $closeProject ? SettlementStatus::Closed : SettlementStatus::Approved;

            $payload = [
                'prepared_by' => $existing?->prepared_by ?? $admin->id,
                'approved_by' => $admin->id,
                'total_disbursed' => $metrics['total_disbursed'],
                'total_spent' => $metrics['total_expensed'],
                'total_returned' => $metrics['total_returned'],
                'variance_amount' => $metrics['remaining_balance'],
                'status' => $status->value,
                'closing_notes' => isset($validated['closing_notes']) && trim((string) $validated['closing_notes']) !== ''
                    ? trim((string) $validated['closing_notes'])
                    : null,
                'settled_at' => now(),
            ];

            if ($existing !== null) {
                $existing->update($payload);
                $settlement = $existing;
            } else {
                $settlement = ProjectSettlement::query()->create(array_merge($payload, [
                    'settlement_number' => $this->generateSettlementNumber($project),
                    'project_id' => $project->id,
                ]));
            }

            if ($closeProject) {
                $project->update([
                    'status' => ProjectStatus::Closed->value,
                    'closed_at' => $project->closed_at ?? now(),
                ]);
            }

            return $settlement;
        });

        $this->auditTrail->record(
            actor: $admin,
            action: $closeProject ? 'project.settled_and_closed' : 'project.settlement_approved',
            auditable: $settlement,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'settlement_number' => $settlement->settlement_number,
                'total_disbursed' => (string) $settlement->total_disbursed,
                'total_spent' => (string) $settlement->total_spent,
                'total_returned' => (string) $settlement->total_returned,
                'variance_amount' => (string) $settlement->variance_amount,
                'status' => $settlement->status->value,
            ],
            request: $request,
        );

        return back()->with('success', $closeProject
            ? "Project settled ({$settlement->settlement_number}) and financially closed."
            : "Project settlement {$settlement->settlement_number} approved.");
    }

    private function generateSettlementNumber(Project $project): string
    {
        do {
            $candidate = sprintf('SET-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (ProjectSettlement::query()->where('settlement_number', $candidate)->exists());

        return $candidate;
    }
}
