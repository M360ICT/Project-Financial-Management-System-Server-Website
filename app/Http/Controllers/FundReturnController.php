<?php

namespace App\Http\Controllers;

use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\ReviewFundReturnRequest;
use App\Http\Requests\StoreFundReturnRequest;
use App\Models\DocumentAttachment;
use App\Models\FundReturn;
use App\Models\Project;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FundReturnController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function store(StoreFundReturnRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('create', [FundReturn::class, $project]);

        $validated = $request->validated();
        $user = $request->user();

        $fundReturn = DB::transaction(function () use ($project, $user, $validated, $request): FundReturn {
            $fundReturn = FundReturn::query()->create([
                'return_number' => $this->generateReturnNumber($project),
                'project_id' => $project->id,
                'returned_by' => $user->id,
                'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                'return_method' => PaymentMethod::from($validated['return_method'])->value,
                'reference_number' => isset($validated['reference_number']) && trim((string) $validated['reference_number']) !== ''
                    ? trim((string) $validated['reference_number'])
                    : null,
                'reason' => trim((string) $validated['reason']),
                'status' => FundReturnStatus::Initiated->value,
                'returned_at' => $validated['returned_at'] ?? now(),
            ]);

            if ($request->hasFile('attachment')) {
                $stored = $this->privateStorage->storeUploadedFile(
                    projectId: $project->id,
                    file: $request->file('attachment'),
                );

                DocumentAttachment::query()->create([
                    'project_id' => $project->id,
                    'attachable_type' => $fundReturn->getMorphClass(),
                    'attachable_id' => $fundReturn->id,
                    'uploaded_by' => $user->id,
                    'disk' => $stored['disk'],
                    'storage_path' => $stored['storage_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'checksum_sha256' => $stored['checksum_sha256'],
                ]);
            }

            return $fundReturn;
        });

        $this->auditTrail->record(
            actor: $user,
            action: 'fund_return.initiated',
            auditable: $fundReturn,
            projectId: $project->id,
            oldValues: null,
            newValues: [
                'return_number' => $fundReturn->return_number,
                'amount' => (string) $fundReturn->amount,
                'return_method' => $fundReturn->return_method->value,
                'status' => $fundReturn->status->value,
            ],
            request: $request,
        );

        return back()->with('success', "Fund return {$fundReturn->return_number} submitted for Admin confirmation.");
    }

    public function review(ReviewFundReturnRequest $request, FundReturn $fundReturn): RedirectResponse
    {
        Gate::authorize('review', $fundReturn);

        $newStatus = FundReturnStatus::from($request->validated()['status']);
        $admin = $request->user();

        $updated = DB::transaction(function () use ($fundReturn, $newStatus, $admin): FundReturn {
            $locked = FundReturn::query()->lockForUpdate()->findOrFail($fundReturn->id);

            if ($locked->status !== FundReturnStatus::Initiated) {
                throw ValidationException::withMessages([
                    'status' => 'Only initiated fund returns can be reviewed.',
                ]);
            }

            $locked->update([
                'status' => $newStatus->value,
                'received_by' => $admin->id,
                'acknowledged_at' => now(),
            ]);

            return $locked;
        });

        $this->auditTrail->record(
            actor: $admin,
            action: $newStatus === FundReturnStatus::Acknowledged ? 'fund_return.acknowledged' : 'fund_return.rejected',
            auditable: $updated,
            projectId: $updated->project_id,
            oldValues: ['status' => FundReturnStatus::Initiated->value],
            newValues: ['status' => $updated->status->value],
            request: $request,
        );

        return back()->with('success', "Fund return {$updated->return_number} {$newStatus->label()}.");
    }

    private function generateReturnNumber(Project $project): string
    {
        do {
            $candidate = sprintf('RET-%d-%s', $project->id, strtoupper(Str::random(6)));
        } while (FundReturn::query()->where('return_number', $candidate)->exists());

        return $candidate;
    }
}
