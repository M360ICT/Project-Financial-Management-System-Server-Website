<?php

namespace App\Policies;

use App\Models\FundDisbursement;
use App\Models\Project;
use App\Models\User;

class FundDisbursementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAccountant();
    }

    public function view(User $user, FundDisbursement $fundDisbursement): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundDisbursement->project;

        return $project !== null && $user->isAssignedTo($project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function confirmReceipt(User $user, FundDisbursement $fundDisbursement): bool
    {
        if ($fundDisbursement->received_at !== null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundDisbursement->project;

        return $project !== null && $user->isAssignedTo($project);
    }
}
