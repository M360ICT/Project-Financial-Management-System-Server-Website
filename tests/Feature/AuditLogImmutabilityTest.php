<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_records_cannot_be_updated_or_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $log = app(AuditTrailService::class)->record(
            actor: $admin,
            action: 'project.created',
            auditable: null,
            projectId: null,
            oldValues: null,
            newValues: ['code' => 'PRJ-IMMUTABLE-01'],
        );

        $originalCreatedAt = $log->created_at?->toDateTimeString();

        // 1. $log->update(...) throws LogicException
        try {
            $log->update(['action' => 'tampered.action']);
            $this->fail('Expected LogicException on AuditLog::update().');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        // 2. $log->save() after modifying an attribute throws LogicException
        $freshLog = AuditLog::query()->findOrFail($log->id);
        $freshLog->action = 'tampered.save';

        try {
            $freshLog->save();
            $this->fail('Expected LogicException on AuditLog::save() after modification.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        // 3. $log->delete() throws LogicException
        try {
            $freshLog->delete();
            $this->fail('Expected LogicException on AuditLog::delete().');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        // Verify database row remains completely intact
        $persisted = AuditLog::query()->findOrFail($log->id);
        $this->assertSame('project.created', $persisted->action);
        $this->assertSame(['code' => 'PRJ-IMMUTABLE-01'], $persisted->new_values);
        $this->assertSame($originalCreatedAt, $persisted->created_at?->toDateTimeString());
    }
}
