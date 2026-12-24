<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentRole;
use App\Http\Requests\StoreProjectAssignmentRequest;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use App\Notifications\ProjectAssignedNotification;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectAssignmentController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreProjectAssignmentRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manageAssignments', $project);

        $validated = $request->validated();
        $assignmentRole = (string) ($validated['assignment_role'] ?? AssignmentRole::Accountant->value);

        /** @var User $accountant */
        $accountant = User::query()->findOrFail($validated['user_id']);

        $assignment = ProjectAssignment::query()->updateOrCreate(
            [
                'project_id' => $project->id,
                'user_id' => $accountant->id,
            ],
            [
                'assigned_by' => $request->user()->id,
                'assignment_role' => $assignmentRole,
                'is_active' => true,
                'assigned_at' => now(),
                'revoked_at' => null,
            ],
        );

        $accountant->notify(new ProjectAssignedNotification(
            project: $project,
            assignmentRole: $assignmentRole,
            assignedBy: $request->user(),
        ));

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'project.accountant_assigned',
            auditable: $assignment,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'user_id' => $accountant->id,
                'accountant_name' => $accountant->name,
                'accountant_email' => $accountant->email,
                'assignment_role' => $assignmentRole,
            ],
            request: $request,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "{$accountant->name} has been assigned to {$project->code}.");
    }

    public function destroy(Request $request, Project $project, ProjectAssignment $projectAssignment): RedirectResponse
    {
        Gate::authorize('manageAssignments', $project);

        abort_unless($projectAssignment->project_id === $project->id, 404);

        $projectAssignment->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'project.accountant_revoked',
            auditable: $projectAssignment,
            projectId: $project->id,
            oldValues: ['is_active' => true],
            newValues: [
                'is_active' => false,
                'user_id' => $projectAssignment->user_id,
            ],
            request: $request,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project assignment revoked.');
    }
}
