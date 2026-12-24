<?php

namespace Tests\Feature\Helpdesk;

use App\Enums\ChangeStatus;
use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Models\ChangeRequest;
use App\Models\Module;
use App\Models\ServiceRequest;
use App\Services\Helpdesk\ChangeService;
use App\Services\Helpdesk\RequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Feature\Phase10\Phase10TestCase;

/** Solicitudes (REQ) y cambios (CHG): aprobación, rechazo, riesgo alto y auditoría. */
class RequestChangeTest extends Phase10TestCase
{
    /** @return array<int, string> */
    private function requestPermissions(): array
    {
        return ['requests.view', 'requests.create', 'requests.update', 'requests.approve', 'requests.reject'];
    }

    /** @return array<int, string> */
    private function changePermissions(): array
    {
        return ['changes.view', 'changes.create', 'changes.update', 'changes.approve', 'changes.reject', 'changes.implement'];
    }

    public function test_request_is_created_approved_and_implemented_with_audit(): void
    {
        $user = $this->userWith($this->requestPermissions());

        $this->actingAs($user)->post(route('requests.store'), [
            'client_id' => $this->client()->id,
            'type' => RequestType::NewAsset->value,
            'description' => 'Alta de nueva impresora',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $request = ServiceRequest::firstOrFail();
        $this->assertSame('REQ-000001', $request->number);
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame(RequestType::NewAsset, $request->type);

        $approver = $this->userWith($this->requestPermissions());
        $this->actingAs($approver)->patch(route('requests.decide', $request), ['status' => 'approved'])->assertRedirect();
        $this->assertSame(RequestStatus::Approved, $request->fresh()->status);
        $this->assertSame($approver->id, (int) $request->fresh()->approved_by);
        $this->assertNotNull($request->fresh()->approved_at);

        $this->actingAs($user)->post(route('requests.implement', $request))->assertRedirect();
        $this->assertSame(RequestStatus::Implemented, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->implemented_at);

        $this->assertDatabaseHas('audit_logs', ['action' => 'requests.decided', 'subject_id' => $request->id, 'user_id' => $approver->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'requests.implemented', 'subject_id' => $request->id]);
    }

    public function test_request_type_is_a_closed_catalog(): void
    {
        $user = $this->userWith($this->requestPermissions());

        $this->actingAs($user)->post(route('requests.store'), [
            'type' => 'cualquier cosa',
            'description' => 'Texto',
        ])->assertSessionHasErrors('type');

        foreach (RequestType::cases() as $type) {
            $this->actingAs($user)->post(route('requests.store'), [
                'type' => $type->value,
                'description' => 'Solicitud de '.$type->label(),
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(count(RequestType::cases()), ServiceRequest::count());
    }

    public function test_request_rejection_requires_reason_and_is_terminal(): void
    {
        $user = $this->userWith($this->requestPermissions());
        $request = app(RequestService::class)->create(['type' => 'access', 'description' => 'Acceso VPN'], $user);

        $this->actingAs($user)->patch(route('requests.decide', $request), ['status' => 'rejected', 'reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->actingAs($user)->patch(route('requests.decide', $request), ['status' => 'rejected', 'reason' => 'No corresponde'])
            ->assertRedirect();

        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
        $this->assertSame('No corresponde', $request->fresh()->rejection_reason);

        $this->actingAs($user)->patch(route('requests.decide', $request), ['status' => 'approved'])
            ->assertSessionHasErrors('status');
        $this->actingAs($user)->post(route('requests.implement', $request))->assertSessionHasErrors('status');
        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
    }

    public function test_request_decision_permissions(): void
    {
        $request = app(RequestService::class)->create(['type' => 'change', 'description' => 'Cambio'], $this->userWith($this->requestPermissions()));

        $this->actingAs($this->userWith(['requests.view', 'requests.reject']))
            ->patch(route('requests.decide', $request), ['status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($this->userWith(['requests.view', 'requests.reject']))
            ->patch(route('requests.decide', $request), ['status' => 'rejected', 'reason' => 'Fuera de alcance'])
            ->assertRedirect();
        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
    }

    public function test_low_risk_change_flow_is_audited(): void
    {
        $user = $this->userWith($this->changePermissions());

        $this->actingAs($user)->post(route('changes.store'), [
            'title' => 'Cambiar switch del piso 2',
            'risk' => 'low',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $change = ChangeRequest::firstOrFail();
        $this->assertSame('CHG-000001', $change->number);
        $this->assertSame($user->id, (int) $change->requested_by);

        $this->actingAs($user)->patch(route('changes.decide', $change), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($user)->post(route('changes.implement', $change))->assertRedirect();

        $fresh = $change->fresh();
        $this->assertSame(ChangeStatus::Implemented, $fresh->status);
        $this->assertSame($user->id, (int) $fresh->approved_by);
        $this->assertNotNull($fresh->implemented_at);
        foreach (['changes.created', 'changes.decided', 'changes.implemented'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'subject_id' => $change->id]);
        }
    }

    public function test_change_rejection_requires_reason(): void
    {
        $user = $this->userWith($this->changePermissions());
        $change = app(ChangeService::class)->create(['title' => 'Cambio', 'risk' => 'medium'], $user);

        $this->actingAs($user)->patch(route('changes.decide', $change), ['status' => 'rejected'])
            ->assertSessionHasErrors('reason');
        $this->actingAs($user)->patch(route('changes.decide', $change), ['status' => 'rejected', 'reason' => 'Sin ventana'])
            ->assertRedirect();
        $this->assertSame(ChangeStatus::Rejected, $change->fresh()->status);
        $this->assertSame('Sin ventana', $change->fresh()->rejection_reason);

        $this->actingAs($user)->post(route('changes.implement', $change))->assertSessionHasErrors('status');
    }

    public function test_high_risk_change_requires_admin(): void
    {
        $manager = $this->userWith($this->changePermissions(), 'manager', true);
        $change = app(ChangeService::class)->create(['title' => 'Migración de servidor', 'risk' => 'high'], $manager);

        $this->actingAs($manager)->patch(route('changes.decide', $change), ['status' => 'approved'])->assertForbidden();
        $this->assertSame(ChangeStatus::Pending, $change->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'changes.decided', 'subject_id' => $change->id]);

        $admin = $this->userWith($this->changePermissions(), 'admin', true);
        $this->actingAs($admin)->patch(route('changes.decide', $change), ['status' => 'approved'])->assertRedirect();

        $this->assertSame(ChangeStatus::Approved, $change->fresh()->status);
        $this->assertSame($admin->id, (int) $change->fresh()->approved_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'changes.decided', 'subject_id' => $change->id, 'user_id' => $admin->id]);
    }

    public function test_high_risk_change_cannot_be_approved_without_actor(): void
    {
        $change = app(ChangeService::class)->create(['title' => 'Corte eléctrico', 'risk' => 'high'], $this->userWith([]));

        $this->expectException(AuthorizationException::class);
        app(ChangeService::class)->decide($change, ChangeStatus::Approved, null);
    }

    public function test_disabled_modules_block_routes(): void
    {
        $user = $this->userWith(array_merge($this->requestPermissions(), $this->changePermissions()));
        Module::whereIn('key', ['requests', 'changes'])->update(['enabled' => false]);

        $this->actingAs($user)->get(route('requests.index'))->assertForbidden();
        $this->actingAs($user)->get(route('changes.index'))->assertForbidden();
    }
}
