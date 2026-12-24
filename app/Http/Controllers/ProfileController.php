<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Project;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function show(Request $request): Response
    {
        $user = $request->user();

        $assignedProjects = $user->activeAssignedProjects()
            ->orderBy('projects.code')
            ->get(['projects.id', 'projects.code', 'projects.name', 'projects.status', 'projects.currency', 'projects.allocated_budget'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'status_label' => $project->status->label(),
                'currency' => $project->currency,
                'allocated_budget' => (string) $project->allocated_budget,
                'assignment_role' => $project->pivot?->assignment_role,
            ])
            ->values()
            ->all();

        return Inertia::render('Profile/Show', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role instanceof UserRole ? $user->role->value : (string) $user->role,
                'role_label' => $user->role instanceof UserRole ? $user->role->label() : ucfirst((string) $user->role),
                'phone' => $user->phone,
                'designation' => $user->designation,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at?->toDateString(),
            ],
            'assignedProjects' => $assignedProjects,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $oldValues = [
            'name' => $user->name,
            'phone' => $user->phone,
            'designation' => $user->designation,
        ];

        $user->update($validated);

        $this->auditTrail->record(
            actor: $user,
            action: 'profile.updated',
            auditable: $user,
            projectId: null,
            oldValues: $oldValues,
            newValues: $validated,
            request: $request,
        );

        return redirect()
            ->route('profile.show')
            ->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        $this->auditTrail->record(
            actor: $user,
            action: 'profile.password_updated',
            auditable: $user,
            projectId: null,
            oldValues: null,
            newValues: ['updated' => true],
            request: $request,
        );

        return redirect()
            ->route('profile.show')
            ->with('success', 'Password updated successfully.');
    }
}
