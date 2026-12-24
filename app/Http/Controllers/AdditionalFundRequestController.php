<?php

namespace App\Http\Controllers;

use App\Enums\AdditionalFundStatus;
use App\Http\Requests\ReviewAdditionalFundRequestRequest;
use App\Http\Requests\StoreAdditionalFundRequestRequest;
use App\Models\AdditionalFundRequest;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdditionalFundRequestController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreAdditionalFundRequestRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('create', [AdditionalFundRequest::class, $project]);

        $validated = $request->validated();
        $user = $request->user();
        $requisitionId = isset($validated['fund_requisition_id']) && $validated['fund_requisition_id'] !== ''
            ? (int) $validated['fund_requisition_id']
            : null;

        if ($requisitionId !== null) {
            $exists = FundRequisition::query()
                ->where('project_id', $project->id)
                ->where('id', $requisitionId)
                ->exists();

            if (! $exists) {
                throw ValidationException::withMessages([
                    'fund_requisition_id' => 'Selected requisition does not belong to this project.',
                ]);
            }
        }

        $record = AdditionalFundRequest::query()->create([
            'request_number' => $this->generateRequestNumber($project),
            'project_id' => $project->id,
            'fund_requisition_id' => $requisitionId,
            'requested_by' => $user->id,
            'requested_amount' => number_format((float) $validated['requested_amount'], 2, '.', ''),
            'approved_amount' => null,
            'justification' => trim((string) $validated['justification']),
            'status' => AdditionalFundStatus::Submitted->value,
        ]);

        $this->auditTrail->record(
            actor: $user,
            action: 'additional_fund.submitted',
            auditable: $record,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'request_number' => $record->request_number,
                'requested_amount' => (string) $record->requested_amount,
                'status' => $record->status->value,
            ],
            request: $request,
        );

        return back()->with('success', "Additional fund request {$record->request_number} submitted.");
    }

    public function review(ReviewAdditionalFundRequestRequest $request, AdditionalFundRequest $additionalFundRequest): RedirectResponse
    {
        Gate::authorize('review', $additionalFundRequest);

        $validated = $request->validated();
        $decision = AdditionalFundStatus::from($validated['decision']);
        $reviewer = $request->user();

        $updated = DB::transaction(function () use ($additionalFundRequest, $decision, $validated, $reviewer): AdditionalFundRequest {
            $locked = AdditionalFundRequest::query()->lockForUpdate()->findOrFail($additionalFundRequest->id);

            if ($locked->status !== AdditionalFundStatus::Submitted) {
                throw ValidationException::withMessages([
                    'decision' => 'Only submitted additional fund requests can be reviewed.',
                ]);
            }

            $approvedAmount = null;
            if ($decision === AdditionalFundStatus::Approved) {
                $requested = number_format((float) $locked->requested_amount, 2, '.', '');
                $approvedAmount = number_format((float) ($validated['approved_amount'] ?? $requested), 2, '.', '');

                if (bccomp($approvedAmount, '0.00', 2) <= 0 || bccomp($approvedAmount, $requested, 2) > 0) {
                    throw ValidationException::withMessages([
                        'approved_amount' => 'Approved amount must be greater than zero and cannot exceed requested amount.',
                    ]);
                }
            }

            $locked->update([
                'status' => $decision->value,
                'approved_amount' => $approvedAmount,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => isset($validated['review_notes']) && trim((string) $validated['review_notes']) !== ''
                    ? trim((string) $validated['review_notes'])
                    : null,
            ]);

            return $locked;
        });

        $this->auditTrail->record(
            actor: $reviewer,
            action: $decision === AdditionalFundStatus::Approved ? 'additional_fund.approved' : 'additional_fund.rejected',
            auditable: $updated,
            projectId: $updated->project_id,
            oldValues: ['status' => AdditionalFundStatus::Submitted->value],
            newValues: [
                'status' => $updated->status->value,
                'approved_amount' => $updated->approved_amount !== null ? (string) $updated->approved_amount : null,
            ],
            request: $request,
        );

        return back()->with('success', "Additional fund request {$updated->request_number} {$decision->label()}.");
    }

    private function generateRequestNumber(Project $project): string
    {
        do {
            $candidate = sprintf('AFR-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (AdditionalFundRequest::query()->where('request_number', $candidate)->exists());

        return $candidate;
    }
}
