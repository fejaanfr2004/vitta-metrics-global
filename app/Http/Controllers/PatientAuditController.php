<?php

namespace App\Http\Controllers;

use App\Models\PatientAuditEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientAuditController extends Controller
{
    public function index(Request $request, int $unit, int $patient)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit, 404, 'Active clinic not found.');

        abort_unless(
            $request->user()->can('patient_audit.view'),
            403,
            'You cannot view patient audit history.'
        );

        // Only patients actively associated with this clinic are accessible.
        $patientRecord = $activeUnit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patient)
            ->firstOrFail();

        $timezone = $activeUnit->timezone ?: 'UTC';

        // Explicitly scope by both clinic and patient.
        $events = PatientAuditEvent::query()
            ->with('recordedBy:id,name')
            ->where('unit_id', $activeUnit->id)
            ->where('patient_id', $patientRecord->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PatientAuditEvent $event) => [
                'id' => $event->id,
                'action' => $event->action,
                'changed_fields' => $event->changed_fields,
                'occurred_at' => $event->occurred_at
                    ?->copy()
                    ->timezone($timezone)
                    ->format('Y-m-d H:i:s T'),
                'recorded_by' => $event->recordedBy?->name ?? 'Unknown staff member',
            ]);

        return Inertia::render('Clinic/Patients/AuditHistory/Index', [
            'unit' => $activeUnit->only(['id', 'name', 'timezone']),
            'patient' => [
                'id' => $patientRecord->id,
                'first_name' => $patientRecord->first_name,
                'last_name' => $patientRecord->last_name,
            ],
            'events' => $events,
        ]);
    }
}
