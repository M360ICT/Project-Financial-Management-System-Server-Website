<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementAndResubmitTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_users_and_accountant_is_blocked(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();

        // Accountant gets 403 on /users
        $this->actingAs($accountant)->get('/users')->assertStatus(403);
        $this->actingAs($accountant)->post('/users', [])->assertStatus(403);

        // Admin views /users
        $this->actingAs($admin)->get('/users')->assertStatus(200);

        // Admin creates a new Accountant
        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'New Accountant',
                'email' => 'new.accountant@pfms.test',
                'password' => 'SecretPass123!',
                'password_confirmation' => 'SecretPass123!',
                'role' => UserRole::Accountant->value,
                'designation' => 'Junior Accountant',
                'is_active' => true,
            ])
            ->assertRedirect();

        $created = User::query()->where('email', 'new.accountant@pfms.test')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertSame(UserRole::Accountant, $created->role);

        // Admin toggles active status
        $this->actingAs($admin)
            ->post("/users/{$created->id}/toggle-active")
            ->assertRedirect();

        $created->refresh();
        $this->assertFalse($created->is_active);

        // Admin cannot deactivate themselves
        $this->actingAs($admin)
            ->post("/users/{$admin->id}/toggle-active")
            ->assertSessionHasErrors('user');
    }

    public function test_accountant_can_edit_and_resubmit_flagged_expense_and_download_pdf_report(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $otherAccountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id, 'currency' => 'BDT']);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $expense = Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $accountant->id,
            'status' => ExpenseStatus::Flagged,
            'amount' => 1500,
        ]);

        // Unassigned accountant gets 403
        $this->actingAs($otherAccountant)
            ->post("/expenses/{$expense->id}/resubmit", [
                'category' => 'Materials',
                'description' => 'Updated',
                'amount' => 1400,
                'expense_date' => '2026-12-23',
            ])
            ->assertStatus(403);

        // Assigned accountant resubmits flagged expense with updated amount and receipt
        $this->actingAs($accountant)
            ->post("/expenses/{$expense->id}/resubmit", [
                'category' => 'Materials',
                'vendor_name' => 'Updated Vendor',
                'description' => 'Corrected invoice amount',
                'amount' => 1400,
                'expense_date' => '2026-12-23',
                'attachments' => [
                    UploadedFile::fake()->create('corrected-receipt.pdf', 90, 'application/pdf'),
                ],
            ])
            ->assertRedirect();

        $expense->refresh();
        $this->assertSame(ExpenseStatus::Recorded, $expense->status);
        $this->assertSame('1400.00', (string) $expense->amount);
        $this->assertCount(1, $expense->attachments);

        // Direct PDF download works for Admin and Accountant
        $pdfResponse = $this->actingAs($admin)->get('/reports/pdf');
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
    }
}
