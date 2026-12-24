<?php

namespace App\Policies;

use App\Models\FundReturn;
use App\Models\Project;
use App\Models\User;

class FundReturnPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }

    public function review(User $user, FundReturn $fundReturn): bool
    {
        return $user->isAdmin();
    }
}
