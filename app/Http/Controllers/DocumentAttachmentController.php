<?php

namespace App\Http\Controllers;

use App\Models\DocumentAttachment;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentAttachmentController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function download(Request $request, DocumentAttachment $documentAttachment): StreamedResponse
    {
        Gate::authorize('download', $documentAttachment);

        $disk = $documentAttachment->disk ?: 'private';
        if (! $this->privateStorage->exists($documentAttachment->storage_path, $disk)) {
            abort(404, 'Attachment file not found.');
        }

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'document.attachment.downloaded',
            auditable: $documentAttachment,
            projectId: $documentAttachment->project_id,
            oldValues: null,
            newValues: [
                'attachment_id' => $documentAttachment->id,
                'original_name' => $documentAttachment->original_name,
            ],
            request: $request,
        );

        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';
        $safeName = str_replace(['"', '\\', '/', "\r", "\n"], '_', $documentAttachment->original_name);

        return Storage::disk($disk)->response(
            $documentAttachment->storage_path,
            $safeName,
            [
                'Content-Type' => $documentAttachment->mime_type,
                'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
