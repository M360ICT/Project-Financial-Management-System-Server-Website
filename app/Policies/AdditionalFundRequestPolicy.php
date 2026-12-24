<?php

namespace App\Policies;

use App\Models\AdditionalFundRequest;
use App\Models\Project;
use App\Models\User;

class AdditionalFundRequestPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }

    public function review(User $user, AdditionalFundRequest $additionalFundRequest): bool
    {
        return $user->isAdmin();
    }
}
