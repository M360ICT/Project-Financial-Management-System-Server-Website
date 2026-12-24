<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchemaIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_14_core_tables_and_key_columns_exist(): void
    {
        $expectedSchema = [
            'users' => ['id', 'name', 'email', 'password', 'role', 'is_active', 'phone', 'designation'],
            'projects' => ['id', 'code', 'name', 'allocated_budget', 'currency', 'status', 'created_by', 'closed_at'],
            'project_assignments' => ['id', 'project_id', 'user_id', 'assigned_by', 'assignment_role', 'is_active', 'assigned_at', 'revoked_at'],
            'fund_requisitions' => ['id', 'requisition_number', 'project_id', 'requested_by', 'requested_amount', 'approved_amount', 'status'],
            'fund_requisition_items' => ['id', 'fund_requisition_id', 'category', 'description', 'quantity', 'unit_cost', 'total_amount'],
            'requisition_reviews' => ['id', 'fund_requisition_id', 'reviewer_id', 'decision', 'approved_amount', 'reviewed_at'],
            'fund_disbursements' => ['id', 'disbursement_number', 'project_id', 'fund_requisition_id', 'disbursed_by', 'recipient_user_id', 'amount', 'payment_method', 'disbursed_at'],
            'expenses' => ['id', 'expense_number', 'project_id', 'fund_disbursement_id', 'recorded_by', 'category', 'amount', 'expense_date', 'status'],
            'expense_attachments' => ['id', 'project_id', 'expense_id', 'uploaded_by', 'disk', 'storage_path', 'original_name', 'mime_type', 'file_size', 'checksum_sha256'],
            'additional_fund_requests' => ['id', 'request_number', 'project_id', 'requested_by', 'requested_amount', 'approved_amount', 'justification', 'status'],
            'fund_returns' => ['id', 'return_number', 'project_id', 'returned_by', 'received_by', 'amount', 'return_method', 'status', 'returned_at'],
            'project_settlements' => ['id', 'settlement_number', 'project_id', 'prepared_by', 'approved_by', 'total_disbursed', 'total_spent', 'total_returned', 'variance_amount', 'status'],
            'notifications' => ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at'],
            'audit_logs' => ['id', 'actor_id', 'actor_role', 'project_id', 'action', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent', 'created_at'],
        ];

        $this->assertCount(14, $expectedSchema);

        foreach ($expectedSchema as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] does not exist.");
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                "Table [{$table}] is missing one or more expected columns: ".implode(', ', $columns)
            );
        }
    }

    public function test_database_seeder_populates_expected_counts_and_preserves_decimal_precision(): void
    {
        Storage::fake('private');
        $this->seed();

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('projects', 3);
        $this->assertDatabaseCount('project_assignments', 3);
        $this->assertDatabaseCount('fund_requisitions', 3);
        $this->assertDatabaseCount('fund_requisition_items', 4);
        $this->assertDatabaseCount('requisition_reviews', 2);
        $this->assertDatabaseCount('fund_disbursements', 2);
        $this->assertDatabaseCount('expenses', 3);
        $this->assertDatabaseCount('expense_attachments', 2);
        $this->assertDatabaseCount('additional_fund_requests', 1);
        $this->assertDatabaseCount('fund_returns', 1);
        $this->assertDatabaseCount('project_settlements', 1);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('audit_logs', 8);

        // Verify DECIMAL(15,2) precision without floating-point drift
        $project = Project::query()->where('code', 'PRJ-2026-001')->firstOrFail();
        $project->update(['allocated_budget' => '987654321.45']);
        $project->refresh();

        $this->assertSame('987654321.45', (string) $project->allocated_budget);
    }

    public function test_foreign_key_delete_restrictions_prevent_deleting_project_with_financial_records(): void
    {
        Storage::fake('private');
        $this->seed();

        $project = Project::query()->where('code', 'PRJ-2026-001')->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('projects')->where('id', $project->id)->delete();
    }
}
