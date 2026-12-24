<?php

namespace App\Notifications;

use App\Enums\ReviewDecision;
use App\Models\FundRequisition;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RequisitionReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly FundRequisition $requisition,
        public readonly ReviewDecision $decision,
        public readonly User $reviewedBy,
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
        $decisionText = match ($this->decision) {
            ReviewDecision::Approved => sprintf(
                'approved (%s %s)',
                $project?->currency ?? 'BDT',
                number_format((float) $this->requisition->approved_amount, 2),
            ),
            ReviewDecision::ReturnedForRevision => 'returned for revision',
            ReviewDecision::Rejected => 'rejected',
        };

        return [
            'requisition_id' => $this->requisition->id,
            'requisition_number' => $this->requisition->requisition_number,
            'project_id' => $this->requisition->project_id,
            'decision' => $this->decision->value,
            'message' => sprintf(
                'Your requisition %s was %s by %s.',
                $this->requisition->requisition_number,
                $decisionText,
                $this->reviewedBy->name,
            ),
            'url' => route('requisitions.index', ['requisition' => $this->requisition->id], false),
        ];
    }
}
