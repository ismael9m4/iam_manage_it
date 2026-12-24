<?php

namespace Tests\Feature\Services;

use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\ServiceService;

class AssignmentD019Test extends ServiceTestCase
{
    private function scheduledService(): Service
    {
        return $this->service(['status' => ServiceStatus::Scheduled->value]);
    }

    public function test_assignment_is_the_only_source_of_current_specialist(): void
    {
        $user = $this->userWith(['services.assign']);
        $svc = $this->scheduledService();
        $specialist = $this->specialist();

        app(ServiceService::class)->assign($svc, $specialist, $user);

        // D019: service_assignments es fuente de verdad; services NO duplica specialist_id.
        $this->assertNull($svc->fresh()->getAttribute('specialist_id'));
        $this->assertSame($specialist->id, $svc->fresh()->currentAssignment->specialist_id);
        $this->assertTrue($svc->fresh()->currentAssignment->isCurrent());
    }

    public function test_reassign_closes_current_and_opens_new_assignment(): void
    {
        $user = $this->userWith(['services.assign']);
        $svc = $this->scheduledService();
        $first = $this->specialist(['last_name' => 'Uno']);
        $second = $this->specialist(['last_name' => 'Dos']);

        app(ServiceService::class)->assign($svc, $first, $user);
        app(ServiceService::class)->reassign($svc, $second, $user, 'Cambio de plan');

        $svc->refresh();
        $this->assertCount(2, $svc->assignments);
        $this->assertSame($second->id, $svc->currentAssignment->specialist_id);

        $closed = $svc->assignments->first();
        $this->assertNotNull($closed->unassigned_at);
        $this->assertNotNull($closed->reason);
    }

    public function test_reassign_requires_current_assignment(): void
    {
        $user = $this->userWith(['services.assign']);
        $svc = $this->scheduledService();
        $specialist = $this->specialist();

        $this->expectException(\LogicException::class);
        app(ServiceService::class)->reassign($svc, $specialist, $user);
    }

    public function test_assignment_is_append_only_and_cannot_be_deleted(): void
    {
        $user = $this->userWith(['services.assign']);
        $svc = $this->scheduledService();
        $specialist = $this->specialist();
        app(ServiceService::class)->assign($svc, $specialist, $user);

        $assignment = $svc->fresh()->currentAssignment;

        $this->expectException(\LogicException::class);
        $assignment->delete();
    }

    public function test_assignment_cannot_mutate_specialist_or_rewrite_history(): void
    {
        $user = $this->userWith(['services.assign']);
        $svc = $this->scheduledService();
        $specialist = $this->specialist();
        $other = $this->specialist(['last_name' => 'Otro']);
        app(ServiceService::class)->assign($svc, $specialist, $user);

        $assignment = $svc->fresh()->currentAssignment;

        // Cambiar specialist_id no es una operación permitida.
        $this->expectException(\LogicException::class);
        $assignment->update(['specialist_id' => $other->id]);
    }

    public function test_active_specialist_scope_filters_inactive(): void
    {
        $this->specialist(['status' => 'active', 'last_name' => 'Activo']);
        $this->specialist(['status' => 'inactive', 'last_name' => 'Inactivo']);

        $this->assertCount(1, Specialist::active()->get());
        $this->assertSame('Activo', Specialist::active()->first()->last_name);
    }
}
