<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\RequisitionStatus;
use App\Enums\ReviewDecision;
use App\Enums\UserRole;
use App\Http\Requests\ReviewFundRequisitionRequest;
use App\Http\Requests\StoreFundRequisitionRequest;
use App\Http\Requests\UpdateFundRequisitionRequest;
use App\Models\DocumentAttachment;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundRequisitionItem;
use App\Models\Project;
use App\Models\RequisitionReview;
use App\Models\User;
use App\Notifications\FundDisbursedNotification;
use App\Notifications\RequisitionReviewedNotification;
use App\Notifications\RequisitionSubmittedNotification;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FundRequisitionController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
        private readonly PrivateStorageService $privateStorage,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', FundRequisition::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $projectId = $request->integer('project_id');
        $selectedRequisitionId = $request->integer('requisition');

        $requisitions = FundRequisition::query()
            ->visibleTo($user)
            ->with([
                'project:id,code,name,currency,status',
                'requestedBy:id,name,email',
                'items',
                'reviews.reviewer:id,name,role',
                'attachments',
                'disbursements.attachments',
                'disbursements.disbursedBy:id,name',
                'disbursements.receivedBy:id,name',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('requisition_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%");
                });
            })
            ->when($status !== '' && in_array($status, RequisitionStatus::values(), true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($projectId > 0, function ($query) use ($projectId): void {
                $query->where('project_id', $projectId);
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (FundRequisition $req): array => $this->serializeRequisition($req, $user));

        $availableProjects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'currency', 'status'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'currency' => $project->currency,
                'status' => $project->status->value,
            ])
            ->values()
            ->all();

        $selectedRequisition = null;
        if ($selectedRequisitionId > 0) {
            $found = FundRequisition::query()
                ->visibleTo($user)
                ->with([
                    'project:id,code,name,currency,status',
                    'requestedBy:id,name,email',
                    'items',
                    'reviews.reviewer:id,name,role',
                    'attachments',
                    'disbursements.attachments',
                    'disbursements.disbursedBy:id,name',
                    'disbursements.receivedBy:id,name',
                ])
                ->find($selectedRequisitionId);

            if ($found !== null) {
                $selectedRequisition = $this->serializeRequisition($found, $user);
            }
        }

        return Inertia::render('Requisitions/Index', [
            'requisitions' => $requisitions,
            'availableProjects' => $availableProjects,
            'selectedRequisition' => $selectedRequisition,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'project_id' => $projectId > 0 ? $projectId : null,
            ],
            'statuses' => array_map(fn (RequisitionStatus $item): array => [
                'value' => $item->value,
                'label' => $item->label(),
            ], RequisitionStatus::cases()),
            'paymentMethods' => array_map(fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ], PaymentMethod::cases()),
            'summary' => [
                'pending_review' => FundRequisition::query()
                    ->visibleTo($user)
                    ->whereIn('status', [RequisitionStatus::Submitted->value, RequisitionStatus::UnderReview->value])
                    ->count(),
                'approved' => FundRequisition::query()
                    ->visibleTo($user)
                    ->where('status', RequisitionStatus::Approved->value)
                    ->count(),
                'draft' => FundRequisition::query()
                    ->visibleTo($user)
                    ->where('status', RequisitionStatus::Draft->value)
                    ->count(),
            ],
            'canCreateRequisition' => $user->isAccountant() && count($availableProjects) > 0,
        ]);
    }

    public function store(StoreFundRequisitionRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('create', [FundRequisition::class, $project]);

        $validated = $request->validated();
        $user = $request->user();
        $saveAsDraft = (bool) ($validated['save_as_draft'] ?? false);

        [$requestedAmount, $normalizedItems] = $this->resolveAmountAndItems($validated);

        $requisition = DB::transaction(function () use ($project, $user, $validated, $requestedAmount, $normalizedItems, $saveAsDraft, $request): FundRequisition {
            $status = $saveAsDraft ? RequisitionStatus::Draft : RequisitionStatus::Submitted;

            $requisition = FundRequisition::query()->create([
                'requisition_number' => $this->generateRequisitionNumber($project),
                'project_id' => $project->id,
                'requested_by' => $user->id,
                'title' => $validated['title'],
                'purpose' => $validated['purpose'],
                'requested_amount' => $requestedAmount,
                'approved_amount' => null,
                'needed_by_date' => $validated['needed_by_date'] ?? null,
                'status' => $status->value,
                'submitted_at' => $saveAsDraft ? null : now(),
            ]);

            foreach ($normalizedItems as $item) {
                $requisition->items()->create($item);
            }

            if ($request->hasFile('attachment')) {
                $stored = $this->privateStorage->storeUploadedFile(
                    projectId: $project->id,
                    file: $request->file('attachment'),
                );

                DocumentAttachment::query()->create([
                    'project_id' => $project->id,
                    'attachable_type' => $requisition->getMorphClass(),
                    'attachable_id' => $requisition->id,
                    'uploaded_by' => $user->id,
                    'disk' => $stored['disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'checksum_sha256' => $stored['checksum_sha256'],
                ]);
            }

            return $requisition->load(['project', 'items', 'attachments']);
        });

        $this->auditTrail->record(
            actor: $user,
            action: $saveAsDraft ? 'requisition.drafted' : 'requisition.submitted',
            auditable: $requisition,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'requisition_number' => $requisition->requisition_number,
                'title' => $requisition->title,
                'requested_amount' => (string) $requisition->requested_amount,
                'items_count' => count($normalizedItems),
                'status' => $requisition->status->value,
            ],
            request: $request,
        );

        if (! $saveAsDraft) {
            $this->notifyAdminsOfSubmission($requisition, $user);
        }

        return back()->with('success', $saveAsDraft
            ? "Requisition {$requisition->requisition_number} saved as draft."
            : "Requisition {$requisition->requisition_number} submitted for Admin review.");
    }

    public function update(UpdateFundRequisitionRequest $request, FundRequisition $fundRequisition): RedirectResponse
    {
        Gate::authorize('update', $fundRequisition);

        $validated = $request->validated();
        $user = $request->user();
        $submitNow = (bool) ($validated['submit_now'] ?? false);

        [$requestedAmount, $normalizedItems] = $this->resolveAmountAndItems($validated);

        $oldValues = [
            'title' => $fundRequisition->title,
            'requested_amount' => (string) $fundRequisition->requested_amount,
            'status' => $fundRequisition->status->value,
        ];

        $requisition = DB::transaction(function () use ($fundRequisition, $validated, $requestedAmount, $normalizedItems, $submitNow, $request, $user): FundRequisition {
            $locked = FundRequisition::query()->lockForUpdate()->findOrFail($fundRequisition->id);

            if ($locked->status !== RequisitionStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft requisitions can be edited.',
                ]);
            }

            $newStatus = $submitNow ? RequisitionStatus::Submitted : RequisitionStatus::Draft;

            $locked->update([
                'title' => $validated['title'],
                'purpose' => $validated['purpose'],
                'requested_amount' => $requestedAmount,
                'needed_by_date' => $validated['needed_by_date'] ?? null,
                'status' => $newStatus->value,
                'submitted_at' => $submitNow ? now() : $locked->submitted_at,
            ]);

            $locked->items()->delete();
            foreach ($normalizedItems as $item) {
                $locked->items()->create($item);
            }

            if ($request->hasFile('attachment')) {
                $stored = $this->privateStorage->storeUploadedFile(
                    projectId: $locked->project_id,
                    file: $request->file('attachment'),
                );

                DocumentAttachment::query()->create([
                    'project_id' => $locked->project_id,
                    'attachable_type' => $locked->getMorphClass(),
                    'attachable_id' => $locked->id,
                    'uploaded_by' => $user->id,
                    'disk' => $stored['disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'checksum_sha256' => $stored['checksum_sha256'],
                ]);
            }

            return $locked->load(['project', 'items', 'attachments']);
        });

        $this->auditTrail->record(
            actor: $user,
            action: $submitNow ? 'requisition.submitted' : 'requisition.updated',
            auditable: $requisition,
            projectId: $requisition->project_id,
            oldValues: $oldValues,
            newValues: [
                'title' => $requisition->title,
                'requested_amount' => (string) $requisition->requested_amount,
                'items_count' => count($normalizedItems),
                'status' => $requisition->status->value,
            ],
            request: $request,
        );

        if ($submitNow) {
            $this->notifyAdminsOfSubmission($requisition, $user);
        }

        return back()->with('success', $submitNow
            ? "Requisition {$requisition->requisition_number} submitted for Admin review."
            : "Draft requisition {$requisition->requisition_number} updated.");
    }

    public function submit(Request $request, FundRequisition $fundRequisition): RedirectResponse
    {
        Gate::authorize('submit', $fundRequisition);

        $user = $request->user();

        $requisition = DB::transaction(function () use ($fundRequisition): FundRequisition {
            $locked = FundRequisition::query()->lockForUpdate()->findOrFail($fundRequisition->id);

            if ($locked->status !== RequisitionStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft requisitions can be submitted.',
                ]);
            }

            $locked->update([
                'status' => RequisitionStatus::Submitted->value,
                'submitted_at' => now(),
            ]);

            return $locked->load('project');
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'requisition.submitted',
            auditable: $requisition,
            projectId: $requisition->project_id,
            oldValues: ['status' => RequisitionStatus::Draft->value],
            newValues: ['status' => RequisitionStatus::Submitted->value],
            request: $request,
        );

        $this->notifyAdminsOfSubmission($requisition, $user);

        return back()->with('success', "Requisition {$requisition->requisition_number} submitted for Admin review.");
    }

    public function cancel(Request $request, FundRequisition $fundRequisition): RedirectResponse
    {
        Gate::authorize('cancel', $fundRequisition);

        $user = $request->user();
        $oldStatus = $fundRequisition->status->value;

        $requisition = DB::transaction(function () use ($fundRequisition): FundRequisition {
            $locked = FundRequisition::query()->lockForUpdate()->findOrFail($fundRequisition->id);

            if (! in_array($locked->status, [RequisitionStatus::Draft, RequisitionStatus::Submitted], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or submitted requisitions can be cancelled.',
                ]);
            }

            $locked->update([
                'status' => RequisitionStatus::Cancelled->value,
            ]);

            return $locked;
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'requisition.cancelled',
            auditable: $requisition,
            projectId: $requisition->project_id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => RequisitionStatus::Cancelled->value],
            request: $request,
        );

        return back()->with('success', "Requisition {$requisition->requisition_number} cancelled.");
    }

    public function attachDocument(Request $request, FundRequisition $fundRequisition): RedirectResponse
    {
        Gate::authorize('uploadAttachment', $fundRequisition);

        $maxKb = (int) config('portal.attachment_max_kb', 10240);
        $allowedMimes = implode(',', config('portal.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']));

        $request->validate([
            'file' => ['required', 'file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ]);

        $stored = $this->privateStorage->storeUploadedFile(
            projectId: $fundRequisition->project_id,
            file: $request->file('file'),
        );

        $attachment = DocumentAttachment::query()->create([
            'project_id' => $fundRequisition->project_id,
            'attachable_type' => $fundRequisition->getMorphClass(),
            'attachable_id' => $fundRequisition->id,
            'uploaded_by' => $request->user()->id,
            'disk' => $stored['disk'],
            'storage_path' => $stored['storage_path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'checksum_sha256' => $stored['checksum_sha256'],
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'requisition.attachment.uploaded',
            auditable: $attachment,
            projectId: $fundRequisition->project_id,
            oldValues: null,
            newValues: [
                'requisition_id' => $fundRequisition->id,
                'requisition_number' => $fundRequisition->requisition_number,
                'original_name' => $attachment->original_name,
            ],
            request: $request,
        );

        return back()->with('success', "Attachment '{$attachment->original_name}' added to {$fundRequisition->requisition_number}.");
    }

    public function review(ReviewFundRequisitionRequest $request, FundRequisition $fundRequisition): RedirectResponse
    {
        Gate::authorize('review', $fundRequisition);

        $validated = $request->validated();
        $decision = ReviewDecision::from($validated['decision']);
        $reviewer = $request->user();
        $remarks = isset($validated['remarks']) && trim((string) $validated['remarks']) !== ''
            ? trim((string) $validated['remarks'])
            : null;

        $sendPaymentNow = (bool) ($validated['send_payment_now'] ?? false);

        [$updatedRequisition, $oldValues, $auditAction, $createdDisbursement] = DB::transaction(function () use ($fundRequisition, $decision, $validated, $reviewer, $remarks, $sendPaymentNow, $request): array {
            $locked = FundRequisition::query()->with('items')->lockForUpdate()->findOrFail($fundRequisition->id);

            if (! in_array($locked->status, [RequisitionStatus::Submitted, RequisitionStatus::UnderReview], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Only submitted or under-review requisitions can be reviewed.',
                ]);
            }

            $oldValues = [
                'status' => $locked->status->value,
                'approved_amount' => $locked->approved_amount !== null ? (string) $locked->approved_amount : null,
            ];

            $approvedAmount = null;
            $newStatus = RequisitionStatus::Rejected;
            $auditAction = 'requisition.rejected';
            $approvedItemIds = [];

            if ($decision === ReviewDecision::Approved) {
                $requestedAmount = $this->normalizeDecimal($locked->requested_amount);
                $itemDecisions = $validated['item_decisions'] ?? [];

                if ($locked->items->isNotEmpty() && is_array($itemDecisions) && count($itemDecisions) > 0) {
                    $decisionMap = collect($itemDecisions)->keyBy('id');
                    $sumApproved = '0.00';

                    foreach ($locked->items as $item) {
                        $entry = $decisionMap->get($item->id);
                        if ($entry && ! empty($entry['selected'])) {
                            $itemReq = $this->normalizeDecimal($item->total_amount);
                            $itemApp = isset($entry['approved_amount']) && $entry['approved_amount'] !== ''
                                ? $this->normalizeDecimal($entry['approved_amount'])
                                : $itemReq;

                            if (bccomp($itemApp, '0.00', 2) <= 0 || bccomp($itemApp, $itemReq, 2) > 0) {
                                throw ValidationException::withMessages([
                                    'approved_amount' => "Approved amount for '{$item->category}' must be between 0.01 and {$itemReq}.",
                                ]);
                            }

                            $item->update([
                                'approved_amount' => $itemApp,
                                'item_status' => 'approved',
                            ]);
                            $sumApproved = bcadd($sumApproved, $itemApp, 2);
                            $approvedItemIds[] = $item->id;
                        } else {
                            $item->update([
                                'approved_amount' => '0.00',
                                'item_status' => 'pending',
                            ]);
                        }
                    }

                    $approvedAmount = $sumApproved;
                } else {
                    $rawApproved = $validated['approved_amount'] ?? $requestedAmount;
                    $approvedAmount = $this->normalizeDecimal($rawApproved);

                    if ($locked->items->isNotEmpty()) {
                        // FIFO allocation across breakdown items
                        $remainingToAllocate = $approvedAmount;
                        foreach ($locked->items->sortBy('id') as $item) {
                            $itemTotal = $this->normalizeDecimal($item->total_amount);
                            if (bccomp($remainingToAllocate, '0.00', 2) <= 0) {
                                $item->update(['approved_amount' => '0.00', 'item_status' => 'pending']);
                                continue;
                            }

                            $allocated = bccomp($remainingToAllocate, $itemTotal, 2) >= 0 ? $itemTotal : $remainingToAllocate;
                            $item->update([
                                'approved_amount' => $allocated,
                                'item_status' => 'approved',
                            ]);
                            $approvedItemIds[] = $item->id;
                            $remainingToAllocate = bcsub($remainingToAllocate, $allocated, 2);
                        }
                    }
                }

                if (bccomp($approvedAmount, '0.00', 2) <= 0) {
                    throw ValidationException::withMessages([
                        'approved_amount' => 'Approved amount must be greater than zero.',
                    ]);
                }

                if (bccomp($approvedAmount, $requestedAmount, 2) > 0) {
                    throw ValidationException::withMessages([
                        'approved_amount' => 'Approved amount cannot exceed the requested amount.',
                    ]);
                }

                $newStatus = RequisitionStatus::Approved;
                $auditAction = bccomp($approvedAmount, $requestedAmount, 2) < 0
                    ? 'requisition.partially_approved'
                    : 'requisition.approved';
            } elseif ($decision === ReviewDecision::ReturnedForRevision) {
                $newStatus = RequisitionStatus::Draft;
                $auditAction = 'requisition.returned_for_revision';
            } elseif ($decision === ReviewDecision::Rejected && $locked->items->isNotEmpty()) {
                foreach ($locked->items as $item) {
                    $item->update(['approved_amount' => '0.00', 'item_status' => 'rejected']);
                }
            }

            $locked->update([
                'status' => $newStatus->value,
                'approved_amount' => $approvedAmount,
            ]);

            RequisitionReview::query()->create([
                'fund_requisition_id' => $locked->id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision->value,
                'approved_amount' => $approvedAmount,
                'remarks' => $remarks,
                'reviewed_at' => now(),
            ]);

            $createdDisbursement = null;
            if ($decision === ReviewDecision::Approved && $sendPaymentNow && $approvedAmount !== null) {
                $paymentMethod = PaymentMethod::from($validated['payment_method']);
                $rawDetails = $validated['payment_details'] ?? [];
                $cleanDetails = array_filter([
                    'bank_name' => isset($rawDetails['bank_name']) ? trim((string) $rawDetails['bank_name']) : null,
                    'account_number' => isset($rawDetails['account_number']) ? trim((string) $rawDetails['account_number']) : null,
                    'branch_name' => isset($rawDetails['branch_name']) ? trim((string) $rawDetails['branch_name']) : null,
                    'routing_number' => isset($rawDetails['routing_number']) ? trim((string) $rawDetails['routing_number']) : null,
                    'provider_name' => isset($rawDetails['provider_name']) ? trim((string) $rawDetails['provider_name']) : null,
                    'cheque_number' => isset($rawDetails['cheque_number']) ? trim((string) $rawDetails['cheque_number']) : null,
                ], fn ($v) => $v !== null && $v !== '');

                $ref = isset($validated['reference_number']) && trim((string) $validated['reference_number']) !== ''
                    ? trim((string) $validated['reference_number'])
                    : ($cleanDetails['cheque_number'] ?? null);

                do {
                    $disbNumber = sprintf('DIS-%d-%s', $locked->project_id, strtoupper(Str::random(6)));
                } while (FundDisbursement::query()->where('disbursement_number', $disbNumber)->exists());

                $createdDisbursement = FundDisbursement::query()->create([
                    'disbursement_number' => $disbNumber,
                    'project_id' => $locked->project_id,
                    'fund_requisition_id' => $locked->id,
                    'fund_requisition_item_ids' => count($approvedItemIds) > 0 ? $approvedItemIds : null,
                    'disbursed_by' => $reviewer->id,
                    'recipient_user_id' => $locked->requested_by,
                    'amount' => $approvedAmount,
                    'payment_method' => $paymentMethod->value,
                    'reference_number' => $ref,
                    'payment_details' => count($cleanDetails) > 0 ? $cleanDetails : null,
                    'disbursed_at' => now(),
                    'notes' => $remarks,
                ]);

                if (count($approvedItemIds) > 0) {
                    FundRequisitionItem::query()->whereIn('id', $approvedItemIds)->update(['is_disbursed' => true]);
                }

                if ($request->hasFile('payment_proof')) {
                    $stored = $this->privateStorage->storeUploadedFile(
                        projectId: $locked->project_id,
                        file: $request->file('payment_proof'),
                    );

                    DocumentAttachment::query()->create([
                        'project_id' => $locked->project_id,
                        'attachable_type' => $createdDisbursement->getMorphClass(),
                        'attachable_id' => $createdDisbursement->id,
                        'uploaded_by' => $reviewer->id,
                        'disk' => $stored['disk'],
                        'storage_path' => $stored['storage_path'],
                        'original_name' => $stored['original_name'],
                        'mime_type' => $stored['mime_type'],
                        'file_size' => $stored['file_size'],
                        'checksum_sha256' => $stored['checksum_sha256'],
                    ]);
                }

                $locked->update(['status' => RequisitionStatus::Disbursed->value]);
            }

            return [$locked->load(['project', 'requestedBy']), $oldValues, $auditAction, $createdDisbursement];
        });

        $this->auditTrail->record(
            actor: $reviewer,
            action: $auditAction,
            auditable: $updatedRequisition,
            projectId: $updatedRequisition->project_id,
            oldValues: $oldValues,
            newValues: [
                'status' => $updatedRequisition->status->value,
                'approved_amount' => $updatedRequisition->approved_amount !== null ? (string) $updatedRequisition->approved_amount : null,
                'decision' => $decision->value,
                'remarks' => $remarks,
            ],
            request: $request,
        );

        $requester = $updatedRequisition->requestedBy;
        if ($requester !== null && (int) $requester->id !== (int) $reviewer->id) {
            $requester->notify(new RequisitionReviewedNotification($updatedRequisition, $decision, $reviewer));
            if ($createdDisbursement !== null) {
                $requester->notify(new FundDisbursedNotification($createdDisbursement->load('project'), $reviewer));
            }
        }

        $message = match ($decision) {
            ReviewDecision::Approved => $createdDisbursement !== null
                ? "Requisition {$updatedRequisition->requisition_number} approved and payment {$createdDisbursement->disbursement_number} sent."
                : "Requisition {$updatedRequisition->requisition_number} approved.",
            ReviewDecision::ReturnedForRevision => "Requisition {$updatedRequisition->requisition_number} returned to draft for revision.",
            ReviewDecision::Rejected => "Requisition {$updatedRequisition->requisition_number} rejected.",
        };

        return back()->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: string, 1: list<array<string, string>>}
     */
    private function resolveAmountAndItems(array $validated): array
    {
        if ($validated['request_type'] === 'total') {
            return [$this->normalizeDecimal($validated['requested_amount']), []];
        }

        $items = [];
        $grandTotal = '0.00';

        foreach ($validated['items'] as $rawItem) {
            $quantity = $this->normalizeDecimal($rawItem['quantity']);
            $unitCost = $this->normalizeDecimal($rawItem['unit_cost']);
            $lineTotal = bcmul($quantity, $unitCost, 2);
            $grandTotal = bcadd($grandTotal, $lineTotal, 2);

            $items[] = [
                'category' => trim((string) $rawItem['category']),
                'description' => trim((string) ($rawItem['description'] ?? '')),
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_amount' => $lineTotal,
            ];
        }

        return [$grandTotal, $items];
    }

    private function generateRequisitionNumber(Project $project): string
    {
        do {
            $candidate = sprintf('REQ-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (FundRequisition::query()->where('requisition_number', $candidate)->exists());

        return $candidate;
    }

    private function notifyAdminsOfSubmission(FundRequisition $requisition, User $submittedBy): void
    {
        User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->where('id', '!=', $submittedBy->id)
            ->get()
            ->each(fn (User $admin) => $admin->notify(new RequisitionSubmittedNotification($requisition, $submittedBy)));
    }

    private function normalizeDecimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRequisition(FundRequisition $req, User $user): array
    {
        return [
            'id' => $req->id,
            'requisition_number' => $req->requisition_number,
            'project_id' => $req->project_id,
            'project_code' => $req->project?->code,
            'project_name' => $req->project?->name,
            'currency' => $req->project?->currency ?? 'BDT',
            'title' => $req->title,
            'purpose' => $req->purpose,
            'requested_amount' => (string) $req->requested_amount,
            'approved_amount' => $req->approved_amount !== null ? (string) $req->approved_amount : null,
            'is_partial_approval' => $req->approved_amount !== null
                && bccomp((string) $req->approved_amount, (string) $req->requested_amount, 2) < 0,
            'needed_by_date' => $req->needed_by_date?->toDateString(),
            'status' => $req->status->value,
            'status_label' => $req->status->label(),
            'submitted_at' => $req->submitted_at?->toDateTimeString(),
            'created_at' => $req->created_at?->toDateTimeString(),
            'requested_by_name' => $req->requestedBy?->name,
            'requested_by_email' => $req->requestedBy?->email,
            'items_count' => $req->items->count(),
            'reviews_count' => $req->reviews->count(),
            'attachments' => $req->attachments->map(fn (DocumentAttachment $att): array => [
                'id' => $att->id,
                'original_name' => $att->original_name,
                'mime_type' => $att->mime_type,
                'file_size' => $att->file_size,
                'download_url' => route('document-attachments.download', $att, false),
            ])->values()->all(),
            'items' => $req->items->map(fn (FundRequisitionItem $item): array => [
                'id' => $item->id,
                'category' => $item->category,
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_cost' => (string) $item->unit_cost,
                'total_amount' => (string) $item->total_amount,
                'approved_amount' => $item->approved_amount !== null ? (string) $item->approved_amount : null,
                'item_status' => $item->item_status ?? 'pending',
                'is_disbursed' => (bool) $item->is_disbursed,
            ])->values()->all(),
            'disbursements' => $req->disbursements->map(fn (FundDisbursement $d): array => [
                'id' => $d->id,
                'disbursement_number' => $d->disbursement_number,
                'amount' => (string) $d->amount,
                'payment_method' => $d->payment_method->value,
                'payment_method_label' => $d->payment_method->label(),
                'reference_number' => $d->reference_number,
                'payment_details' => $d->payment_details ?? [],
                'disbursed_by_name' => $d->disbursedBy?->name,
                'disbursed_at' => $d->disbursed_at?->toDateTimeString(),
                'received_at' => $d->received_at?->toDateTimeString(),
                'received_by_name' => $d->receivedBy?->name,
                'can_confirm_receipt' => $user->can('confirmReceipt', $d),
                'attachments' => $d->attachments->map(fn (DocumentAttachment $att): array => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'download_url' => route('document-attachments.download', $att, false),
                ])->values()->all(),
            ])->values()->all(),
            'reviews' => $req->reviews->sortByDesc('id')->map(fn (RequisitionReview $review): array => [
                'id' => $review->id,
                'decision' => $review->decision->value,
                'decision_label' => $review->decision->label(),
                'approved_amount' => $review->approved_amount !== null ? (string) $review->approved_amount : null,
                'remarks' => $review->remarks,
                'reviewer_name' => $review->reviewer?->name,
                'reviewed_at' => $review->reviewed_at?->toDateTimeString(),
            ])->values()->all(),
            'can' => [
                'update' => $user->can('update', $req),
                'submit' => $user->can('submit', $req),
                'cancel' => $user->can('cancel', $req),
                'uploadAttachment' => $user->can('uploadAttachment', $req),
                'review' => $user->can('review', $req)
                    && in_array($req->status, [RequisitionStatus::Submitted, RequisitionStatus::UnderReview], true),
            ],
        ];
    }
}
