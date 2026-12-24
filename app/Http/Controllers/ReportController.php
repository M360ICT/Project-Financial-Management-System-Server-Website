<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Services\ProjectMetricsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ProjectMetricsService $metricsService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get()
            ->map(function (Project $project): array {
                $metrics = $this->metricsService->forProject($project);

                return [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'status' => $project->status->value,
                    'status_label' => $project->status->label(),
                    'currency' => $project->currency,
                    'metrics' => $metrics,
                ];
            })
            ->values()
            ->all();

        $recentDisbursements = FundDisbursement::query()
            ->visibleTo($user)
            ->with(['project:id,code,name,currency', 'recipient:id,name'])
            ->latest('disbursed_at')
            ->limit(15)
            ->get()
            ->map(fn (FundDisbursement $d): array => [
                'id' => $d->id,
                'disbursement_number' => $d->disbursement_number,
                'project_code' => $d->project?->code,
                'currency' => $d->project?->currency ?? 'BDT',
                'payment_method_label' => $d->payment_method->label(),
                'reference_number' => $d->reference_number,
                'recipient_name' => $d->recipient?->name,
                'amount' => (string) $d->amount,
                'disbursed_at' => $d->disbursed_at?->toDateString(),
            ])
            ->values()
            ->all();

        return Inertia::render('Reports/Index', [
            'projects' => $projects,
            'recentDisbursements' => $recentDisbursements,
        ]);
    }

    public function downloadPdf(Request $request): HttpResponse
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('code')
            ->get()
            ->map(fn (Project $project): array => [
                'code' => $project->code,
                'name' => $project->name,
                'status_label' => $project->status->label(),
                'currency' => $project->currency,
                'metrics' => $this->metricsService->forProject($project),
            ])
            ->values()
            ->all();

        $disbursements = FundDisbursement::query()
            ->visibleTo($user)
            ->with(['project:id,code,currency', 'recipient:id,name'])
            ->latest('disbursed_at')
            ->limit(30)
            ->get()
            ->map(fn (FundDisbursement $d): array => [
                'disbursement_number' => $d->disbursement_number,
                'project_code' => $d->project?->code,
                'currency' => $d->project?->currency ?? 'BDT',
                'payment_method_label' => $d->payment_method->label(),
                'recipient_name' => $d->recipient?->name,
                'amount' => (string) $d->amount,
                'disbursed_at' => $d->disbursed_at?->toDateString(),
            ])
            ->values()
            ->all();

        $pdf = Pdf::loadView('reports.pdf', [
            'projects' => $projects,
            'disbursements' => $disbursements,
            'generatedAt' => now()->format('Y-m-d H:i'),
            'generatedBy' => $user->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('pfms-financial-summary-' . now()->format('Ymd-His') . '.pdf');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $type = (string) $request->query('type', 'projects');

        $filename = sprintf('pfms-%s-report-%s.csv', $type, now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($user, $type): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            if ($type === 'disbursements') {
                fputcsv($handle, ['Disbursement #', 'Project', 'Method', 'Reference', 'Recipient', 'Currency', 'Amount', 'Date']);
                FundDisbursement::query()
                    ->visibleTo($user)
                    ->with(['project:id,code,currency', 'recipient:id,name'])
                    ->latest('disbursed_at')
                    ->each(function (FundDisbursement $row) use ($handle): void {
                        fputcsv($handle, [
                            $row->disbursement_number,
                            $row->project?->code,
                            $row->payment_method->label(),
                            $row->reference_number ?? '',
                            $row->recipient?->name ?? '',
                            $row->project?->currency ?? 'BDT',
                            (string) $row->amount,
                            $row->disbursed_at?->toDateString() ?? '',
                        ]);
                    });
            } elseif ($type === 'expenses') {
                fputcsv($handle, ['Expense #', 'Project', 'Category', 'Vendor', 'Description', 'Status', 'Currency', 'Amount', 'Date']);
                Expense::query()
                    ->visibleTo($user)
                    ->with(['project:id,code,currency'])
                    ->latest('expense_date')
                    ->each(function (Expense $row) use ($handle): void {
                        fputcsv($handle, [
                            $row->expense_number,
                            $row->project?->code,
                            $row->category,
                            $row->vendor_name ?? '',
                            $row->description,
                            $row->status->label(),
                            $row->project?->currency ?? 'BDT',
                            (string) $row->amount,
                            $row->expense_date?->toDateString() ?? '',
                        ]);
                    });
            } elseif ($type === 'requisitions') {
                fputcsv($handle, ['Requisition #', 'Project', 'Title', 'Status', 'Currency', 'Requested', 'Approved', 'Submitted At']);
                FundRequisition::query()
                    ->visibleTo($user)
                    ->with(['project:id,code,currency'])
                    ->latest('id')
                    ->each(function (FundRequisition $row) use ($handle): void {
                        fputcsv($handle, [
                            $row->requisition_number,
                            $row->project?->code,
                            $row->title,
                            $row->status->label(),
                            $row->project?->currency ?? 'BDT',
                            (string) $row->requested_amount,
                            $row->approved_amount !== null ? (string) $row->approved_amount : '',
                            $row->submitted_at?->toDateTimeString() ?? '',
                        ]);
                    });
            } else {
                fputcsv($handle, ['Code', 'Project Name', 'Status', 'Currency', 'Budget', 'Requisitioned', 'Disbursed', 'Expensed', 'Returned', 'Remaining Balance']);
                Project::query()
                    ->visibleTo($user)
                    ->orderBy('code')
                    ->each(function (Project $project) use ($handle): void {
                        $m = $this->metricsService->forProject($project);
                        fputcsv($handle, [
                            $project->code,
                            $project->name,
                            $project->status->label(),
                            $project->currency,
                            $m['total_budget'],
                            $m['total_requisitioned'],
                            $m['total_disbursed'],
                            $m['total_expensed'],
                            $m['total_returned'],
                            $m['remaining_balance'],
                        ]);
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
