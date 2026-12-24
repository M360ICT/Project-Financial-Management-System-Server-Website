<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectSettlement;
use App\Models\User;

class ProjectSettlementPolicy
{
    public function manage(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ProjectSettlement $settlement): bool
    {
        return $user->isAdmin() || ($settlement->project !== null && $user->isAssignedTo($settlement->project));
    }
}
