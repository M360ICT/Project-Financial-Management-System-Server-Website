<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseAttachmentRequest;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\Project;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseAttachmentController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreExpenseAttachmentRequest $request, Project $project, Expense $expense): RedirectResponse
    {
        Gate::authorize('view', $project);
        Gate::authorize('uploadAttachment', $expense);

        abort_unless($expense->project_id === $project->id, 404);

        $stored = $this->privateStorage->storeUploadedFile(
            projectId: $project->id,
            file: $request->file('file'),
        );

        $attachment = ExpenseAttachment::query()->create([
            'project_id' => $project->id,
            'expense_id' => $expense->id,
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
            action: 'expense.attachment.uploaded',
            auditable: $attachment,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'expense_id' => $expense->id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'file_size' => $attachment->file_size,
            ],
            request: $request,
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Receipt attachment uploaded securely.');
    }

    public function download(Request $request, ExpenseAttachment $expenseAttachment): StreamedResponse
    {
        Gate::authorize('download', $expenseAttachment);

        if (! $this->privateStorage->exists($expenseAttachment->storage_path, $expenseAttachment->disk ?: 'private')) {
            abort(404, 'Attachment file not found.');
        }

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'expense.attachment.downloaded',
            auditable: $expenseAttachment,
            projectId: $expenseAttachment->project_id,
            oldValues: null,
            newValues: [
                'attachment_id' => $expenseAttachment->id,
                'original_name' => $expenseAttachment->original_name,
            ],
            request: $request,
        );

        return $this->privateStorage->streamDownload(
            attachment: $expenseAttachment,
            inline: $request->boolean('inline'),
        );
    }
}
