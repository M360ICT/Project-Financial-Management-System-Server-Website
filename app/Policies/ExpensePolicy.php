<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\Project;
use App\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAccountant();
    }

    public function view(User $user, Expense $expense): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $expense->project;

        return $project !== null && $user->isAssignedTo($project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isAssignedTo($project);
    }

    public function uploadAttachment(User $user, Expense $expense): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $expense->project;

        return $project !== null && $user->isAssignedTo($project);
    }

    public function verify(User $user, Expense $expense): bool
    {
        return $user->isAdmin();
    }

    public function resubmit(User $user, Expense $expense): bool
    {
        if ($expense->status !== \App\Enums\ExpenseStatus::Flagged) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $project = $expense->project;

        return $project !== null
            && (int) $expense->recorded_by === (int) $user->id
            && $user->isAssignedTo($project);
    }
}
