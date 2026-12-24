<?php

namespace Tests\Feature;

use App\Enums\AdditionalFundStatus;
use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\SettlementStatus;
use App\Models\AdditionalFundRequest;
use App\Models\FundReturn;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectSettlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LifecycleAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_additional_fund_return_settlement_closing_and_reports_work_end_to_end(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();
        $project = Project::factory()->create(['created_by' => $admin->id]);

        $this->assertSame('BDT', $project->currency);

        ProjectAssignment::query()->create([
            'project_id' => $project->id,
            'user_id' => $accountant->id,
            'assigned_by' => $admin->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        // Additional fund request & approval
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/additional-funds", [
                'requested_amount' => 5000,
                'justification' => 'Extra transport cost.',
            ])
            ->assertRedirect();

        $afr = AdditionalFundRequest::query()->firstOrFail();
        $this->assertSame(AdditionalFundStatus::Submitted, $afr->status);

        $this->actingAs($admin)
            ->post("/additional-funds/{$afr->id}/review", [
                'decision' => AdditionalFundStatus::Approved->value,
                'approved_amount' => 4500,
            ])
            ->assertRedirect();

        $afr->refresh();
        $this->assertSame(AdditionalFundStatus::Approved, $afr->status);
        $this->assertSame('4500.00', (string) $afr->approved_amount);

        // Fund return & confirmation
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/returns", [
                'amount' => 2000,
                'return_method' => PaymentMethod::Cash->value,
                'reason' => 'Unused petty cash.',
                'attachment' => UploadedFile::fake()->create('return-slip.pdf', 80, 'application/pdf'),
            ])
            ->assertRedirect();

        $ret = FundReturn::query()->firstOrFail();
        $this->assertSame(FundReturnStatus::Initiated, $ret->status);

        $this->actingAs($admin)
            ->post("/returns/{$ret->id}/review", [
                'status' => FundReturnStatus::Acknowledged->value,
            ])
            ->assertRedirect();

        $ret->refresh();
        $this->assertSame(FundReturnStatus::Acknowledged, $ret->status);

        // Settlement & project closing (Admin only)
        $this->actingAs($accountant)
            ->post("/projects/{$project->id}/settlement", ['close_project' => true])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->post("/projects/{$project->id}/settlement", [
                'closing_notes' => 'All balances reconciled.',
                'close_project' => true,
            ])
            ->assertRedirect();

        $settlement = ProjectSettlement::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame(SettlementStatus::Closed, $settlement->status);
        $project->refresh();
        $this->assertSame(ProjectStatus::Closed, $project->status);

        // Reports page and CSV export
        $this->actingAs($admin)->get('/reports')->assertStatus(200);
        $this->actingAs($accountant)->get('/reports/export?type=projects')->assertStatus(200);
        $this->actingAs($admin)->get('/reports/export?type=disbursements')->assertStatus(200);
        $this->actingAs($admin)->get('/reports/export?type=expenses')->assertStatus(200);
        $this->actingAs($admin)->get('/reports/export?type=requisitions')->assertStatus(200);
    }
}
