<?php

namespace App\Notifications;

use App\Models\FundRequisition;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RequisitionSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly FundRequisition $requisition,
        public readonly User $submittedBy,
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
        $project = $this->requisition->project;

        return [
            'requisition_id' => $this->requisition->id,
            'requisition_number' => $this->requisition->requisition_number,
            'project_id' => $this->requisition->project_id,
            'project_code' => $project?->code,
            'requested_amount' => (string) $this->requisition->requested_amount,
            'message' => sprintf(
                '%s submitted requisition %s (%s %s) for %s.',
                $this->submittedBy->name,
                $this->requisition->requisition_number,
                $project?->currency ?? 'BDT',
                number_format((float) $this->requisition->requested_amount, 2),
                $project?->name ?? 'Project',
            ),
            'url' => route('requisitions.index', ['requisition' => $this->requisition->id], false),
        ];
    }
}
