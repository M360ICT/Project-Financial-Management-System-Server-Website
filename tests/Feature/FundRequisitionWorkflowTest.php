<?php

namespace Tests\Feature;

use App\Enums\RequisitionStatus;
use App\Enums\ReviewDecision;
use App\Models\AuditLog;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FundRequisitionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_accountant_can_submit_total_and_category_requisitions(): void
    {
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

        // 1. Total amount requisition
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Site Mobilization Advance',
                'purpose' => 'Initial mobilization funds for site setup.',
                'request_type' => 'total',
                'requested_amount' => 25000,
                'save_as_draft' => false,
            ])
            ->assertRedirect();

        $totalReq = FundRequisition::query()->where('title', 'Site Mobilization Advance')->firstOrFail();
        $this->assertSame(RequisitionStatus::Submitted, $totalReq->status);
        $this->assertSame('25000.00', (string) $totalReq->requested_amount);
        $this->assertCount(0, $totalReq->items);

        // 2. Category-wise breakdown requisition (server computes total)
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Materials & Transport',
                'purpose' => 'Cement and delivery truck rental.',
                'request_type' => 'category',
                'items' => [
                    ['category' => 'Materials', 'description' => 'Cement bags', 'quantity' => 10, 'unit_cost' => 550],
                    ['category' => 'Transport', 'description' => 'Truck hire', 'quantity' => 2, 'unit_cost' => 2500],
                ],
                'save_as_draft' => false,
            ])
            ->assertRedirect();

        $catReq = FundRequisition::query()->where('title', 'Materials & Transport')->firstOrFail();
        $this->assertSame(RequisitionStatus::Submitted, $catReq->status);
        $this->assertSame('10500.00', (string) $catReq->requested_amount);
        $this->assertCount(2, $catReq->items);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id]);
    }

    public function test_unassigned_accountant_cannot_create_or_view_project_requisitions(): void
    {
        $admin = User::factory()->admin()->create();
        $assignedAccountant = User::factory()->accountant()->create();
        $otherAccountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $assignedAccountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $this->actingAs($otherAccountant)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Unauthorized Request',
                'purpose' => 'Should be blocked.',
                'request_type' => 'total',
                'requested_amount' => 1000,
            ])
            ->assertStatus(403);

        // Admin also cannot create requisitions (Accountant-only)
        $this->actingAs($admin)
            ->post("/projects/{$project->id}/requisitions", [
                'title' => 'Admin Request',
                'purpose' => 'Admins approve, Accountants request.',
                'request_type' => 'total',
                'requested_amount' => 1000,
            ])
            ->assertStatus(403);

        $requisition = FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $assignedAccountant->id,
            'status' => RequisitionStatus::Submitted,
        ]);

        $this->actingAs($otherAccountant)
            ->get('/requisitions')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requisitions/Index')
                ->has('requisitions.data', 0)
            );

        $this->actingAs($otherAccountant)
            ->post("/requisitions/{$requisition->id}/review", [
                'decision' => ReviewDecision::Approved->value,
            ])
            ->assertStatus(403);
    }

    public function test_admin_can_full_approve_partial_approve_return_and_reject_requisitions(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        // Accountant cannot review their own requisition
        $req1 = FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => 20000,
            'status' => RequisitionStatus::Submitted,
        ]);

        $this->actingAs($accountant)
            ->post("/requisitions/{$req1->id}/review", [
                'decision' => ReviewDecision::Approved->value,
            ])
            ->assertStatus(403);

        // Admin partial approval
        $this->actingAs($admin)
            ->post("/requisitions/{$req1->id}/review", [
                'decision' => ReviewDecision::Approved->value,
                'approved_amount' => 15000,
                'remarks' => 'Approved 15k for first phase.',
            ])
            ->assertRedirect();

        $req1->refresh();
        $this->assertSame(RequisitionStatus::Approved, $req1->status);
        $this->assertSame('15000.00', (string) $req1->approved_amount);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_id' => $req1->id,
            'action' => 'requisition.partially_approved',
        ]);

        // Admin cannot approve more than requested
        $req2 = FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => 5000,
            'status' => RequisitionStatus::Submitted,
        ]);

        $this->actingAs($admin)
            ->post("/requisitions/{$req2->id}/review", [
                'decision' => ReviewDecision::Approved->value,
                'approved_amount' => 6000,
            ])
            ->assertSessionHasErrors('approved_amount');

        // Admin return for revision -> moves back to Draft so Accountant can edit & resubmit
        $this->actingAs($admin)
            ->post("/requisitions/{$req2->id}/review", [
                'decision' => ReviewDecision::ReturnedForRevision->value,
                'remarks' => 'Please attach breakdown.',
            ])
            ->assertRedirect();

        $req2->refresh();
        $this->assertSame(RequisitionStatus::Draft, $req2->status);

        // Accountant edits and resubmits
        $this->actingAs($accountant)
            ->patch("/requisitions/{$req2->id}", [
                'title' => 'Updated Breakdown',
                'purpose' => 'Updated with exact breakdown.',
                'request_type' => 'total',
                'requested_amount' => 4500,
                'submit_now' => true,
            ])
            ->assertRedirect();

        $req2->refresh();
        $this->assertSame(RequisitionStatus::Submitted, $req2->status);
        $this->assertSame('4500.00', (string) $req2->requested_amount);

        // Admin rejects
        $this->actingAs($admin)
            ->post("/requisitions/{$req2->id}/review", [
                'decision' => ReviewDecision::Rejected->value,
                'remarks' => 'Duplicate request.',
            ])
            ->assertRedirect();

        $req2->refresh();
        $this->assertSame(RequisitionStatus::Rejected, $req2->status);
        $this->assertNull($req2->approved_amount);
        $this->assertTrue(AuditLog::query()->where('action', 'requisition.rejected')->exists());
    }
}
