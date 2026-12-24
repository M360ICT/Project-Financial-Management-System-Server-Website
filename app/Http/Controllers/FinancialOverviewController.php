<?php

namespace App\Http\Controllers;

use App\Models\AdditionalFundRequest;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundReturn;
use App\Models\Project;
use App\Models\ProjectSettlement;
use App\Services\ProjectMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinancialOverviewController extends Controller
{
    public function __construct(
        private readonly ProjectMetricsService $metricsService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $selectedProjectId = $request->filled('project_id') ? (int) $request->query('project_id') : null;

        $selectedProject = null;
        if ($selectedProjectId !== null) {
            $selectedProject = Project::query()->find($selectedProjectId);
            if ($selectedProject !== null && ! $user->isAdmin() && ! $user->isAssignedTo($selectedProject)) {
                abort(403, 'You do not have permission to view financial records for this project.');
            }
            if ($selectedProject === null) {
                $selectedProjectId = null;
            }
        }

        $visibleProjects = Project::query()
            ->visibleTo($user)
            ->orderBy('code')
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

        $metrics = $selectedProject !== null
            ? $this->metricsService->forProject($selectedProject)
            : $this->metricsService->forUser($user);

        $requisitions = FundRequisition::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'requestedBy:id,name'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (FundRequisition $req): array => [
                'id' => $req->id,
                'requisition_number' => $req->requisition_number,
                'project' => $req->project?->only(['id', 'code', 'name', 'currency']),
                'title' => $req->title,
                'requested_amount' => (string) $req->requested_amount,
                'approved_amount' => $req->approved_amount !== null ? (string) $req->approved_amount : null,
                'status' => $req->status->value,
                'status_label' => $req->status->label(),
                'requested_by_name' => $req->requestedBy?->name,
                'needed_by_date' => $req->needed_by_date?->toDateString(),
            ])
            ->values()
            ->all();

        $disbursements = FundDisbursement::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'disbursedBy:id,name', 'recipient:id,name'])
            ->latest('disbursed_at')
            ->limit(25)
            ->get()
            ->map(fn (FundDisbursement $item): array => [
                'id' => $item->id,
                'disbursement_number' => $item->disbursement_number,
                'project' => $item->project?->only(['id', 'code', 'name', 'currency']),
                'amount' => (string) $item->amount,
                'payment_method' => $item->payment_method->value,
                'payment_method_label' => $item->payment_method->label(),
                'reference_number' => $item->reference_number,
                'disbursed_by_name' => $item->disbursedBy?->name,
                'recipient_name' => $item->recipient?->name,
                'disbursed_at' => $item->disbursed_at?->toDateString(),
            ])
            ->values()
            ->all();

        $expenses = Expense::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'recordedBy:id,name', 'attachments'])
            ->latest('expense_date')
            ->limit(25)
            ->get()
            ->map(fn (Expense $expense): array => [
                'id' => $expense->id,
                'expense_number' => $expense->expense_number,
                'project' => $expense->project?->only(['id', 'code', 'name', 'currency']),
                'category' => $expense->category,
                'vendor_name' => $expense->vendor_name,
                'amount' => (string) $expense->amount,
                'expense_date' => $expense->expense_date?->toDateString(),
                'status' => $expense->status->value,
                'status_label' => $expense->status->label(),
                'recorded_by_name' => $expense->recordedBy?->name,
                'attachments' => $expense->attachments->map(fn (ExpenseAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'download_url' => route('attachments.download', $attachment, false),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $additionalFundRequests = AdditionalFundRequest::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'requestedBy:id,name'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (AdditionalFundRequest $req): array => [
                'id' => $req->id,
                'request_number' => $req->request_number,
                'project' => $req->project?->only(['id', 'code', 'name', 'currency']),
                'requested_amount' => (string) $req->requested_amount,
                'approved_amount' => $req->approved_amount !== null ? (string) $req->approved_amount : null,
                'justification' => $req->justification,
                'status' => $req->status->value,
                'status_label' => $req->status->label(),
                'requested_by_name' => $req->requestedBy?->name,
            ])
            ->values()
            ->all();

        $fundReturns = FundReturn::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'returnedBy:id,name'])
            ->latest('returned_at')
            ->limit(25)
            ->get()
            ->map(fn (FundReturn $ret): array => [
                'id' => $ret->id,
                'return_number' => $ret->return_number,
                'project' => $ret->project?->only(['id', 'code', 'name', 'currency']),
                'amount' => (string) $ret->amount,
                'return_method' => $ret->return_method->value,
                'return_method_label' => $ret->return_method->label(),
                'status' => $ret->status->value,
                'status_label' => $ret->status->label(),
                'returned_by_name' => $ret->returnedBy?->name,
                'returned_at' => $ret->returned_at?->toDateString(),
            ])
            ->values()
            ->all();

        $settlements = ProjectSettlement::query()
            ->visibleTo($user)
            ->when($selectedProjectId !== null, fn ($q) => $q->where('project_id', $selectedProjectId))
            ->with(['project:id,code,name,currency', 'preparedBy:id,name'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (ProjectSettlement $settlement): array => [
                'id' => $settlement->id,
                'settlement_number' => $settlement->settlement_number,
                'project' => $settlement->project?->only(['id', 'code', 'name', 'currency']),
                'total_disbursed' => (string) $settlement->total_disbursed,
                'total_spent' => (string) $settlement->total_spent,
                'total_returned' => (string) $settlement->total_returned,
                'variance_amount' => (string) $settlement->variance_amount,
                'status' => $settlement->status->value,
                'status_label' => $settlement->status->label(),
                'prepared_by_name' => $settlement->preparedBy?->name,
            ])
            ->values()
            ->all();

        return Inertia::render('Financial/Overview', [
            'metrics' => $metrics,
            'projects' => $visibleProjects,
            'selectedProjectId' => $selectedProjectId,
            'requisitions' => $requisitions,
            'disbursements' => $disbursements,
            'expenses' => $expenses,
            'additionalFundRequests' => $additionalFundRequests,
            'fundReturns' => $fundReturns,
            'settlements' => $settlements,
        ]);
    }
}
