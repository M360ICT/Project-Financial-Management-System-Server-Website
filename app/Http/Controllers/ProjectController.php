<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentRole;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\AdditionalFundRequest;
use App\Models\AuditLog;
use App\Models\DocumentAttachment;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundReturn;
use App\Models\FundRequisitionItem;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectSettlement;
use App\Models\RequisitionReview;
use App\Models\User;
use App\Services\AuditTrailService;
use App\Services\ProjectMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectMetricsService $metricsService,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $projects = Project::query()
            ->visibleTo($user)
            ->with([
                'creator:id,name',
                'activeAssignments.user:id,name,email,designation',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('client_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '' && in_array($status, ProjectStatus::values(), true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(function (Project $project): array {
                return [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'client_name' => $project->client_name,
                    'allocated_budget' => (string) $project->allocated_budget,
                    'currency' => $project->currency,
                    'status' => $project->status->value,
                    'status_label' => $project->status->label(),
                    'start_date' => $project->start_date?->toDateString(),
                    'end_date' => $project->end_date?->toDateString(),
                    'creator' => $project->creator ? [
                        'id' => $project->creator->id,
                        'name' => $project->creator->name,
                    ] : null,
                    'active_accountants' => $project->activeAssignments->map(fn (ProjectAssignment $assignment): array => [
                        'assignment_id' => $assignment->id,
                        'user_id' => $assignment->user_id,
                        'name' => $assignment->user?->name,
                        'email' => $assignment->user?->email,
                        'assignment_role' => $assignment->assignment_role->value,
                        'assignment_role_label' => $assignment->assignment_role->label(),
                    ])->values()->all(),
                    'metrics' => $this->metricsService->forProject($project),
                ];
            });

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statuses' => array_map(fn (ProjectStatus $item): array => [
                'value' => $item->value,
                'label' => $item->label(),
            ], ProjectStatus::cases()),
            'currencyDefault' => (string) config('portal.currency_default', 'BDT'),
            'can' => [
                'create' => $user->can('create', Project::class),
            ],
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $validated = $request->validated();

        $project = Project::query()->create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'client_name' => $validated['client_name'] ?? null,
            'description' => $validated['description'] ?? null,
            'allocated_budget' => $validated['allocated_budget'],
            'currency' => strtoupper((string) ($validated['currency'] ?? config('portal.currency_default', 'BDT'))),
            'status' => $validated['status'] ?? ProjectStatus::Active->value,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'project.created',
            auditable: $project,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'allocated_budget' => (string) $project->allocated_budget,
                'status' => $project->status->value,
            ],
            request: $request,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project created successfully.');
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $user = $request->user();

        $project->load([
            'creator:id,name',
            'assignments' => fn ($query) => $query->latest('assigned_at'),
            'assignments.user:id,name,email,designation,is_active',
            'assignments.assignedBy:id,name',
            'fundRequisitions' => fn ($query) => $query->latest('id'),
            'fundRequisitions.requestedBy:id,name',
            'fundRequisitions.items',
            'fundRequisitions.reviews.reviewer:id,name',
            'fundRequisitions.attachments',
            'fundRequisitions.disbursements.attachments',
            'fundRequisitions.disbursements.disbursedBy:id,name',
            'fundRequisitions.disbursements.receivedBy:id,name',
            'fundDisbursements' => fn ($query) => $query->latest('disbursed_at'),
            'fundDisbursements.disbursedBy:id,name',
            'fundDisbursements.recipient:id,name',
            'fundDisbursements.receivedBy:id,name',
            'fundDisbursements.fundRequisition:id,requisition_number',
            'fundDisbursements.attachments',
            'expenses' => fn ($query) => $query->latest('expense_date'),
            'expenses.recordedBy:id,name',
            'expenses.verifiedBy:id,name',
            'expenses.attachments.uploadedBy:id,name',
            'additionalFundRequests' => fn ($query) => $query->latest('id'),
            'additionalFundRequests.requestedBy:id,name',
            'fundReturns' => fn ($query) => $query->latest('returned_at'),
            'fundReturns.returnedBy:id,name',
            'fundReturns.attachments',
            'settlement.preparedBy:id,name',
            'settlement.approvedBy:id,name',
        ]);

        $availableAccountants = $user->isAdmin()
            ? User::query()
                ->where('role', UserRole::Accountant->value)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'designation'])
                ->map(fn (User $accountant): array => [
                    'id' => $accountant->id,
                    'name' => $accountant->name,
                    'email' => $accountant->email,
                    'designation' => $accountant->designation,
                ])
                ->values()
                ->all()
            : [];

        $auditLogs = AuditLog::query()
            ->where('project_id', $project->id)
            ->with('actor:id,name,role')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name ?? 'System',
                'actor_role' => $log->actor_role,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at?->toIso8601String(),
                'created_at_human' => $log->created_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'client_name' => $project->client_name,
                'description' => $project->description,
                'allocated_budget' => (string) $project->allocated_budget,
                'currency' => $project->currency,
                'status' => $project->status->value,
                'status_label' => $project->status->label(),
                'start_date' => $project->start_date?->toDateString(),
                'end_date' => $project->end_date?->toDateString(),
                'closed_at' => $project->closed_at?->toIso8601String(),
                'creator' => $project->creator ? [
                    'id' => $project->creator->id,
                    'name' => $project->creator->name,
                ] : null,
            ],
            'metrics' => $this->metricsService->forProject($project),
            'assignments' => $project->assignments->map(fn (ProjectAssignment $assignment): array => [
                'id' => $assignment->id,
                'user_id' => $assignment->user_id,
                'user_name' => $assignment->user?->name,
                'user_email' => $assignment->user?->email,
                'user_designation' => $assignment->user?->designation,
                'assignment_role' => $assignment->assignment_role->value,
                'assignment_role_label' => $assignment->assignment_role->label(),
                'is_active' => (bool) $assignment->is_active,
                'assigned_by_name' => $assignment->assignedBy?->name,
                'assigned_at' => $assignment->assigned_at?->toDateTimeString(),
                'revoked_at' => $assignment->revoked_at?->toDateTimeString(),
            ])->values()->all(),
            'availableAccountants' => $availableAccountants,
            'assignmentRoles' => array_map(fn (AssignmentRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ], AssignmentRole::cases()),
            'projectStatuses' => array_map(fn (ProjectStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], ProjectStatus::cases()),
            'requisitions' => $project->fundRequisitions->map(fn (FundRequisition $req): array => [
                'id' => $req->id,
                'requisition_number' => $req->requisition_number,
                'project_id' => $req->project_id,
                'project_code' => $project->code,
                'project_name' => $project->name,
                'currency' => $project->currency,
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
                'requested_by_name' => $req->requestedBy?->name,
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
                        && in_array($req->status, [\App\Enums\RequisitionStatus::Submitted, \App\Enums\RequisitionStatus::UnderReview], true),
                ],
            ])->values()->all(),
            'disbursements' => $project->fundDisbursements->map(fn (FundDisbursement $disbursement): array => [
                'id' => $disbursement->id,
                'disbursement_number' => $disbursement->disbursement_number,
                'fund_requisition_number' => $disbursement->fundRequisition?->requisition_number,
                'selected_items_count' => is_array($disbursement->fund_requisition_item_ids) ? count($disbursement->fund_requisition_item_ids) : 0,
                'amount' => (string) $disbursement->amount,
                'payment_method' => $disbursement->payment_method->value,
                'payment_method_label' => $disbursement->payment_method->label(),
                'reference_number' => $disbursement->reference_number,
                'payment_details' => $disbursement->payment_details ?? [],
                'disbursed_by_name' => $disbursement->disbursedBy?->name,
                'recipient_name' => $disbursement->recipient?->name,
                'received_by_name' => $disbursement->receivedBy?->name,
                'received_at' => $disbursement->received_at?->toDateTimeString(),
                'can_confirm_receipt' => $user->can('confirmReceipt', $disbursement),
                'disbursed_at' => $disbursement->disbursed_at?->toDateString(),
                'notes' => $disbursement->notes,
                'attachments' => $disbursement->attachments->map(fn (DocumentAttachment $att): array => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'file_size' => $att->file_size,
                    'download_url' => route('document-attachments.download', $att, false),
                ])->values()->all(),
            ])->values()->all(),
            'expenses' => $project->expenses->map(fn (Expense $expense): array => [
                'id' => $expense->id,
                'expense_number' => $expense->expense_number,
                'category' => $expense->category,
                'vendor_name' => $expense->vendor_name,
                'description' => $expense->description,
                'amount' => (string) $expense->amount,
                'expense_date' => $expense->expense_date?->toDateString(),
                'status' => $expense->status->value,
                'status_label' => $expense->status->label(),
                'recorded_by_name' => $expense->recordedBy?->name,
                'verified_by_name' => $expense->verifiedBy?->name,
                'can_resubmit' => $user->can('resubmit', $expense),
                'attachments' => $expense->attachments->map(fn (ExpenseAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'mime_type' => $attachment->mime_type,
                    'file_size' => $attachment->file_size,
                    'uploaded_by_name' => $attachment->uploadedBy?->name,
                    'download_url' => route('attachments.download', $attachment, false),
                    'created_at' => $attachment->created_at?->toDateTimeString(),
                ])->values()->all(),
            ])->values()->all(),
            'additionalFundRequests' => $project->additionalFundRequests->map(fn ($req): array => [
                'id' => $req->id,
                'request_number' => $req->request_number,
                'requested_amount' => (string) $req->requested_amount,
                'approved_amount' => $req->approved_amount !== null ? (string) $req->approved_amount : null,
                'justification' => $req->justification,
                'status' => $req->status->value,
                'status_label' => $req->status->label(),
                'requested_by_name' => $req->requestedBy?->name,
            ])->values()->all(),
            'fundReturns' => $project->fundReturns->map(fn (FundReturn $ret): array => [
                'id' => $ret->id,
                'return_number' => $ret->return_number,
                'amount' => (string) $ret->amount,
                'return_method' => $ret->return_method->value,
                'return_method_label' => $ret->return_method->label(),
                'reference_number' => $ret->reference_number,
                'reason' => $ret->reason,
                'status' => $ret->status->value,
                'status_label' => $ret->status->label(),
                'returned_by_name' => $ret->returnedBy?->name,
                'returned_at' => $ret->returned_at?->toDateString(),
                'attachments' => $ret->attachments->map(fn (DocumentAttachment $att): array => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'download_url' => route('document-attachments.download', $att, false),
                ])->values()->all(),
            ])->values()->all(),
            'settlement' => $project->settlement ? [
                'id' => $project->settlement->id,
                'settlement_number' => $project->settlement->settlement_number,
                'total_disbursed' => (string) $project->settlement->total_disbursed,
                'total_spent' => (string) $project->settlement->total_spent,
                'total_returned' => (string) $project->settlement->total_returned,
                'variance_amount' => (string) $project->settlement->variance_amount,
                'status' => $project->settlement->status->value,
                'status_label' => $project->settlement->status->label(),
                'closing_notes' => $project->settlement->closing_notes,
                'prepared_by_name' => $project->settlement->preparedBy?->name,
                'approved_by_name' => $project->settlement->approvedBy?->name,
                'settled_at' => $project->settlement->settled_at?->toDateTimeString(),
            ] : null,
            'auditLogs' => $auditLogs,
            'attachmentConfig' => [
                'max_kb' => (int) config('portal.attachment_max_kb', 10240),
                'allowed_mimes' => config('portal.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']),
            ],
            'paymentMethods' => array_map(fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ], PaymentMethod::cases()),
            'returnMethods' => array_map(fn (string $value): array => [
                'value' => $value,
                'label' => PaymentMethod::from($value)->label(),
            ], PaymentMethod::returnValues()),
            'can' => [
                'update' => $user->can('update', $project),
                'manageAssignments' => $user->can('manageAssignments', $project),
                'uploadAttachment' => $user->can('uploadAttachment', $project),
                'createRequisition' => $user->can('create', [FundRequisition::class, $project]),
                'createDisbursement' => $user->can('create', [FundDisbursement::class, $project]),
                'createExpense' => $user->can('create', [Expense::class, $project]),
                'verifyExpense' => $user->isAdmin(),
                'createAdditionalFund' => $user->can('create', [AdditionalFundRequest::class, $project]),
                'reviewAdditionalFund' => $user->isAdmin(),
                'createFundReturn' => $user->can('create', [FundReturn::class, $project]),
                'reviewFundReturn' => $user->isAdmin(),
                'manageSettlement' => $user->can('manage', [ProjectSettlement::class, $project]),
            ],
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validated();
        $oldValues = [
            'code' => $project->code,
            'name' => $project->name,
            'allocated_budget' => (string) $project->allocated_budget,
            'status' => $project->status->value,
        ];

        $newStatus = $validated['status'] ?? $project->status->value;
        $closedAt = $newStatus === ProjectStatus::Closed->value
            ? ($project->closed_at ?? now())
            : null;

        $project->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'client_name' => $validated['client_name'] ?? null,
            'description' => $validated['description'] ?? null,
            'allocated_budget' => $validated['allocated_budget'],
            'currency' => strtoupper((string) ($validated['currency'] ?? $project->currency)),
            'status' => $newStatus,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'closed_at' => $closedAt,
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'project.updated',
            auditable: $project,
            projectId: $project->id,
            oldValues: $oldValues,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'allocated_budget' => (string) $project->allocated_budget,
                'status' => $project->status->value,
            ],
            request: $request,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }
}
