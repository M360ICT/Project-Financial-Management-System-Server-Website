<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Enums\RequisitionStatus;
use App\Models\DocumentAttachment;
use App\Models\Expense;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisbursementAndExpenseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_disburse_via_cash_bank_or_cheque_with_receipt_and_over_disbursement_is_blocked(): void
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

        $requisition = FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => 10000,
            'approved_amount' => 10000,
            'status' => RequisitionStatus::Approved,
        ]);

        // Over-disbursement is rejected
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/disbursements", [
                'fund_requisition_id' => $requisition->id,
                'recipient_user_id' => $accountant->id,
                'amount' => 12000,
                'payment_method' => PaymentMethod::Cheque->value,
                'reference_number' => 'CHQ-101',
            ])
            ->assertSessionHasErrors('amount');

        // Partial disbursement via Bank Transfer with slip attachment
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/disbursements", [
                'fund_requisition_id' => $requisition->id,
                'recipient_user_id' => $accountant->id,
                'amount' => 6000,
                'payment_method' => PaymentMethod::BankTransfer->value,
                'reference_number' => 'TRX-9001',
                'attachment' => UploadedFile::fake()->create('bank-slip.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Approved, $requisition->status);

        // Remaining disbursement via Cash completes requisition
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/disbursements", [
                'fund_requisition_id' => $requisition->id,
                'recipient_user_id' => $accountant->id,
                'amount' => 4000,
                'payment_method' => PaymentMethod::Cash->value,
            ])
            ->assertRedirect();

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Disbursed, $requisition->status);
        $this->assertCount(2, FundDisbursement::query()->where('fund_requisition_id', $requisition->id)->get());

        $attachment = DocumentAttachment::query()->firstOrFail();
        $this->actingAs($accountant)
            ->get("/document-attachments/{$attachment->id}/download")
            ->assertStatus(200);

        $this->actingAs($otherAccountant)
            ->get("/document-attachments/{$attachment->id}/download")
            ->assertStatus(403);
    }

    public function test_accountant_can_record_expense_with_receipts_and_admin_can_verify(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id, 'currency' => 'BDT']);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/expenses", [
                'category' => 'Materials',
                'vendor_name' => 'Seven Rings',
                'description' => '50 bags of cement',
                'amount' => 25000,
                'expense_date' => '2026-12-23',
                'attachments' => [
                    UploadedFile::fake()->image('invoice.png'),
                ],
            ])
            ->assertRedirect();

        $expense = Expense::query()->firstOrFail();
        $this->assertSame(ExpenseStatus::Recorded, $expense->status);
        $this->assertCount(1, $expense->attachments);

        // Accountant cannot verify expense
        $this->actingAs($accountant)
            ->post("/expenses/{$expense->id}/verify", ['status' => ExpenseStatus::Verified->value])
            ->assertStatus(403);

        // Admin verifies expense
        $this->actingAs($admin)
            ->post("/expenses/{$expense->id}/verify", ['status' => ExpenseStatus::Verified->value])
            ->assertRedirect();

        $expense->refresh();
        $this->assertSame(ExpenseStatus::Verified, $expense->status);
    }

    public function test_admin_can_disburse_selected_breakdown_items_and_accountant_can_attach_cheque_under_approved_requisition(): void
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

        // Accountant submits breakdown requisition
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Cement & Sand',
                'purpose' => 'Foundation materials',
                'request_type' => 'category',
                'items' => [
                    ['category' => 'Cement', 'description' => '', 'quantity' => 10, 'unit_cost' => 500],
                    ['category' => 'Sand', 'description' => '', 'quantity' => 5, 'unit_cost' => 1000],
                ],
            ])
            ->assertRedirect();

        $requisition = FundRequisition::query()->with('items')->latest('id')->firstOrFail();
        $cementItem = $requisition->items->firstWhere('category', 'Cement');
        $sandItem = $requisition->items->firstWhere('category', 'Sand');

        // Admin approves requisition
        $this->actingAs($admin)
            ->post("/requisitions/{$requisition->id}/review", ['decision' => 'approved'])
            ->assertRedirect();

        // Admin disburses ONLY Cement item via Cash
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/disbursements", [
                'fund_requisition_id' => $requisition->id,
                'selected_item_ids' => [$cementItem->id],
                'recipient_user_id' => $accountant->id,
                'amount' => 5000,
                'payment_method' => PaymentMethod::Cash->value,
            ])
            ->assertRedirect();

        $cementItem->refresh();
        $sandItem->refresh();
        $this->assertTrue($cementItem->is_disbursed);
        $this->assertFalse($sandItem->is_disbursed);

        // Double-paying the same breakdown item is blocked
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/disbursements", [
                'fund_requisition_id' => $requisition->id,
                'selected_item_ids' => [$cementItem->id],
                'recipient_user_id' => $accountant->id,
                'amount' => 5000,
                'payment_method' => PaymentMethod::Cheque->value,
            ])
            ->assertSessionHasErrors('selected_item_ids');

        // Accountant attaches cheque copy under the approved requisition
        $this->actingAs($accountant)
            ->post("/requisitions/{$requisition->id}/attachments", [
                'file' => UploadedFile::fake()->create('cheque-copy.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $att = DocumentAttachment::query()->latest('id')->firstOrFail();
        $this->assertSame($requisition->id, $att->attachable_id);

        $this->actingAs($otherAccountant)
            ->post("/requisitions/{$requisition->id}/attachments", [
                'file' => UploadedFile::fake()->create('hack.pdf', 50, 'application/pdf'),
            ])
            ->assertStatus(403);
    }

    public function test_admin_partial_item_approval_with_inline_bank_payment_proof_and_accountant_confirm_received(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id, 'currency' => 'BDT']);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        // Accountant submits 2 breakdown items: 2,000 + 20,000 = 22,000
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Site Hardware & Cement',
                'purpose' => 'Urgent procurement',
                'request_type' => 'category',
                'items' => [
                    ['category' => 'Hardware', 'description' => '', 'quantity' => 10, 'unit_cost' => 200],
                    ['category' => 'Cement', 'description' => '', 'quantity' => 1000, 'unit_cost' => 20],
                ],
            ])
            ->assertRedirect();

        $requisition = FundRequisition::query()->with('items')->latest('id')->firstOrFail();
        $hardware = $requisition->items->firstWhere('category', 'Hardware');
        $cement = $requisition->items->firstWhere('category', 'Cement');

        // Admin ticks ONLY Cement (20,000) and sends payment via Bank Transfer with details + proof screenshot
        $this->actingAs($admin)
            ->post("/requisitions/{$requisition->id}/review", [
                'decision' => 'approved',
                'allocation_mode' => 'manual',
                'item_decisions' => [
                    ['id' => $hardware->id, 'selected' => false, 'approved_amount' => 0],
                    ['id' => $cement->id, 'selected' => true, 'approved_amount' => 20000],
                ],
                'send_payment_now' => true,
                'payment_method' => PaymentMethod::BankTransfer->value,
                'reference_number' => 'TRX-BANK-7788',
                'payment_details' => [
                    'bank_name' => 'Dutch-Bangla Bank',
                    'account_number' => '101.110.223344',
                    'branch_name' => 'Motijheel',
                    'routing_number' => '090270015',
                ],
                'payment_proof' => UploadedFile::fake()->image('payment-screenshot.png'),
            ])
            ->assertRedirect();

        $requisition->refresh();
        $hardware->refresh();
        $cement->refresh();

        $this->assertSame(RequisitionStatus::Disbursed, $requisition->status);
        $this->assertSame('20000.00', (string) $requisition->approved_amount);
        $this->assertSame('pending', $hardware->item_status);
        $this->assertFalse($hardware->is_disbursed);
        $this->assertSame('approved', $cement->item_status);
        $this->assertTrue($cement->is_disbursed);

        $disbursement = FundDisbursement::query()->where('fund_requisition_id', $requisition->id)->firstOrFail();
        $this->assertSame('Dutch-Bangla Bank', $disbursement->payment_details['bank_name']);
        $this->assertNull($disbursement->received_at);

        // Accountant confirms receipt
        $this->actingAs($accountant)
            ->post("/disbursements/{$disbursement->id}/confirm-received")
            ->assertRedirect();

        $disbursement->refresh();
        $this->assertNotNull($disbursement->received_at);
        $this->assertSame($accountant->id, $disbursement->received_by);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id]);

        // Live sync endpoint returns updated counts
        $this->actingAs($admin)
            ->get('/live-sync')
            ->assertStatus(200)
            ->assertJsonStructure(['unread_count', 'latest_notification_id', 'latest_audit_id']);
    }
}
