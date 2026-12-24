<?php

namespace Tests\Feature;

use App\Enums\AssignmentRole;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_json_requests_return_401(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        $this->getJson('/dashboard')->assertStatus(401);
        $this->getJson('/projects')->assertStatus(401);
        $this->postJson('/projects', ['code' => 'PRJ-X', 'name' => 'X', 'allocated_budget' => 100])->assertStatus(401);
        $this->getJson('/projects/'.$project->id)->assertStatus(401);
        $this->getJson('/financial-overview')->assertStatus(401);
        $this->getJson('/audit-logs')->assertStatus(401);
        $this->getJson('/documentation')->assertStatus(401);
        $this->getJson('/changelog')->assertStatus(401);
        $this->getJson('/profile')->assertStatus(401);
    }

    public function test_unauthenticated_browser_requests_redirect_to_login(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/projects')->assertRedirect('/login');
        $this->get('/projects/'.$project->id)->assertRedirect('/login');
        $this->get('/financial-overview')->assertRedirect('/login');
        $this->get('/audit-logs')->assertRedirect('/login');
        $this->get('/documentation')->assertRedirect('/login');
        $this->get('/changelog')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_passwords_are_hashed_with_bcrypt_and_never_stored_in_plaintext(): void
    {
        $plaintext = 'SuperSecret@2026';

        $user = User::factory()->create([
            'password' => $plaintext,
        ]);

        $rawPassword = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertNotSame($plaintext, $rawPassword);
        $this->assertStringStartsWith('$2y$', (string) $rawPassword);
        $this->assertTrue(Hash::check($plaintext, (string) $rawPassword));
    }

    public function test_accountant_receives_403_on_all_admin_only_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $otherAccountant = User::factory()->accountant()->create();

        $project = Project::factory()->create(['created_by' => $admin->id]);
        $assignment = ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'assignment_role' => AssignmentRole::Accountant,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $this->actingAs($accountant);

        $this->post('/projects', [
            'code' => 'PRJ-FORBIDDEN-01',
            'name' => 'Unauthorized Project',
            'allocated_budget' => '10000.00',
        ])->assertStatus(403);

        $this->patch("/projects/{$project->id}", [
            'code' => $project->code,
            'name' => 'Tampered Name',
            'allocated_budget' => '99999.00',
        ])->assertStatus(403);

        $this->post("/projects/{$project->id}/assignments", [
            'user_id' => $otherAccountant->id,
            'assignment_role' => AssignmentRole::Accountant->value,
        ])->assertStatus(403);

        $this->delete("/projects/{$project->id}/assignments/{$assignment->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('project_assignments', [
            'id' => $assignment->id,
            'is_active' => true,
        ]);
    }
}
