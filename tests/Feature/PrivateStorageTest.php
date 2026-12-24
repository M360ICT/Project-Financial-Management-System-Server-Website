<?php

namespace Tests\Feature;

use App\Enums\AssignmentRole;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_disk_is_not_publicly_served_or_symlinked(): void
    {
        $this->assertFalse((bool) config('filesystems.disks.private.serve'));
        $this->assertFileDoesNotExist(public_path('storage/private'));
        $this->assertFalse(is_link(public_path('storage/private')));
    }

    public function test_authorized_admin_and_assigned_accountant_can_upload_and_download_with_audit_trail(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $assignedAccountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $assignedAccountant->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::Accountant,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $expense = Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $assignedAccountant->id,
        ]);

        // 1. Assigned Accountant uploads a PDF receipt
        $pdfFile = UploadedFile::fake()->createWithContent(
            'vendor-receipt-01.pdf',
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n"
        );

        $this->actingAs($assignedAccountant)
            ->post("/projects/{$project->id}/expenses/{$expense->id}/attachments", [
                'file' => $pdfFile,
            ])
            ->assertRedirect("/projects/{$project->id}");

        $pdfAttachment = ExpenseAttachment::query()
            ->where('expense_id', $expense->id)
            ->where('original_name', 'vendor-receipt-01.pdf')
            ->firstOrFail();

        $this->assertSame('private', $pdfAttachment->disk);
        $this->assertStringStartsWith("expenses/{$project->id}/", $pdfAttachment->storage_path);
        $this->assertStringNotContainsString('vendor-receipt-01', $pdfAttachment->storage_path);
        Storage::disk('private')->assertExists($pdfAttachment->storage_path);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $assignedAccountant->id,
            'project_id' => $project->id,
            'action' => 'expense.attachment.uploaded',
            'auditable_id' => $pdfAttachment->id,
        ]);

        // 2. Assigned Accountant downloads the PDF receipt
        $downloadResponse = $this->actingAs($assignedAccountant)
            ->get("/attachments/{$pdfAttachment->id}/download");

        $downloadResponse->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString(
            'vendor-receipt-01.pdf',
            (string) $downloadResponse->headers->get('Content-Disposition')
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $assignedAccountant->id,
            'project_id' => $project->id,
            'action' => 'expense.attachment.downloaded',
            'auditable_id' => $pdfAttachment->id,
        ]);

        // 3. Admin uploads an image receipt and downloads it
        $imageFile = UploadedFile::fake()->image('site-photo.png', 200, 200);

        $this->actingAs($admin)
            ->post("/projects/{$project->id}/expenses/{$expense->id}/attachments", [
                'file' => $imageFile,
            ])
            ->assertRedirect("/projects/{$project->id}");

        $imageAttachment = ExpenseAttachment::query()
            ->where('expense_id', $expense->id)
            ->where('original_name', 'site-photo.png')
            ->firstOrFail();

        Storage::disk('private')->assertExists($imageAttachment->storage_path);

        $this->actingAs($admin)
            ->get("/attachments/{$imageAttachment->id}/download")
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_unassigned_accountant_gets_403_on_upload_and_download(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $unassignedAccountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);
        $expense = Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $admin->id,
        ]);

        Storage::disk('private')->put("expenses/{$project->id}/seeded-test.pdf", '%PDF-1.4');
        $attachment = ExpenseAttachment::query()->create([
            'project_id' => $project->id,
            'expense_id' => $expense->id,
            'uploaded_by' => $admin->id,
            'disk' => 'private',
            'storage_path' => "expenses/{$project->id}/seeded-test.pdf",
            'original_name' => 'seeded-test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 8,
            'checksum_sha256' => hash('sha256', '%PDF-1.4'),
        ]);

        $this->actingAs($unassignedAccountant);

        $this->post("/projects/{$project->id}/expenses/{$expense->id}/attachments", [
            'file' => UploadedFile::fake()->createWithContent('forbidden.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertStatus(403);

        $this->get("/attachments/{$attachment->id}/download")
            ->assertStatus(403);
    }

    public function test_invalid_mime_or_extension_is_rejected_with_422(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);
        $expense = Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $admin->id,
        ]);

        $invalidFile = UploadedFile::fake()->createWithContent('payload.php', '<?php phpinfo();');

        $response = $this->actingAs($admin)
            ->postJson("/projects/{$project->id}/expenses/{$expense->id}/attachments", [
                'file' => $invalidFile,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('expense_attachments', 0);
    }
}
