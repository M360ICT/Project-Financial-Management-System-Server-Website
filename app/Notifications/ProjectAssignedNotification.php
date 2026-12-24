<?php

namespace App\Notifications;

use App\Models\Project;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Project $project,
        public readonly string $assignmentRole,
        public readonly User $assignedBy,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'project_id' => $this->project->id,
            'project_code' => $this->project->code,
            'project_name' => $this->project->name,
            'assignment_role' => $this->assignmentRole,
            'assigned_by_name' => $this->assignedBy->name,
            'message' => sprintf(
                'You have been assigned to %s (%s) as %s by %s.',
                $this->project->name,
                $this->project->code,
                str_replace('_', ' ', $this->assignmentRole),
                $this->assignedBy->name,
            ),
            'url' => route('projects.show', $this->project, false),
        ];
    }
}
