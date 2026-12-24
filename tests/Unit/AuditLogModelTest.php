<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AuditLogModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_disables_updated_at_timestamp(): void
    {
        $this->assertNull(AuditLog::UPDATED_AT);
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
    }

    public function test_audit_log_throws_logic_exception_on_update_and_delete(): void
    {
        $actor = User::factory()->admin()->create();

        $log = AuditLog::query()->create([
            'actor_id' => $actor->id,
            'actor_role' => 'admin',
            'action' => 'unit.test.created',
            'created_at' => now(),
        ]);

        $this->assertNull($log->getUpdatedAtColumn());

        try {
            $log->update(['action' => 'unit.test.tampered']);
            $this->fail('Expected LogicException when calling update() on AuditLog.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Expected LogicException when calling delete() on AuditLog.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'action' => 'unit.test.created',
        ]);
    }
}
