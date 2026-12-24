<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseStatus;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\VerifyExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\FundDisbursement;
use App\Models\Project;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreExpenseRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('create', [Expense::class, $project]);

        $validated = $request->validated();
        $user = $request->user();
        $disbursementId = isset($validated['fund_disbursement_id']) && $validated['fund_disbursement_id'] !== ''
            ? (int) $validated['fund_disbursement_id']
            : null;

        if ($disbursementId !== null) {
            $belongsToProject = FundDisbursement::query()
                ->where('project_id', $project->id)
                ->where('id', $disbursementId)
                ->exists();

            if (! $belongsToProject) {
                throw ValidationException::withMessages([
                    'fund_disbursement_id' => 'Selected disbursement does not belong to this project.',
                ]);
            }
        }

        $expense = DB::transaction(function () use ($project, $user, $validated, $disbursementId, $request): Expense {
            $expense = Expense::query()->create([
                'expense_number' => $this->generateExpenseNumber($project),
                'project_id' => $project->id,
                'fund_disbursement_id' => $disbursementId,
                'recorded_by' => $user->id,
                'category' => trim((string) $validated['category']),
                'vendor_name' => isset($validated['vendor_name']) && trim((string) $validated['vendor_name']) !== ''
                    ? trim((string) $validated['vendor_name'])
                    : null,
                'description' => trim((string) $validated['description']),
                'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                'expense_date' => $validated['expense_date'],
                'status' => ExpenseStatus::Recorded->value,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $stored = $this->privateStorage->storeUploadedFile(
                        projectId: $project->id,
                        file: $file,
                    );

                    ExpenseAttachment::query()->create([
                        'project_id' => $project->id,
                        'expense_id' => $expense->id,
                        'uploaded_by' => $user->id,
                        'disk' => $stored['disk'],
                        'storage_path' => $stored['storage_path'],
                        'original_name' => $stored['original_name'],
                        'mime_type' => $stored['mime_type'],
                        'file_size' => $stored['file_size'],
                        'checksum_sha256' => $stored['checksum_sha256'],
                    ]);
                }
            }

            return $expense;
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'expense.recorded',
            auditable: $expense,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'expense_number' => $expense->expense_number,
                'category' => $expense->category,
                'amount' => (string) $expense->amount,
                'status' => $expense->status->value,
            ],
            request: $request,
        );

        return back()->with('success', "Expense {$expense->expense_number} recorded.");
    }

    public function verify(VerifyExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('verify', $expense);

        $newStatus = ExpenseStatus::from($request->validated()['status']);
        $oldStatus = $expense->status->value;

        $expense->update([
            'status' => $newStatus->value,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: $newStatus === ExpenseStatus::Verified ? 'expense.verified' : 'expense.flagged',
            auditable: $expense,
            projectId: $expense->project_id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus->value],
            request: $request,
        );

        return back()->with('success', "Expense {$expense->expense_number} marked as {$newStatus->label()}.");
    }

    public function resubmit(StoreExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('resubmit', $expense);

        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($expense, $validated, $user, $request): void {
            $expense->update([
                'category' => trim((string) $validated['category']),
                'vendor_name' => isset($validated['vendor_name']) && trim((string) $validated['vendor_name']) !== ''
                    ? trim((string) $validated['vendor_name'])
                    : null,
                'description' => trim((string) $validated['description']),
                'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                'expense_date' => $validated['expense_date'],
                'status' => ExpenseStatus::Recorded->value,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $stored = $this->privateStorage->storeUploadedFile(
                        projectId: $expense->project_id,
                        file: $file,
                    );

                    ExpenseAttachment::query()->create([
                        'project_id' => $expense->project_id,
                        'expense_id' => $expense->id,
                        'uploaded_by' => $user->id,
                        'disk' => $stored['disk'],
                        'storage_path' => $stored['storage_path'],
                        'original_name' => $stored['original_name'],
                        'mime_type' => $stored['mime_type'],
                        'file_size' => $stored['file_size'],
                        'checksum_sha256' => $stored['checksum_sha256'],
                    ]);
                }
            }
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'expense.resubmitted',
            auditable: $expense,
            projectId: $expense->project_id,
            oldValues: ['status' => ExpenseStatus::Flagged->value],
            newValues: [
                'expense_number' => $expense->expense_number,
                'amount' => (string) $expense->amount,
                'status' => ExpenseStatus::Recorded->value,
            ],
            request: $request,
        );

        return back()->with('success', "Expense {$expense->expense_number} updated and resubmitted for verification.");
    }

    private function generateExpenseNumber(Project $project): string
    {
        do {
            $candidate = sprintf('EXP-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (Expense::query()->where('expense_number', $candidate)->exists());

        return $candidate;
    }
}
