<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientRecallEvent;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PatientRecallController extends Controller
{
    private function activeUnit(Request $request): Unit
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit instanceof Unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()->can('crm.view'),
            403,
            'You cannot view patient recall.'
        );
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()->can('crm.manage_recall'),
            403,
            'You cannot manage patient recall.'
        );
    }

    public function index(Request $request, int $unit)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeView($request);

        $validated = $request->validate([
            'days' => ['nullable', 'integer', Rule::in([30, 60, 90, 180])],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $days = (int) ($validated['days'] ?? 90);
        $search = trim($validated['search'] ?? '');

        $now = now('UTC');
        $cutoff = $now->copy()->subDays($days);

        $query = $unit->patients()
            ->wherePivot('status', 'active')

            // The patient must have at least one completed appointment.
            ->whereHas('appointments', function ($appointments) use ($unit) {
                $appointments
                    ->where('unit_id', $unit->id)
                    ->where('status', 'completed');
            })

            // No completed visit may be more recent than the cutoff.
            ->whereDoesntHave('appointments', function ($appointments) use ($unit, $cutoff) {
                $appointments
                    ->where('unit_id', $unit->id)
                    ->where('status', 'completed')
                    ->where('starts_at', '>', $cutoff);
            })

            // Do not recall patients who already have an upcoming appointment.
            ->whereDoesntHave('appointments', function ($appointments) use ($unit, $now) {
                $appointments
                    ->where('unit_id', $unit->id)
                    ->whereIn('status', [
                        'scheduled',
                        'confirmed',
                        'checked_in',
                        'waiting',
                        'in_consultation',
                    ])
                    ->where('starts_at', '>=', $now);
            })

            // Calculate visit and outreach dates only for this clinic.
            ->withMax([
                'appointments as last_completed_appointment_at' =>
                    fn ($appointments) => $appointments
                        ->where('unit_id', $unit->id)
                        ->where('status', 'completed'),
            ], 'starts_at')

            ->withMax([
                'recallEvents as last_recalled_at' =>
                    fn ($events) => $events->where('unit_id', $unit->id),
            ], 'contacted_at')

            ->withMin([
                'recallEvents as next_follow_up_at' =>
                    fn ($events) => $events
                        ->where('unit_id', $unit->id)
                        ->whereNotNull('follow_up_at')
                        ->where('follow_up_at', '>=', $now),
            ], 'follow_up_at');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('patients.first_name', 'like', "%{$search}%")
                    ->orWhere('patients.last_name', 'like', "%{$search}%")
                    ->orWhere('patients.email', 'like', "%{$search}%")
                    ->orWhere('patients.phone', 'like', "%{$search}%");
            });
        }

        $patients = $query
            ->orderBy('last_completed_appointment_at')
            ->paginate(25)
            ->withQueryString();

        $patients->getCollection()->transform(function (Patient $patient) {
            $lastVisit = Carbon::parse(
                $patient->last_completed_appointment_at,
                'UTC'
            );

            return [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'email' => $patient->email,
                'phone' => $patient->phone,
                'last_visit_at' => $lastVisit->toIso8601String(),
                'days_inactive' => (int) $lastVisit->diffInDays(now('UTC')),
                'last_recalled_at' => $patient->last_recalled_at
                    ? Carbon::parse($patient->last_recalled_at, 'UTC')->toIso8601String()
                    : null,
                'next_follow_up_at' => $patient->next_follow_up_at
                    ? Carbon::parse($patient->next_follow_up_at, 'UTC')->toIso8601String()
                    : null,
            ];
        });

        return Inertia::render('Clinic/CRM/Recall', [
            'unit' => $unit->only(['id', 'name']),
            'patients' => $patients,
            'filters' => [
                'days' => $days,
                'search' => $search,
            ],
            'canManageRecall' => $request->user()->can('crm.manage_recall'),
        ]);
    }

    public function store(
        Request $request,
        int $unit,
        int $patient
    ) {
        $unit = $this->activeUnit($request);
        $this->authorizeManage($request);

        // A patient must be actively associated with this clinic.
        $patientRecord = $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patient)
            ->firstOrFail();

        $validated = $request->validate([
            'contact_method' => [
                'required',
                Rule::in(['phone', 'email', 'sms', 'whatsapp', 'in_person']),
            ],
            'outcome' => [
                'required',
                Rule::in([
                    'contacted',
                    'no_answer',
                    'left_message',
                    'declined',
                    'appointment_booked',
                    'invalid_contact',
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'follow_up_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        $followUpAt = null;

        if (! empty($validated['follow_up_at'])) {
            $followUpAt = Carbon::createFromFormat(
                'Y-m-d\TH:i',
                $validated['follow_up_at'],
                $unit->timezone ?: 'UTC'
            )->utc();
        }

        PatientRecallEvent::create([
            'unit_id' => $unit->id,
            'patient_id' => $patientRecord->id,
            'recorded_by' => $request->user()->id,
            'contact_method' => $validated['contact_method'],
            'outcome' => $validated['outcome'],
            'notes' => $validated['notes'] ?? null,
            'contacted_at' => now('UTC'),
            'follow_up_at' => $followUpAt,
        ]);

        return back()->with('success', 'Patient outreach recorded successfully.');
    }
}
