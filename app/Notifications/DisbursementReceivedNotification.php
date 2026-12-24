<?php

namespace App\Notifications;

use App\Models\FundDisbursement;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DisbursementReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly FundDisbursement $disbursement,
        public readonly User $receivedBy,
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
        $project = $this->disbursement->project;

        return [
            'disbursement_id' => $this->disbursement->id,
            'disbursement_number' => $this->disbursement->disbursement_number,
            'project_id' => $this->disbursement->project_id,
            'message' => sprintf(
                '%s confirmed receipt of %s %s (%s) for %s.',
                $this->receivedBy->name,
                $project?->currency ?? 'BDT',
                number_format((float) $this->disbursement->amount, 2),
                $this->disbursement->disbursement_number,
                $project?->name ?? 'Project',
            ),
            'url' => route('projects.show', $this->disbursement->project_id, false),
        ];
    }
}
