<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\PatientSurveyInvitation;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    // Get the clinic established by SetActiveTenant.
    private function activeUnit(Request $request): Unit
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit instanceof Unit, 404, 'Active clinic not found.');

        return $unit;
    }

    // Only users with appointment view or management permission can access the module.
    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()->can('appointments.view')
                || $request->user()->can('appointments.manage'),
            403,
            'You cannot view appointments.'
        );
    }

    // Only users with appointment management permission can make changes.
    private function authorizeManager(Request $request): void
    {
        abort_unless(
            $request->user()->can('appointments.manage'),
            403,
            'You cannot manage appointments.'
        );
    }

    // Return only patients actively associated with this clinic.
    private function activePatient(Unit $unit, int $patientId): Patient
    {
        return $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patientId)
            ->firstOrFail();
    }

    // Return only active Doctors who belong to this clinic.
    private function activeDoctor(Unit $unit, int $doctorId): User
    {
        return $unit->users()
            ->wherePivot('status', 'active')
            ->where('users.id', $doctorId)
            ->whereHas('roles', function ($roles) use ($unit) {
                $roles->where('roles.tenant_id', $unit->id)
                    ->where('roles.name', 'Doctor');
            })
            ->firstOrFail();
    }

    // Retrieve an appointment only from the active clinic.
    private function activeAppointment(
        Unit $unit,
        int $appointmentId
    ): Appointment {
        return $unit->appointments()
            ->with([
                'patient:id,first_name,last_name',
                'doctor:id,name',
                'creator:id,name',
            ])
            ->whereKey($appointmentId)
            ->firstOrFail();
    }

    // Doctors can access only appointments assigned to their own account.
    private function authorizeAppointmentAccess(
        Request $request,
        Appointment $appointment
    ): void {
        if ($request->user()->can('appointments.manage')) {
            return;
        }

        abort_unless(
            $appointment->doctor_id === $request->user()->id,
            404,
            'Appointment not found.'
        );
    }

    // Convert a clinic-local datetime-local value into UTC.
    private function localToUtc(string $value, Unit $unit): Carbon
    {
        return Carbon::createFromFormat(
            'Y-m-d\TH:i',
            $value,
            $unit->timezone ?: 'UTC'
        )->utc();
    }

    // Format appointment information for the Vue pages.
    private function appointmentData(
        Appointment $appointment,
        string $timezone
    ): array {
        return [
            'id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'patient_name' => trim(
                ($appointment->patient?->first_name ?? '')
                . ' '
                . ($appointment->patient?->last_name ?? '')
            ),
            'doctor_id' => $appointment->doctor_id,
            'doctor_name' => $appointment->doctor?->name,
            'created_by_name' => $appointment->creator?->name,
            'starts_at' => $appointment->starts_at
                ->copy()
                ->timezone($timezone)
                ->format('Y-m-d\TH:i'),
            'ends_at' => $appointment->ends_at
                ->copy()
                ->timezone($timezone)
                ->format('Y-m-d\TH:i'),
            'status' => $appointment->status,
            'appointment_type' => $appointment->appointment_type,
            'reason' => $appointment->reason,
            'notes' => $appointment->notes,
            'created_at' => $appointment->created_at?->toDateTimeString(),
        ];
    }

    // Validate appointment information submitted by the browser.
    private function validatedAppointment(Request $request): array
    {
        return $request->validate([
            'patient_id' => ['required', 'integer'],
            'doctor_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'appointment_type' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ]);
    }

    // Check whether the selected doctor already has an overlapping appointment.
    private function ensureDoctorIsAvailable(
        Unit $unit,
        int $doctorId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $ignoreAppointmentId = null
    ): void {
        $query = $unit->appointments()
            ->where('doctor_id', $doctorId)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if ($ignoreAppointmentId !== null) {
            $query->where('id', '!=', $ignoreAppointmentId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'appointment' => 'This doctor already has an appointment during the selected time.',
            ]);
        }
    }

    // Display appointments belonging to the active clinic.
    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeView($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => [
                'nullable',
                Rule::in([
                    'scheduled',
                    'confirmed',
                    'checked_in',
                    'waiting',
                    'in_consultation',
                    'completed',
                    'cancelled',
                    'no_show',
                ]),
            ],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $timezone = $unit->timezone ?: 'UTC';
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? null;
        $date = $validated['date'] ?? null;
        $month = $validated['month'] ?? Carbon::now($timezone)->format('Y-m');

        $query = $unit->appointments()
            ->with([
                'patient:id,first_name,last_name',
                'doctor:id,name',
            ])
            ->orderBy('starts_at');

        // Doctors can see only their own appointments.
        if (! $request->user()->can('appointments.manage')) {
            $query->where('doctor_id', $request->user()->id);
        }

        if ($search !== '') {
            $query->whereHas('patient', function ($patients) use ($search) {
                $patients->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($date) {
            $dayStart = Carbon::parse($date, $timezone)
                ->startOfDay()
                ->utc();

            $dayEnd = Carbon::parse($date, $timezone)
                ->addDay()
                ->startOfDay()
                ->utc();

            $query->where('starts_at', '>=', $dayStart)
                ->where('starts_at', '<', $dayEnd);
        }

        $appointments = $query->paginate(10)->withQueryString();

        $appointments->getCollection()->transform(
            fn (Appointment $appointment) => $this->appointmentData(
                $appointment,
                $timezone
            )
        );

        // Calculate calendar boundaries in the clinic's local timezone.
        // Convert them to UTC because appointment timestamps are stored in UTC.
        $monthStart = Carbon::createFromFormat('!Y-m', $month, $timezone);
        $monthEnd = $monthStart->copy()->addMonth();

        $monthStartUtc = $monthStart->copy()->utc();
        $monthEndUtc = $monthEnd->copy()->utc();

        // Retrieve all appointments overlapping the selected month.
        $calendarQuery = $unit->appointments()
            ->with([
                'patient:id,first_name,last_name',
                'doctor:id,name',
            ])
            ->where('starts_at', '<', $monthEndUtc)
            ->where('ends_at', '>', $monthStartUtc)
            ->orderBy('starts_at');

        // Doctors can see only their own appointments.
        if (! $request->user()->can('appointments.manage')) {
            $calendarQuery->where('doctor_id', $request->user()->id);
        }

        // Return only information needed by the calendar.
        $calendarAppointments = $calendarQuery->get()->map(
            function (Appointment $appointment) use ($timezone) {
                return [
                    'id' => $appointment->id,
                    'patient_name' => trim(
                        ($appointment->patient?->first_name ?? '')
                        . ' '
                        . ($appointment->patient?->last_name ?? '')
                    ),
                    'doctor_name' => $appointment->doctor?->name,
                    'starts_at' => $appointment->starts_at
                        ->copy()
                        ->timezone($timezone)
                        ->format('Y-m-d\TH:i'),
                    'ends_at' => $appointment->ends_at
                        ->copy()
                        ->timezone($timezone)
                        ->format('Y-m-d\TH:i'),
                    'status' => $appointment->status,
                    'appointment_type' => $appointment->appointment_type,
                ];
            }
        )->values();

        // Build today's operational queue using the clinic's local timezone.
        $operationalStart = Carbon::now($timezone)->startOfDay()->utc();
        $operationalEnd = Carbon::now($timezone)->addDay()->startOfDay()->utc();

        $operationalQuery = $unit->appointments()
            ->with([
                'patient:id,first_name,last_name',
                'doctor:id,name',
            ])
            ->where('starts_at', '>=', $operationalStart)
            ->where('starts_at', '<', $operationalEnd)
            ->orderBy('starts_at');

        // Doctors can see only their own appointments in the operational queue.
        if (! $request->user()->can('appointments.manage')) {
            $operationalQuery->where('doctor_id', $request->user()->id);
        }

        // Return only operational information. Do not expose clinical reasons or private notes.
        $operationalAppointments = $operationalQuery->get()->map(
            function (Appointment $appointment) use ($timezone) {
                return [
                    'id' => $appointment->id,
                    'patient_name' => trim(
                        ($appointment->patient?->first_name ?? '')
                        . ' '
                        . ($appointment->patient?->last_name ?? '')
                    ),
                    'doctor_name' => $appointment->doctor?->name,
                    'starts_at' => $appointment->starts_at
                        ->copy()
                        ->timezone($timezone)
                        ->format('Y-m-d\\TH:i'),
                    'ends_at' => $appointment->ends_at
                        ->copy()
                        ->timezone($timezone)
                        ->format('Y-m-d\\TH:i'),
                    'status' => $appointment->status,
                    'appointment_type' => $appointment->appointment_type,
                ];
            }
        )->values();

        return Inertia::render('Clinic/Appointments/Index', [
            'unit' => $unit->only(['id', 'name', 'timezone']),
            'appointments' => $appointments,
            'calendarAppointments' => $calendarAppointments,
            'operationalAppointments' => $operationalAppointments,
            'calendarMonth' => $month,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date' => $date,
            ],
            'canManage' => $request->user()->can('appointments.manage'),
        ]);
    }

    // Display the appointment registration form.
    public function create(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $patients = $unit->patients()
            ->wherePivot('status', 'active')
            ->orderBy('patients.first_name')
            ->get(['patients.id', 'patients.first_name', 'patients.last_name']);

        $doctors = $unit->users()
            ->wherePivot('status', 'active')
            ->whereHas('roles', function ($roles) use ($unit) {
                $roles->where('roles.tenant_id', $unit->id)
                    ->where('roles.name', 'Doctor');
            })
            ->orderBy('users.name')
            ->get(['users.id', 'users.name']);

        return Inertia::render('Clinic/Appointments/Create', [
            'unit' => $unit->only(['id', 'name', 'timezone']),
            'patients' => $patients,
            'doctors' => $doctors,
            'timezone' => $unit->timezone ?: 'UTC',
        ]);
    }

    // Save a new appointment.
    public function store(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $validated = $this->validatedAppointment($request);

        $patient = $this->activePatient(
            $unit,
            (int) $validated['patient_id']
        );

        $doctor = $this->activeDoctor(
            $unit,
            (int) $validated['doctor_id']
        );

        $startsAt = $this->localToUtc($validated['starts_at'], $unit);
        $endsAt = $this->localToUtc($validated['ends_at'], $unit);

        if (! $endsAt->greaterThan($startsAt)) {
            throw ValidationException::withMessages([
                'appointment' => 'Appointment end time must be after its start time.',
            ]);
        }

        DB::transaction(function () use (
            $unit,
            $patient,
            $doctor,
            $request,
            $validated,
            $startsAt,
            $endsAt
        ) {
            // Lock the doctor row to serialize scheduling checks for this doctor.
            User::query()
                ->whereKey($doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDoctorIsAvailable(
                $unit,
                $doctor->id,
                $startsAt,
                $endsAt
            );

            $appointment = $unit->appointments()->create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'created_by' => $request->user()->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'scheduled',
                'appointment_type' => $validated['appointment_type'] ?? null,
                'reason' => $validated['reason'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Record the initial appointment status in its audit history.
            $appointment->statusHistories()->create([
                'unit_id' => $unit->id,
                'from_status' => null,
                'to_status' => 'scheduled',
                'changed_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('clinic.appointments.index', ['unit' => $unit->id])
            ->with('success', 'Appointment scheduled successfully.');
    }

    // Validate the appointment lifecycle before changing its status.
    private function assertStatusTransition(string $from, string $to): void
    {
        $allowedTransitions = [
            'scheduled' => ['confirmed', 'cancelled', 'no_show'],
            'confirmed' => ['checked_in', 'cancelled', 'no_show'],
            'checked_in' => ['waiting', 'cancelled'],
            'waiting' => ['in_consultation', 'cancelled'],
            'in_consultation' => ['completed'],
            'completed' => [],
            'cancelled' => [],
            'no_show' => [],
        ];

        if ($from === $to) {
            return;
        }

        if (! in_array($to, $allowedTransitions[$from] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "The appointment cannot move from {$from} to {$to}.",
            ]);
        }
    }

    // Change appointment status and record the change in its audit history.
    public function updateStatus(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'scheduled',
                    'confirmed',
                    'checked_in',
                    'waiting',
                    'in_consultation',
                    'completed',
                    'cancelled',
                    'no_show',
                ]),
            ],
        ]);

        DB::transaction(function () use ($unit, $request, $validated) {
            $appointment = $unit->appointments()
                ->whereKey((int) $request->route('appointment'))
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $appointment->status;
            $newStatus = $validated['status'];

            $this->assertStatusTransition($oldStatus, $newStatus);

            if ($oldStatus === $newStatus) {
                return;
            }

            $appointment->update([
                'status' => $newStatus,
            ]);

            $appointment->statusHistories()->create([
                'unit_id' => $unit->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'changed_by' => $request->user()->id,
            ]);

            // Generate one private patient feedback link when the visit
            // is completed. Actual email/SMS delivery is not enabled.
            if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                $existingInvitation = PatientSurveyInvitation::query()
                    ->where('unit_id', $unit->id)
                    ->where('appointment_id', $appointment->id)
                    ->exists();

                if (! $existingInvitation) {
                    $token = bin2hex(random_bytes(32));

                    PatientSurveyInvitation::create([
                        'unit_id' => $unit->id,
                        'appointment_id' => $appointment->id,
                        'patient_id' => $appointment->patient_id,
                        'token_hash' => hash('sha256', $token),
                        'token' => $token,
                        'status' => 'pending',
                        'expires_at' => now('UTC')->addDays(30),
                    ]);
                }
            }
        });

        return back()->with('success', 'Appointment status updated successfully.');
    }

    // Display appointment details.
    public function show(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeView($request);

        $appointment = $this->activeAppointment(
            $unit,
            (int) $request->route('appointment')
        );

        $this->authorizeAppointmentAccess($request, $appointment);

        return Inertia::render('Clinic/Appointments/Show', [
            'unit' => $unit->only(['id', 'name', 'timezone']),
            'appointment' => $this->appointmentData(
                $appointment,
                $unit->timezone ?: 'UTC'
            ),
            'canManage' => $request->user()->can('appointments.manage'),
        ]);
    }

    // Display the appointment editing form.
    public function edit(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $appointment = $this->activeAppointment(
            $unit,
            (int) $request->route('appointment')
        );

        $patients = $unit->patients()
            ->wherePivot('status', 'active')
            ->orderBy('patients.first_name')
            ->get(['patients.id', 'patients.first_name', 'patients.last_name']);

        $doctors = $unit->users()
            ->wherePivot('status', 'active')
            ->whereHas('roles', function ($roles) use ($unit) {
                $roles->where('roles.tenant_id', $unit->id)
                    ->where('roles.name', 'Doctor');
            })
            ->orderBy('users.name')
            ->get(['users.id', 'users.name']);

        return Inertia::render('Clinic/Appointments/Edit', [
            'unit' => $unit->only(['id', 'name', 'timezone']),
            'appointment' => $this->appointmentData(
                $appointment,
                $unit->timezone ?: 'UTC'
            ),
            'patients' => $patients,
            'doctors' => $doctors,
            'timezone' => $unit->timezone ?: 'UTC',
        ]);
    }

    // Update or reschedule an appointment.
    public function update(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $appointment = $unit->appointments()
            ->whereKey((int) $request->route('appointment'))
            ->firstOrFail();

        $validated = $this->validatedAppointment($request);

        $validatedStatus = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'scheduled',
                    'confirmed',
                    'checked_in',
                    'waiting',
                    'in_consultation',
                    'completed',
                    'cancelled',
                    'no_show',
                ]),
            ],
        ]);

        $patient = $this->activePatient(
            $unit,
            (int) $validated['patient_id']
        );

        $doctor = $this->activeDoctor(
            $unit,
            (int) $validated['doctor_id']
        );

        $startsAt = $this->localToUtc($validated['starts_at'], $unit);
        $endsAt = $this->localToUtc($validated['ends_at'], $unit);
        $status = $validatedStatus['status'];

        if (! $endsAt->greaterThan($startsAt)) {
            throw ValidationException::withMessages([
                'appointment' => 'Appointment end time must be after its start time.',
            ]);
        }

        DB::transaction(function () use (
            $unit,
            $appointment,
            $patient,
            $doctor,
            $request,
            $validated,
            $startsAt,
            $endsAt,
            $status
        ) {
            User::query()
                ->whereKey($doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock the appointment before changing it.
            $lockedAppointment = $unit->appointments()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate the requested status against the current lifecycle state.
            $previousStatus = $lockedAppointment->status;
            $this->assertStatusTransition($previousStatus, $status);

            if (! in_array($status, ['cancelled', 'no_show'], true)) {
                $this->ensureDoctorIsAvailable(
                    $unit,
                    $doctor->id,
                    $startsAt,
                    $endsAt,
                    $lockedAppointment->id
                );
            }

            $lockedAppointment->update([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $status,
                'appointment_type' => $validated['appointment_type'] ?? null,
                'reason' => $validated['reason'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Record status changes in the same transaction.
            if ($previousStatus !== $status) {
                $lockedAppointment->statusHistories()->create([
                    'unit_id' => $unit->id,
                    'from_status' => $previousStatus,
                    'to_status' => $status,
                    'changed_by' => $request->user()->id,
                ]);
            }
        });

        return redirect()
            ->route('clinic.appointments.show', [
                'unit' => $unit->id,
                'appointment' => $appointment->id,
            ])
            ->with('success', 'Appointment updated successfully.');
    }
}
