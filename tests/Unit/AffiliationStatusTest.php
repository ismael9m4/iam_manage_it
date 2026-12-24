<?php

namespace Tests\Unit;

use App\Enums\AffiliationStatus;
use PHPUnit\Framework\TestCase;

class AffiliationStatusTest extends TestCase
{
    public function test_values_are_contractual_only(): void
    {
        $this->assertSame(['active', 'suspended', 'cancelled', 'finished'], AffiliationStatus::values());
    }

    public function test_active_transitions(): void
    {
        $this->assertTrue(AffiliationStatus::Active->canTransitionTo(AffiliationStatus::Suspended));
        $this->assertTrue(AffiliationStatus::Active->canTransitionTo(AffiliationStatus::Cancelled));
        $this->assertTrue(AffiliationStatus::Active->canTransitionTo(AffiliationStatus::Finished));
    }

    public function test_suspended_can_return_to_active_or_be_cancelled(): void
    {
        $this->assertTrue(AffiliationStatus::Suspended->canTransitionTo(AffiliationStatus::Active));
        // POST-F9 #3: la baja lógica (cancelled) también vale desde suspendida.
        $this->assertTrue(AffiliationStatus::Suspended->canTransitionTo(AffiliationStatus::Cancelled));
        $this->assertFalse(AffiliationStatus::Suspended->canTransitionTo(AffiliationStatus::Finished));
    }

    public function test_terminal_states_have_no_transitions(): void
    {
        $this->assertSame([], AffiliationStatus::Cancelled->allowedTransitions());
        $this->assertSame([], AffiliationStatus::Finished->allowedTransitions());

        $this->assertFalse(AffiliationStatus::Cancelled->canTransitionTo(AffiliationStatus::Active));
        $this->assertFalse(AffiliationStatus::Finished->canTransitionTo(AffiliationStatus::Active));
    }
}
