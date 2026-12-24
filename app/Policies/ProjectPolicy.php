<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAccountant();
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function manageAssignments(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function uploadAttachment(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }
}
