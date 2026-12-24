<?php

namespace Tests\Feature;

use App\Enums\AssignmentRole;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigning_accountant_creates_database_notification_and_recipient_can_mark_read(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $otherUser = User::factory()->accountant()->create();

        $project1 = Project::factory()->create(['created_by' => $admin->id]);
        $project2 = Project::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/projects/{$project1->id}/assignments", [
                'user_id' => $accountant->id,
                'assignment_role' => AssignmentRole::LeadAccountant->value,
            ])
            ->assertRedirect("/projects/{$project1->id}");

        $this->actingAs($admin)
            ->post("/projects/{$project2->id}/assignments", [
                'user_id' => $accountant->id,
                'assignment_role' => AssignmentRole::Accountant->value,
            ])
            ->assertRedirect("/projects/{$project2->id}");

        $notifications = $accountant->fresh()->notifications()->get();
        $this->assertCount(2, $notifications);
        $this->assertSame(ProjectAssignedNotification::class, $notifications->first()->type);
        $this->assertSame(2, $accountant->fresh()->unreadNotifications()->count());

        $firstNotification = $notifications->first();

        // Another user cannot mark someone else's notification as read
        $this->actingAs($otherUser)
            ->post("/notifications/{$firstNotification->id}/read")
            ->assertStatus(403);

        $this->assertNull($firstNotification->fresh()->read_at);

        // Recipient marks single notification as read
        $this->actingAs($accountant)
            ->from('/dashboard')
            ->post("/notifications/{$firstNotification->id}/read")
            ->assertRedirect('/dashboard');

        $this->assertNotNull($firstNotification->fresh()->read_at);
        $this->assertSame(1, $accountant->fresh()->unreadNotifications()->count());

        // Recipient marks all remaining notifications as read
        $this->actingAs($accountant)
            ->from('/dashboard')
            ->post('/notifications/read-all')
            ->assertRedirect('/dashboard');

        $this->assertSame(0, $accountant->fresh()->unreadNotifications()->count());
    }

    public function test_user_can_update_profile_and_password_with_current_password_validation(): void
    {
        $user = User::factory()->accountant()->create([
            'name' => 'Original Accountant',
            'password' => Hash::make('CurrentPass@123'),
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertStatus(200);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Updated Accountant',
                'phone' => '+1-555-999-8888',
                'designation' => 'Lead Financial Officer',
            ])
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Updated Accountant', $user->name);
        $this->assertSame('+1-555-999-8888', $user->phone);
        $this->assertSame('Lead Financial Officer', $user->designation);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'profile.updated',
        ]);

        // Wrong current password must fail validation
        $this->actingAs($user)
            ->from('/profile')
            ->put('/profile/password', [
                'current_password' => 'WrongPassword@999',
                'password' => 'NewPassword@456',
                'password_confirmation' => 'NewPassword@456',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('CurrentPass@123', $user->fresh()->password));

        // Valid current password updates password cleanly
        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'CurrentPass@123',
                'password' => 'NewPassword@456',
                'password_confirmation' => 'NewPassword@456',
            ])
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('NewPassword@456', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'profile.password_updated',
        ]);
    }
}
