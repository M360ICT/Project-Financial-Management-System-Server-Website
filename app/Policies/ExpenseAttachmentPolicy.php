<?php

namespace App\Policies;

use App\Models\ExpenseAttachment;
use App\Models\Project;
use App\Models\User;

class ExpenseAttachmentPolicy
{
    public function view(User $user, ExpenseAttachment $attachment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $attachment->project;

        return $project !== null && $user->isAssignedTo($project);
    }

    public function download(User $user, ExpenseAttachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }
}
