<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\RequisitionStatus;
use App\Http\Requests\StoreFundDisbursementRequest;
use App\Models\DocumentAttachment;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundRequisitionItem;
use App\Models\Project;
use App\Models\User;
use App\Notifications\DisbursementReceivedNotification;
use App\Notifications\FundDisbursedNotification;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FundDisbursementController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreFundDisbursementRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('create', [FundDisbursement::class, $project]);

        $validated = $request->validated();
        $admin = $request->user();
        $amount = number_format((float) $validated['amount'], 2, '.', '');
        $paymentMethod = PaymentMethod::from($validated['payment_method']);
        $requisitionId = isset($validated['fund_requisition_id']) && $validated['fund_requisition_id'] !== ''
            ? (int) $validated['fund_requisition_id']
            : null;
        $selectedItemIds = array_values(array_unique(array_map('intval', $validated['selected_item_ids'] ?? [])));

        $disbursement = DB::transaction(function () use ($project, $admin, $validated, $amount, $paymentMethod, $requisitionId, $selectedItemIds, $request): FundDisbursement {
            $linkedRequisition = null;
            $verifiedItemIds = [];

            if ($requisitionId !== null) {
                $linkedRequisition = FundRequisition::query()
                    ->where('project_id', $project->id)
                    ->lockForUpdate()
                    ->find($requisitionId);

                if ($linkedRequisition === null) {
                    throw ValidationException::withMessages([
                        'fund_requisition_id' => 'Selected requisition does not belong to this project.',
                    ]);
                }

                if (! in_array($linkedRequisition->status, [RequisitionStatus::Approved, RequisitionStatus::Disbursed], true)) {
                    throw ValidationException::withMessages([
                        'fund_requisition_id' => 'Only approved requisitions can be disbursed.',
                    ]);
                }

                if (count($selectedItemIds) > 0) {
                    $items = FundRequisitionItem::query()
                        ->where('fund_requisition_id', $linkedRequisition->id)
                        ->whereIn('id', $selectedItemIds)
                        ->lockForUpdate()
                        ->get();

                    if ($items->count() !== count($selectedItemIds)) {
                        throw ValidationException::withMessages([
                            'selected_item_ids' => 'One or more selected breakdown items do not belong to this requisition.',
                        ]);
                    }

                    foreach ($items as $item) {
                        if ($item->is_disbursed) {
                            throw ValidationException::withMessages([
                                'selected_item_ids' => "Breakdown item '{$item->category}' has already been disbursed.",
                            ]);
                        }
                    }

                    $verifiedItemIds = $items->pluck('id')->all();
                }

                $alreadyDisbursed = number_format(
                    (float) FundDisbursement::query()
                        ->where('fund_requisition_id', $linkedRequisition->id)
                        ->sum('amount'),
                    2,
                    '.',
                    ''
                );

                $approvedAmount = number_format((float) ($linkedRequisition->approved_amount ?? 0), 2, '.', '');
                $remainingApproved = bcsub($approvedAmount, $alreadyDisbursed, 2);

                if (bccomp($amount, $remainingApproved, 2) > 0) {
                    throw ValidationException::withMessages([
                        'amount' => "Disbursement exceeds remaining approved amount ({$project->currency} {$remainingApproved}).",
                    ]);
                }
            }

            $disbursement = FundDisbursement::query()->create([
                'disbursement_number' => $this->generateDisbursementNumber($project),
                'project_id' => $project->id,
                'fund_requisition_id' => $linkedRequisition?->id,
                'fund_requisition_item_ids' => count($verifiedItemIds) > 0 ? $verifiedItemIds : null,
                'disbursed_by' => $admin->id,
                'recipient_user_id' => (int) $validated['recipient_user_id'],
                'amount' => $amount,
                'payment_method' => $paymentMethod->value,
                'reference_number' => isset($validated['reference_number']) && trim((string) $validated['reference_number']) !== ''
                    ? trim((string) $validated['reference_number'])
                    : null,
                'disbursed_at' => $validated['disbursed_at'] ?? now(),
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                    ? trim((string) $validated['notes'])
                    : null,
            ]);

            if (count($verifiedItemIds) > 0) {
                FundRequisitionItem::query()
                    ->whereIn('id', $verifiedItemIds)
                    ->update(['is_disbursed' => true]);
            }

            if ($request->hasFile('attachment')) {
                $stored = $this->privateStorage->storeUploadedFile(
                    projectId: $project->id,
                    file: $request->file('attachment'),
                );

                DocumentAttachment::query()->create([
                    'project_id' => $project->id,
                    'attachable_type' => $disbursement->getMorphClass(),
                    'attachable_id' => $disbursement->id,
                    'uploaded_by' => $admin->id,
                    'disk' => $stored['disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'checksum_sha256' => $stored['checksum_sha256'],
                ]);
            }

            if ($linkedRequisition !== null) {
                $newTotalDisbursed = number_format(
                    (float) FundDisbursement::query()
                        ->where('fund_requisition_id', $linkedRequisition->id)
                        ->sum('amount'),
                    2,
                    '.',
                    ''
                );
                $approvedAmount = number_format((float) ($linkedRequisition->approved_amount ?? 0), 2, '.', '');

                if (bccomp($newTotalDisbursed, $approvedAmount, 2) >= 0) {
                    $linkedRequisition->update(['status' => RequisitionStatus::Disbursed->value]);
                }
            }

            return $disbursement->load('project');
        });

        $this->auditTrail->record(
            actor: $admin,
            action: 'disbursement.created',
            auditable: $disbursement,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'disbursement_number' => $disbursement->disbursement_number,
                'fund_requisition_id' => $disbursement->fund_requisition_id,
                'amount' => (string) $disbursement->amount,
                'payment_method' => $disbursement->payment_method->value,
                'reference_number' => $disbursement->reference_number,
            ],
            request: $request,
        );

        $recipient = User::query()->find($disbursement->recipient_user_id);
        if ($recipient !== null && (int) $recipient->id !== (int) $admin->id) {
            $recipient->notify(new FundDisbursedNotification($disbursement, $admin));
        }

        return back()->with('success', "Disbursement {$disbursement->disbursement_number} ({$paymentMethod->label()}) recorded.");
    }

    public function confirmReceived(Request $request, FundDisbursement $fundDisbursement): RedirectResponse
    {
        Gate::authorize('confirmReceipt', $fundDisbursement);

        $user = $request->user();

        $updated = DB::transaction(function () use ($fundDisbursement, $user): FundDisbursement {
            $locked = FundDisbursement::query()->lockForUpdate()->findOrFail($fundDisbursement->id);

            if ($locked->received_at !== null) {
                throw ValidationException::withMessages([
                    'disbursement' => 'Receipt has already been confirmed.',
                ]);
            }

            $locked->update([
                'received_by' => $user->id,
                'received_at' => now(),
            ]);

            return $locked->load(['project', 'disbursedBy']);
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'disbursement.received_confirmed',
            auditable: $updated,
            projectId: $updated->project_id,
            oldValues: ['received_at' => null],
            newValues: [
                'disbursement_number' => $updated->disbursement_number,
                'received_by' => $user->id,
                'received_at' => $updated->received_at?->toIso8601String(),
            ],
            request: $request,
        );

        $disburser = $updated->disbursedBy;
        if ($disburser !== null && (int) $disburser->id !== (int) $user->id) {
            $disburser->notify(new DisbursementReceivedNotification($updated, $user));
        }

        return back()->with('success', "Receipt confirmed for {$updated->disbursement_number}.");
    }

    private function generateDisbursementNumber(Project $project): string
    {
        do {
            $candidate = sprintf('DIS-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (FundDisbursement::query()->where('disbursement_number', $candidate)->exists());

        return $candidate;
    }
}
