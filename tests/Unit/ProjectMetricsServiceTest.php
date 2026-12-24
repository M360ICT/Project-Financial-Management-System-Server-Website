<?php

namespace Tests\Unit;

use App\Enums\AssignmentRole;
use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\RequisitionStatus;
use App\Models\Expense;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundReturn;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use App\Services\ProjectMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMetricsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_for_project_computes_exact_decimal_remaining_balance_and_excludes_rejected_items(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();

        $project = Project::factory()->create([
            'allocated_budget' => '25000.75',
            'status' => ProjectStatus::Active,
            'created_by' => $admin->id,
        ]);

        FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => '12000.50',
            'status' => RequisitionStatus::Disbursed,
        ]);

        FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => '5000.00',
            'status' => RequisitionStatus::Rejected,
        ]);

        FundRequisition::factory()->create([
            'project_id' => $project->id,
            'requested_by' => $accountant->id,
            'requested_amount' => '3000.00',
            'status' => RequisitionStatus::Cancelled,
        ]);

        FundDisbursement::factory()->create([
            'project_id' => $project->id,
            'disbursed_by' => $admin->id,
            'recipient_user_id' => $accountant->id,
            'amount' => '10000.55',
        ]);

        Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $accountant->id,
            'amount' => '4321.17',
        ]);

        Expense::factory()->create([
            'project_id' => $project->id,
            'recorded_by' => $accountant->id,
            'amount' => '1000.05',
        ]);

        FundReturn::query()->create([
            'return_number' => 'RET-UNIT-001',
            'project_id' => $project->id,
            'returned_by' => $accountant->id,
            'received_by' => $admin->id,
            'amount' => '500.11',
            'return_method' => PaymentMethod::BankTransfer,
            'reason' => 'Unused funds',
            'status' => FundReturnStatus::Acknowledged,
            'returned_at' => now(),
        ]);

        FundReturn::query()->create([
            'return_number' => 'RET-UNIT-002',
            'project_id' => $project->id,
            'returned_by' => $accountant->id,
            'received_by' => $admin->id,
            'amount' => '999.99',
            'return_method' => PaymentMethod::Cash,
            'reason' => 'Rejected return must not reduce remaining balance',
            'status' => FundReturnStatus::Rejected,
            'returned_at' => now(),
        ]);

        $metrics = app(ProjectMetricsService::class)->forProject($project);

        $this->assertSame('25000.75', $metrics['total_budget']);
        $this->assertSame('12000.50', $metrics['total_requisitioned']);
        $this->assertSame('10000.55', $metrics['total_disbursed']);
        $this->assertSame('5321.22', $metrics['total_expensed']);
        $this->assertSame('500.11', $metrics['total_returned']);
        // 10000.55 - 5321.22 - 500.11 = 4179.22
        $this->assertSame('4179.22', $metrics['remaining_balance']);
    }

    public function test_for_user_isolates_metrics_to_assigned_active_projects_for_accountant(): void
    {
        $admin = User::factory()->admin()->create();
        $assignedAccountant = User::factory()->accountant()->create();
        $unassignedAccountant = User::factory()->accountant()->create();

        $projectA = Project::factory()->create([
            'allocated_budget' => '10000.00',
            'status' => ProjectStatus::Active,
            'created_by' => $admin->id,
        ]);

        $projectB = Project::factory()->create([
            'allocated_budget' => '50000.00',
            'status' => ProjectStatus::OnHold,
            'created_by' => $admin->id,
        ]);

        ProjectAssignment::query()->create([
            'project_id' => $projectA->id,
            'user_id' => $assignedAccountant->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::LeadAccountant,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        // Inactive assignment on Project B must NOT be included for accountant
        ProjectAssignment::query()->create([
            'project_id' => $projectB->id,
            'user_id' => $assignedAccountant->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::Accountant,
            'is_active' => false,
            'assigned_at' => now()->subDays(5),
            'revoked_at' => now()->subDay(),
        ]);

        FundDisbursement::factory()->create([
            'project_id' => $projectA->id,
            'disbursed_by' => $admin->id,
            'recipient_user_id' => $assignedAccountant->id,
            'amount' => '4000.00',
        ]);
        Expense::factory()->create([
            'project_id' => $projectA->id,
            'recorded_by' => $assignedAccountant->id,
            'amount' => '1250.25',
        ]);

        FundDisbursement::factory()->create([
            'project_id' => $projectB->id,
            'disbursed_by' => $admin->id,
            'recipient_user_id' => $assignedAccountant->id,
            'amount' => '20000.00',
        ]);
        Expense::factory()->create([
            'project_id' => $projectB->id,
            'recorded_by' => $assignedAccountant->id,
            'amount' => '8000.00',
        ]);

        $service = app(ProjectMetricsService::class);

        $accountantMetrics = $service->forUser($assignedAccountant);
        $this->assertSame('10000.00', $accountantMetrics['total_budget']);
        $this->assertSame('4000.00', $accountantMetrics['total_disbursed']);
        $this->assertSame('1250.25', $accountantMetrics['total_expensed']);
        $this->assertSame('2749.75', $accountantMetrics['remaining_balance']);
        $this->assertSame(1, $accountantMetrics['project_count']);
        $this->assertSame(1, $accountantMetrics['active_project_count']);
        $this->assertSame(1, $accountantMetrics['expense_count']);

        $adminMetrics = $service->forUser($admin);
        $this->assertSame('60000.00', $adminMetrics['total_budget']);
        $this->assertSame('24000.00', $adminMetrics['total_disbursed']);
        $this->assertSame('9250.25', $adminMetrics['total_expensed']);
        $this->assertSame('14749.75', $adminMetrics['remaining_balance']);
        $this->assertSame(2, $adminMetrics['project_count']);
        $this->assertSame(1, $adminMetrics['active_project_count']);
        $this->assertSame(2, $adminMetrics['expense_count']);

        $emptyMetrics = $service->forUser($unassignedAccountant);
        $this->assertSame('0.00', $emptyMetrics['total_budget']);
        $this->assertSame('0.00', $emptyMetrics['remaining_balance']);
        $this->assertSame(0, $emptyMetrics['project_count']);
    }
}
