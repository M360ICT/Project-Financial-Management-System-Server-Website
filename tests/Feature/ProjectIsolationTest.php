<?php

namespace Tests\Feature;

use App\Enums\AssignmentRole;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $accountantOne;

    private User $accountantTwo;

    private Project $project1;

    private Project $project2;

    private Project $project3;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed();

        $this->admin = User::query()->where('email', 'admin@pfms.test')->firstOrFail();
        $this->accountantOne = User::query()->where('email', 'accountant.one@pfms.test')->firstOrFail();
        $this->accountantTwo = User::query()->where('email', 'accountant.two@pfms.test')->firstOrFail();

        $this->project1 = Project::query()->where('code', 'PRJ-2026-001')->firstOrFail();
        $this->project2 = Project::query()->where('code', 'PRJ-2026-002')->firstOrFail();
        $this->project3 = Project::query()->where('code', 'PRJ-2026-003')->firstOrFail();
    }

    public function test_accountants_can_only_view_their_assigned_projects(): void
    {
        $this->actingAs($this->accountantOne);
        $this->get("/projects/{$this->project1->id}")->assertStatus(200);
        $this->get("/projects/{$this->project2->id}")->assertStatus(200);
        $this->get("/projects/{$this->project3->id}")->assertStatus(403);

        $this->actingAs($this->accountantTwo);
        $this->get("/projects/{$this->project3->id}")->assertStatus(200);
        $this->get("/projects/{$this->project1->id}")->assertStatus(403);
        $this->get("/projects/{$this->project2->id}")->assertStatus(403);
    }

    public function test_dashboard_projects_financial_overview_and_audit_logs_enforce_project_isolation(): void
    {
        // Admin sees all 3 projects everywhere
        $this->actingAs($this->admin);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('scope', 'global')
            ->where('metrics.project_count', 3)
            ->has('recentProjects', 3)
        );

        $this->get('/projects')->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Index')
            ->has('projects.data', 3)
        );

        $this->get('/financial-overview')->assertInertia(fn (Assert $page) => $page
            ->component('Financial/Overview')
            ->has('projects', 3)
            ->has('expenses', 3)
        );

        // Accountant 2 sees ONLY PRJ-2026-003
        $this->actingAs($this->accountantTwo);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('scope', 'assigned_projects')
            ->where('metrics.project_count', 1)
            ->has('recentProjects', 1)
            ->where('recentProjects.0.code', 'PRJ-2026-003')
            ->where('recentAuditLogs', function ($logs): bool {
                foreach ($logs as $log) {
                    if (($log['project']['code'] ?? null) !== 'PRJ-2026-003') {
                        return false;
                    }
                }

                return count($logs) > 0;
            })
        );

        $this->get('/projects')->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Index')
            ->has('projects.data', 1)
            ->where('projects.data.0.code', 'PRJ-2026-003')
        );

        $this->get('/financial-overview')->assertInertia(fn (Assert $page) => $page
            ->component('Financial/Overview')
            ->has('projects', 1)
            ->where('projects.0.code', 'PRJ-2026-003')
            ->where('expenses', fn ($expenses) => collect($expenses)->every(
                fn ($expense) => ($expense['project']['code'] ?? null) === 'PRJ-2026-003'
            ))
        );

        $this->get("/financial-overview?project_id={$this->project1->id}")->assertStatus(403);

        $this->get('/audit-logs')->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('projects', 1)
            ->where('projects.0.code', 'PRJ-2026-003')
            ->where('auditLogs.data', fn ($logs) => collect($logs)->every(
                fn ($log) => ($log['project']['code'] ?? null) === 'PRJ-2026-003'
            ))
        );

        $this->get("/audit-logs?project_id={$this->project1->id}")->assertStatus(403);
    }

    public function test_assigning_revoking_and_reassigning_accountant_updates_access_without_duplicate_key_error(): void
    {
        $this->actingAs($this->accountantTwo)
            ->get("/projects/{$this->project1->id}")
            ->assertStatus(403);

        // Assign Accountant 2 to PRJ-2026-001
        $this->actingAs($this->admin)
            ->post("/projects/{$this->project1->id}/assignments", [
                'user_id' => $this->accountantTwo->id,
                'assignment_role' => AssignmentRole::Accountant->value,
            ])
            ->assertRedirect("/projects/{$this->project1->id}");

        $assignment = ProjectAssignment::query()
            ->where('project_id', $this->project1->id)
            ->where('user_id', $this->accountantTwo->id)
            ->firstOrFail();

        $this->assertTrue($assignment->is_active);
        $this->assertNull($assignment->revoked_at);

        $this->actingAs($this->accountantTwo)
            ->get("/projects/{$this->project1->id}")
            ->assertStatus(200);

        // Revoke assignment -> immediately reverts access to 403
        $this->actingAs($this->admin)
            ->delete("/projects/{$this->project1->id}/assignments/{$assignment->id}")
            ->assertRedirect("/projects/{$this->project1->id}");

        $assignment->refresh();
        $this->assertFalse($assignment->is_active);
        $this->assertNotNull($assignment->revoked_at);

        $this->actingAs($this->accountantTwo)
            ->get("/projects/{$this->project1->id}")
            ->assertStatus(403);

        // Re-assign Accountant 2 -> reactivates the exact same row cleanly
        $this->actingAs($this->admin)
            ->post("/projects/{$this->project1->id}/assignments", [
                'user_id' => $this->accountantTwo->id,
                'assignment_role' => AssignmentRole::LeadAccountant->value,
            ])
            ->assertRedirect("/projects/{$this->project1->id}");

        $reactivated = ProjectAssignment::query()
            ->where('project_id', $this->project1->id)
            ->where('user_id', $this->accountantTwo->id)
            ->firstOrFail();

        $this->assertSame($assignment->id, $reactivated->id);
        $this->assertTrue($reactivated->is_active);
        $this->assertNull($reactivated->revoked_at);
        $this->assertSame(AssignmentRole::LeadAccountant, $reactivated->assignment_role);

        $this->actingAs($this->accountantTwo)
            ->get("/projects/{$this->project1->id}")
            ->assertStatus(200);
    }

    public function test_cross_project_idor_on_expense_attachment_upload_is_blocked(): void
    {
        $project3Expense = Expense::query()
            ->where('project_id', $this->project3->id)
            ->firstOrFail();

        $fakePdf = UploadedFile::fake()->createWithContent(
            'idor-receipt.pdf',
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n"
        );

        // Accountant 1 is assigned to PRJ-2026-001, NOT PRJ-2026-003 -> must fail with 403 or 404
        $accountantResponse = $this->actingAs($this->accountantOne)
            ->post("/projects/{$this->project1->id}/expenses/{$project3Expense->id}/attachments", [
                'file' => $fakePdf,
            ]);

        $this->assertContains($accountantResponse->getStatusCode(), [403, 404]);

        // Even Admin cannot attach an expense from PRJ-2026-003 under PRJ-2026-001 route (404)
        $adminResponse = $this->actingAs($this->admin)
            ->post("/projects/{$this->project1->id}/expenses/{$project3Expense->id}/attachments", [
                'file' => $fakePdf,
            ]);

        $adminResponse->assertStatus(404);
    }
}
