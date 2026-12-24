<?php

namespace Database\Seeders;

use App\Enums\AdditionalFundStatus;
use App\Enums\AssignmentRole;
use App\Enums\ExpenseStatus;
use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\RequisitionStatus;
use App\Enums\ReviewDecision;
use App\Enums\SettlementStatus;
use App\Enums\UserRole;
use App\Models\AdditionalFundRequest;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\FundDisbursement;
use App\Models\FundRequisition;
use App\Models\FundRequisitionItem;
use App\Models\FundReturn;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectSettlement;
use App\Models\RequisitionReview;
use App\Models\User;
use App\Notifications\ProjectAssignedNotification;
use App\Services\AuditTrailService;
use App\Services\PrivateStorageService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $privateStorage = app(PrivateStorageService::class);
        $auditTrail = app(AuditTrailService::class);
        $password = Hash::make('Password@123');

        // 1. Seed Users
        $admin = User::query()->create([
            'name' => 'System Administrator',
            'email' => 'admin@pfms.test',
            'email_verified_at' => now(),
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
            'phone' => '+1-555-010-0001',
            'designation' => 'Chief Financial Administrator',
        ]);

        $accountantOne = User::query()->create([
            'name' => 'Sarah Jenkins',
            'email' => 'accountant.one@pfms.test',
            'email_verified_at' => now(),
            'password' => $password,
            'role' => UserRole::Accountant,
            'is_active' => true,
            'phone' => '+1-555-010-0002',
            'designation' => 'Senior Project Accountant',
        ]);

        $accountantTwo = User::query()->create([
            'name' => 'David Chen',
            'email' => 'accountant.two@pfms.test',
            'email_verified_at' => now(),
            'password' => $password,
            'role' => UserRole::Accountant,
            'is_active' => true,
            'phone' => '+1-555-010-0003',
            'designation' => 'Project Accountant',
        ]);

        $inactiveAccountant = User::query()->create([
            'name' => 'Inactive Accountant',
            'email' => 'inactive@pfms.test',
            'email_verified_at' => now(),
            'password' => $password,
            'role' => UserRole::Accountant,
            'is_active' => false,
            'phone' => '+1-555-010-0004',
            'designation' => 'Suspended Accountant',
        ]);

        // 2. Seed Projects
        $project1 = Project::query()->create([
            'code' => 'PRJ-2026-001',
            'name' => 'Municipal Water Infrastructure Phase I',
            'client_name' => 'Metro Water Authority',
            'description' => 'Civil works, pump station upgrades, and distribution pipeline rehabilitation across Zone A.',
            'allocated_budget' => '250000.00',
            'currency' => 'BDT',
            'status' => ProjectStatus::Active,
            'start_date' => '2026-01-15',
            'end_date' => '2026-12-31',
            'created_by' => $admin->id,
        ]);

        $project2 = Project::query()->create([
            'code' => 'PRJ-2026-002',
            'name' => 'Solar Microgrid Deployment',
            'client_name' => 'Regional Energy Cooperative',
            'description' => 'Photovoltaic array installation, battery storage commissioning, and smart meter rollout.',
            'allocated_budget' => '180000.00',
            'currency' => 'BDT',
            'status' => ProjectStatus::Active,
            'start_date' => '2026-02-01',
            'end_date' => '2026-11-30',
            'created_by' => $admin->id,
        ]);

        $project3 = Project::query()->create([
            'code' => 'PRJ-2026-003',
            'name' => 'Community Health Clinic Expansion',
            'client_name' => 'County Public Health Trust',
            'description' => 'Construction of outpatient wing, diagnostic lab equipping, and medical supply mobilization.',
            'allocated_budget' => '120000.00',
            'currency' => 'BDT',
            'status' => ProjectStatus::Active,
            'start_date' => '2026-03-01',
            'end_date' => '2026-10-31',
            'created_by' => $admin->id,
        ]);

        // 3. Project Assignments (Accountant 1 -> P1 & P2; Accountant 2 -> P3 ONLY)
        $assignment1 = ProjectAssignment::query()->create([
            'project_id' => $project1->id,
            'user_id' => $accountantOne->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::LeadAccountant,
            'is_active' => true,
            'assigned_at' => now()->subDays(20),
        ]);

        $assignment2 = ProjectAssignment::query()->create([
            'project_id' => $project2->id,
            'user_id' => $accountantOne->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::Accountant,
            'is_active' => true,
            'assigned_at' => now()->subDays(18),
        ]);

        $assignment3 = ProjectAssignment::query()->create([
            'project_id' => $project3->id,
            'user_id' => $accountantTwo->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::LeadAccountant,
            'is_active' => true,
            'assigned_at' => now()->subDays(15),
        ]);

        // 4. Fund Requisitions, Line Items & Reviews
        $req1 = FundRequisition::query()->create([
            'requisition_number' => 'REQ-2026-0001',
            'project_id' => $project1->id,
            'requested_by' => $accountantOne->id,
            'title' => 'Pump Station & Piping Mobilization',
            'purpose' => 'Procurement of ductile iron pipes, valves, and excavation equipment rental for Zone A.',
            'requested_amount' => '65000.00',
            'approved_amount' => '65000.00',
            'needed_by_date' => '2026-02-10',
            'status' => RequisitionStatus::Disbursed,
            'submitted_at' => now()->subDays(16),
        ]);

        FundRequisitionItem::query()->create([
            'fund_requisition_id' => $req1->id,
            'category' => 'Materials',
            'description' => 'Ductile iron pipeline segments (300mm)',
            'quantity' => '50.00',
            'unit_cost' => '900.00',
            'total_amount' => '45000.00',
        ]);

        FundRequisitionItem::query()->create([
            'fund_requisition_id' => $req1->id,
            'category' => 'Equipment Rental',
            'description' => 'Trenching & excavation machinery (20 days)',
            'quantity' => '20.00',
            'unit_cost' => '1000.00',
            'total_amount' => '20000.00',
        ]);

        RequisitionReview::query()->create([
            'fund_requisition_id' => $req1->id,
            'reviewer_id' => $admin->id,
            'decision' => ReviewDecision::Approved,
            'approved_amount' => '65000.00',
            'remarks' => 'Aligned with Phase I civil engineering schedule. Approved in full.',
            'reviewed_at' => now()->subDays(15),
        ]);

        $req2 = FundRequisition::query()->create([
            'requisition_number' => 'REQ-2026-0002',
            'project_id' => $project2->id,
            'requested_by' => $accountantOne->id,
            'title' => 'Solar Inverter & Mounting Hardware',
            'purpose' => 'Initial batch of hybrid inverters and roof-mount aluminum rails.',
            'requested_amount' => '40000.00',
            'approved_amount' => null,
            'needed_by_date' => '2026-03-15',
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subDays(5),
        ]);

        FundRequisitionItem::query()->create([
            'fund_requisition_id' => $req2->id,
            'category' => 'Hardware',
            'description' => 'Hybrid 15kW solar inverters',
            'quantity' => '8.00',
            'unit_cost' => '5000.00',
            'total_amount' => '40000.00',
        ]);

        $req3 = FundRequisition::query()->create([
            'requisition_number' => 'REQ-2026-0003',
            'project_id' => $project3->id,
            'requested_by' => $accountantTwo->id,
            'title' => 'Outpatient Wing Diagnostic Setup',
            'purpose' => 'Laboratory workbenches, biosafety cabinets, and medical refrigeration units.',
            'requested_amount' => '30000.00',
            'approved_amount' => '30000.00',
            'needed_by_date' => '2026-03-25',
            'status' => RequisitionStatus::Disbursed,
            'submitted_at' => now()->subDays(12),
        ]);

        FundRequisitionItem::query()->create([
            'fund_requisition_id' => $req3->id,
            'category' => 'Medical Equipment',
            'description' => 'Diagnostic lab workstations & cold storage',
            'quantity' => '6.00',
            'unit_cost' => '5000.00',
            'total_amount' => '30000.00',
        ]);

        RequisitionReview::query()->create([
            'fund_requisition_id' => $req3->id,
            'reviewer_id' => $admin->id,
            'decision' => ReviewDecision::Approved,
            'approved_amount' => '30000.00',
            'remarks' => 'Approved for clinic wing mobilization.',
            'reviewed_at' => now()->subDays(11),
        ]);

        // 5. Fund Disbursements
        $disbursement1 = FundDisbursement::query()->create([
            'disbursement_number' => 'DIS-2026-0001',
            'project_id' => $project1->id,
            'fund_requisition_id' => $req1->id,
            'disbursed_by' => $admin->id,
            'recipient_user_id' => $accountantOne->id,
            'amount' => '65000.00',
            'payment_method' => PaymentMethod::BankTransfer,
            'reference_number' => 'ACH-2026-88412',
            'disbursed_at' => now()->subDays(14),
            'notes' => 'Tranche 1 wire transfer for Municipal Water Infrastructure Phase I.',
        ]);

        $disbursement3 = FundDisbursement::query()->create([
            'disbursement_number' => 'DIS-2026-0002',
            'project_id' => $project3->id,
            'fund_requisition_id' => $req3->id,
            'disbursed_by' => $admin->id,
            'recipient_user_id' => $accountantTwo->id,
            'amount' => '30000.00',
            'payment_method' => PaymentMethod::Cheque,
            'reference_number' => 'CHQ-009412',
            'disbursed_at' => now()->subDays(10),
            'notes' => 'Initial clinic expansion disbursement.',
        ]);

        // 6. Expenses & Private Attachments (1 for PRJ-2026-001, 1 for PRJ-2026-003)
        $expense1 = Expense::query()->create([
            'expense_number' => 'EXP-2026-0001',
            'project_id' => $project1->id,
            'fund_disbursement_id' => $disbursement1->id,
            'recorded_by' => $accountantOne->id,
            'category' => 'Materials',
            'vendor_name' => 'Apex Ductile Foundry Ltd.',
            'description' => 'Invoice #ADF-4410 for 50 ductile iron pipeline segments.',
            'amount' => '44500.00',
            'expense_date' => now()->subDays(9)->toDateString(),
            'status' => ExpenseStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => now()->subDays(7),
        ]);

        $expense2 = Expense::query()->create([
            'expense_number' => 'EXP-2026-0002',
            'project_id' => $project1->id,
            'fund_disbursement_id' => $disbursement1->id,
            'recorded_by' => $accountantOne->id,
            'category' => 'Equipment Rental',
            'vendor_name' => 'HeavyLift Civil Rentals',
            'description' => 'Excavator & trenching rig lease settlement.',
            'amount' => '15500.00',
            'expense_date' => now()->subDays(6)->toDateString(),
            'status' => ExpenseStatus::Recorded,
        ]);

        $expense3 = Expense::query()->create([
            'expense_number' => 'EXP-2026-0003',
            'project_id' => $project3->id,
            'fund_disbursement_id' => $disbursement3->id,
            'recorded_by' => $accountantTwo->id,
            'category' => 'Medical Equipment',
            'vendor_name' => 'MedTech Diagnostics Corp.',
            'description' => 'Lab cold-chain storage and workstation delivery invoice.',
            'amount' => '24000.00',
            'expense_date' => now()->subDays(5)->toDateString(),
            'status' => ExpenseStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => now()->subDays(3),
        ]);

        $samplePdfOne = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n%%EOF\n";
        $storedFileOne = $privateStorage->storeContent(
            projectId: $project1->id,
            content: $samplePdfOne,
            originalName: 'invoice-adf-4410-water-pipes.pdf',
            mimeType: 'application/pdf',
        );

        $attachment1 = ExpenseAttachment::query()->create([
            'project_id' => $project1->id,
            'expense_id' => $expense1->id,
            'uploaded_by' => $accountantOne->id,
            'disk' => $storedFileOne['disk'],
            'storage_path' => $storedFileOne['storage_path'],
            'original_name' => $storedFileOne['original_name'],
            'mime_type' => $storedFileOne['mime_type'],
            'file_size' => $storedFileOne['file_size'],
            'checksum_sha256' => $storedFileOne['checksum_sha256'],
        ]);

        $samplePdfThree = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n%%EOF\n";
        $storedFileThree = $privateStorage->storeContent(
            projectId: $project3->id,
            content: $samplePdfThree,
            originalName: 'receipt-medtech-clinic-wing.pdf',
            mimeType: 'application/pdf',
        );

        $attachment3 = ExpenseAttachment::query()->create([
            'project_id' => $project3->id,
            'expense_id' => $expense3->id,
            'uploaded_by' => $accountantTwo->id,
            'disk' => $storedFileThree['disk'],
            'storage_path' => $storedFileThree['storage_path'],
            'original_name' => $storedFileThree['original_name'],
            'mime_type' => $storedFileThree['mime_type'],
            'file_size' => $storedFileThree['file_size'],
            'checksum_sha256' => $storedFileThree['checksum_sha256'],
        ]);

        // 7. Additional Fund Request, Fund Return, and Project Settlement Draft
        AdditionalFundRequest::query()->create([
            'request_number' => 'AFR-2026-0001',
            'project_id' => $project1->id,
            'fund_requisition_id' => $req1->id,
            'requested_by' => $accountantOne->id,
            'requested_amount' => '8500.00',
            'approved_amount' => null,
            'justification' => 'Subsurface rock excavation required additional hydraulic breaker attachments.',
            'status' => AdditionalFundStatus::Submitted,
        ]);

        FundReturn::query()->create([
            'return_number' => 'RET-2026-0001',
            'project_id' => $project1->id,
            'returned_by' => $accountantOne->id,
            'received_by' => $admin->id,
            'amount' => '2500.00',
            'return_method' => PaymentMethod::BankTransfer,
            'reference_number' => 'RTN-ACH-1102',
            'reason' => 'Unutilized contingency from equipment rental discount.',
            'status' => FundReturnStatus::Acknowledged,
            'returned_at' => now()->subDays(4),
            'acknowledged_at' => now()->subDays(3),
        ]);

        ProjectSettlement::query()->create([
            'settlement_number' => 'SET-2026-0001',
            'project_id' => $project1->id,
            'prepared_by' => $accountantOne->id,
            'approved_by' => null,
            'total_disbursed' => '65000.00',
            'total_spent' => '60000.00',
            'total_returned' => '2500.00',
            'variance_amount' => '2500.00',
            'status' => SettlementStatus::Draft,
            'closing_notes' => 'Draft reconciliation pending final subcontractor sign-off.',
        ]);

        // 8. Notifications
        $accountantOne->notify(new ProjectAssignedNotification($project1, AssignmentRole::LeadAccountant->value, $admin));
        $accountantOne->notify(new ProjectAssignedNotification($project2, AssignmentRole::Accountant->value, $admin));
        $accountantTwo->notify(new ProjectAssignedNotification($project3, AssignmentRole::LeadAccountant->value, $admin));

        // 9. Immutable Audit Log Entries
        $auditTrail->record($admin, 'project.created', $project1, $project1->id, null, ['code' => $project1->code, 'name' => $project1->name]);
        $auditTrail->record($admin, 'project.accountant_assigned', $assignment1, $project1->id, null, ['user_id' => $accountantOne->id, 'assignment_role' => AssignmentRole::LeadAccountant->value]);
        $auditTrail->record($admin, 'project.created', $project2, $project2->id, null, ['code' => $project2->code, 'name' => $project2->name]);
        $auditTrail->record($admin, 'project.accountant_assigned', $assignment2, $project2->id, null, ['user_id' => $accountantOne->id, 'assignment_role' => AssignmentRole::Accountant->value]);
        $auditTrail->record($admin, 'project.created', $project3, $project3->id, null, ['code' => $project3->code, 'name' => $project3->name]);
        $auditTrail->record($admin, 'project.accountant_assigned', $assignment3, $project3->id, null, ['user_id' => $accountantTwo->id, 'assignment_role' => AssignmentRole::LeadAccountant->value]);
        $auditTrail->record($accountantOne, 'expense.attachment.uploaded', $attachment1, $project1->id, null, ['original_name' => $attachment1->original_name]);
        $auditTrail->record($accountantTwo, 'expense.attachment.uploaded', $attachment3, $project3->id, null, ['original_name' => $attachment3->original_name]);
    }
}
