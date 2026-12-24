<?php

namespace App\Policies;

use App\Models\DocumentAttachment;
use App\Models\User;

class DocumentAttachmentPolicy
{
    public function download(User $user, DocumentAttachment $attachment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $project = $attachment->project;

        return $project !== null && $user->isAssignedTo($project);
    }
}
