<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAccountant();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($auditLog->project_id === null) {
            return false;
        }

        $project = $auditLog->project;

        return $project !== null && $user->isAssignedTo($project);
    }
}
