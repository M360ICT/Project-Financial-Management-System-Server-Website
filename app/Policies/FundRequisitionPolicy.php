<?php

namespace App\Policies;

use App\Models\FundRequisition;
use App\Models\Project;
use App\Models\User;

class FundRequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAccountant();
    }

    public function view(User $user, FundRequisition $fundRequisition): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundRequisition->project;

        return $project !== null && $user->isAssignedTo($project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->isAccountant() && $user->isAssignedTo($project);
    }

    public function update(User $user, FundRequisition $fundRequisition): bool
    {
        if ($fundRequisition->status !== \App\Enums\RequisitionStatus::Draft) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundRequisition->project;

        return $project !== null
            && (int) $fundRequisition->requested_by === (int) $user->id
            && $user->isAssignedTo($project);
    }

    public function submit(User $user, FundRequisition $fundRequisition): bool
    {
        return $this->update($user, $fundRequisition);
    }

    public function cancel(User $user, FundRequisition $fundRequisition): bool
    {
        if (! in_array($fundRequisition->status, [\App\Enums\RequisitionStatus::Draft, \App\Enums\RequisitionStatus::Submitted], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundRequisition->project;

        return $project !== null
            && (int) $fundRequisition->requested_by === (int) $user->id
            && $user->isAssignedTo($project);
    }

    public function review(User $user, FundRequisition $fundRequisition): bool
    {
        return $user->isAdmin();
    }

    public function uploadAttachment(User $user, FundRequisition $fundRequisition): bool
    {
        if (in_array($fundRequisition->status, [\App\Enums\RequisitionStatus::Rejected, \App\Enums\RequisitionStatus::Cancelled], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $project = $fundRequisition->project;

        return $project !== null && $user->isAssignedTo($project);
    }
}
