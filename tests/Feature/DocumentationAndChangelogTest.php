<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentationAndChangelogTest extends TestCase
{
    use RefreshDatabase;

    public function test_documentation_page_returns_200_and_renders_all_six_english_sections_for_admin_and_accountant(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();

        foreach ([$admin, $accountant] as $user) {
            $response = $this->actingAs($user)->get('/documentation');

            $response->assertStatus(200)
                ->assertInertia(function (Assert $page): void {
                    $page->component('Documentation/Index')
                        ->has('sections', 6)
                        ->where('sections', function ($sections): bool {
                            $titles = collect($sections)->pluck('title')->implode(' | ');

                            $requiredTerms = [
                                'System Overview',
                                'Architecture & Security Model',
                                'Admin Workflow',
                                'Accountant Workflow',
                                'Financial Lifecycle',
                                'Laragon & phpMyAdmin Windows',
                            ];

                            foreach ($requiredTerms as $term) {
                                if (! str_contains($titles, $term)) {
                                    return false;
                                }
                            }

                            return true;
                        });
                });
        }
    }

    public function test_changelog_page_returns_200_and_renders_keep_a_changelog_semver_structure(): void
    {
        $admin = User::factory()->admin()->create();
        $accountant = User::factory()->accountant()->create();

        foreach ([$admin, $accountant] as $user) {
            $response = $this->actingAs($user)->get('/changelog');

            $response->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Changelog/Index')
                    ->where('changelog.current_version', '1.1.0')
                    ->where('changelog.phase', 'Phase 5 — Enterprise Complete (V1.1)')
                    ->where('changelog.unreleased.version', 'Unreleased')
                    ->has('changelog.unreleased.sections.Added')
                    ->has('changelog.releases', 5)
                    ->where('changelog.releases.0.version', '1.1.0')
                    ->where('changelog.releases.1.version', '1.0.0')
                    ->where('changelog.releases.4.version', '0.1.0')
                    ->where('changelog.releases.4.phase', 'Phase 1 — Core Foundation')
                    ->has('changelog.releases.0.sections.Added')
                    ->has('changelog.releases.4.sections.Added')
                    ->has('changelog.releases.4.sections.Changed')
                    ->has('changelog.releases.4.sections.Security')
                );
        }
    }
}
