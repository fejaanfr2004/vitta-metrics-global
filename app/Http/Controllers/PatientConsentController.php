<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientConsentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PatientConsentController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function findClinicPatient($unit, int $patientId): Patient
    {
        return $unit->patients()
            ->where('unit_patient.status', 'active')
            ->where('patients.id', $patientId)
            ->firstOrFail();
    }

    /**
     * Display the consent history for a patient.
     */
    public function index(Request $request, int $unit, int $patient)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patient_consents.view'),
            403,
            'You cannot view patient consent history.'
        );

        $patientRecord = $this->findClinicPatient($unit, $patient);

        $events = PatientConsentEvent::query()
            ->with('recordedBy:id,name')
            ->where('unit_id', $unit->id)
            ->where('patient_id', $patientRecord->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PatientConsentEvent $event) => [
                'id' => $event->id,
                'consent_type' => $event->consent_type,
                'action' => $event->action,
                'policy_version' => $event->policy_version,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
                'notes' => $event->notes,
                'recorded_by' => $event->recordedBy?->name,
            ]);

        $latestStates = $events
            ->unique('consent_type')
            ->values();

        return Inertia::render('Clinic/Patients/Consents/Index', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => [
                'id' => $patientRecord->id,
                'first_name' => $patientRecord->first_name,
                'last_name' => $patientRecord->last_name,
            ],
            'events' => $events,
            'latestStates' => $latestStates,
            'canManage' => $request->user()->can('patient_consents.manage'),
        ]);
    }

    /**
     * Record a consent grant or withdrawal.
     *
     * Consent history is append-only. Existing events are never updated
     * or deleted through this controller.
     */
    public function store(Request $request, int $unit, int $patient)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patient_consents.manage'),
            403,
            'You cannot manage patient consent.'
        );

        $patientRecord = $this->findClinicPatient($unit, $patient);

        $validated = $request->validate([
            'consent_type' => [
                'required',
                'string',
                Rule::in([
                    'treatment',
                    'data_processing',
                    'marketing',
                    'data_sharing',
                    'other',
                ]),
            ],
            'action' => [
                'required',
                Rule::in(['granted', 'withdrawn']),
            ],
            'policy_version' => [
                'required',
                'string',
                'max:50',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $unit,
            $patientRecord,
            $validated,
            $request
        ) {
            // Lock the patient row first. This also serializes the first
            // consent event, when no history row exists to lock yet.
            $lockedPatient = Patient::query()
                ->whereKey($patientRecord->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock the relevant consent history while checking its state.
            $latestEvent = PatientConsentEvent::query()
                ->where('unit_id', $unit->id)
                ->where('patient_id', $patientRecord->id)
                ->where('consent_type', $validated['consent_type'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (
                $validated['action'] === 'withdrawn'
                && (! $latestEvent || $latestEvent->action !== 'granted')
            ) {
                abort(
                    422,
                    'Consent cannot be withdrawn unless it was previously granted.'
                );
            }

            if (
                $validated['action'] === 'granted'
                && $latestEvent?->action === 'granted'
            ) {
                abort(
                    422,
                    'This consent is already recorded as granted.'
                );
            }

            $lockedPatient->consentEvents()->create([
                'unit_id' => $unit->id,
                'consent_type' => $validated['consent_type'],
                'action' => $validated['action'],
                'policy_version' => $validated['policy_version'],
                'recorded_by' => $request->user()->id,
                'occurred_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()
            ->route('clinic.patient-consents.index', [
                'unit' => $unit->id,
                'patient' => $patientRecord->id,
            ])
            ->with('success', 'Patient consent history updated successfully.');
    }
}
