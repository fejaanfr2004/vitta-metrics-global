<?php

namespace Tests\Feature;

use App\Models\Network;
use App\Models\Patient;
use App\Models\PatientConsentEvent;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientConsentEventTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $user;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->network = Network::create([
            'name' => 'Consent Test Network',
            'slug' => 'consent-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Consent Test Clinic',
            'slug' => 'consent-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->user = User::create([
            'name' => 'Consent Test Administrator',
            'email' => 'consent-admin@example.test',
            'password' => 'test-password',
        ]);

        $this->patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Consent',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($this->patient->id, [
            'status' => 'active',
        ]);
    }

    public function test_consent_event_is_associated_with_patient_clinic_and_recording_user(): void
    {
        $event = $this->createConsentEvent('granted');

        $this->assertDatabaseHas('patient_consent_events', [
            'id' => $event->id,
            'unit_id' => $this->unit->id,
            'patient_id' => $this->patient->id,
            'recorded_by' => $this->user->id,
            'consent_type' => 'treatment',
            'action' => 'granted',
            'policy_version' => '1.0',
        ]);

        $this->assertEquals($this->patient->id, $event->patient->id);
        $this->assertEquals($this->unit->id, $event->unit->id);
        $this->assertEquals($this->user->id, $event->recordedBy->id);
    }

    public function test_grant_and_withdrawal_are_preserved_as_separate_events(): void
    {
        $grantedAt = now()->subDay();
        $withdrawnAt = now();

        $grant = $this->createConsentEvent('granted', $grantedAt);
        $withdrawal = $this->createConsentEvent('withdrawn', $withdrawnAt);

        $this->assertDatabaseCount('patient_consent_events', 2);

        $this->assertDatabaseHas('patient_consent_events', [
            'id' => $grant->id,
            'action' => 'granted',
        ]);

        $this->assertDatabaseHas('patient_consent_events', [
            'id' => $withdrawal->id,
            'action' => 'withdrawn',
        ]);
    }

    public function test_patient_consent_history_is_returned_in_chronological_order(): void
    {
        $this->createConsentEvent('granted', now()->subDays(2));
        $this->createConsentEvent('withdrawn', now()->subDay());
        $this->createConsentEvent('granted', now());

        $history = $this->patient->consentEvents()->get();

        $this->assertCount(3, $history);
        $this->assertSame(
            ['granted', 'withdrawn', 'granted'],
            $history->pluck('action')->all()
        );
    }

    private function createConsentEvent(
        string $action,
        ?\Illuminate\Support\Carbon $occurredAt = null
    ): PatientConsentEvent {
        return $this->patient->consentEvents()->create([
            'unit_id' => $this->unit->id,
            'consent_type' => 'treatment',
            'action' => $action,
            'policy_version' => '1.0',
            'recorded_by' => $this->user->id,
            'occurred_at' => $occurredAt ?? now(),
            'notes' => null,
        ]);
    }
}
