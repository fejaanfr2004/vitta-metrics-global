<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientAuditEvent;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PatientController extends Controller
{
    // Get the clinic established by SetActiveTenant.
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    // Display patients belonging to the active clinic.
    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.view'),
            403,
            'You cannot view patients.'
        );

        $search = $request->query('search');

        $query = $unit->patients()
            ->wherePivot('status', 'active')
            ->orderBy('patients.first_name');

        if ($search) {
            $query->where(function ($builder) use ($search) {
                $builder->where('patients.first_name', 'like', "%{$search}%")
                    ->orWhere('patients.last_name', 'like', "%{$search}%")
                    ->orWhere('patients.email', 'like', "%{$search}%")
                    ->orWhere('patients.phone', 'like', "%{$search}%");
            });
        }

        $patients = $query->paginate(10)->withQueryString();

        $patients->getCollection()->transform(function ($patient) {
            return [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'sex' => $patient->sex,
                'email' => $patient->email,
                'phone' => $patient->phone,
            ];
        });

       return Inertia::render('Clinic/Patients/Index', [
    'unit' => $unit->only(['id', 'name']),
    'patients' => $patients,
    'filters' => [
        'search' => $search,
    ],
    'canCreate' => $request->user()->can('patients.create'),
]);    }

    // Display the patient registration form.
    public function create(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.create'),
            403,
            'You cannot register patients.'
        );

        return Inertia::render('Clinic/Patients/Create', [
            'unit' => $unit->only(['id', 'name']),
        ]);
    }

    // Register a new patient for the active clinic.
    public function store(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.create'),
            403,
            'You cannot register patients.'
        );

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'sex' => [
                'nullable',
                'in:male,female,other,prefer_not_to_say',
            ],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'confirm_duplicate' => ['sometimes', 'boolean'],
        ]);

        $confirmedDuplicate = (bool) ($validated['confirm_duplicate'] ?? false);

        unset($validated['confirm_duplicate']);

        if (
            ! $confirmedDuplicate
            && $this->hasPotentialDuplicate($unit, $validated)
        ) {
            throw ValidationException::withMessages([
                'duplicate_confirmation' =>
                    'A possible matching patient already exists in this clinic. '
                    . 'Please review your clinic records and confirm if you want '
                    . 'to register this as a separate patient.',
            ]);
        }

        $recordedBy = $request->user()->id;

        DB::transaction(function () use ($unit, $validated, $recordedBy) {
            $patient = new Patient($validated);

            // Set tenant ownership through trusted backend code.
            $patient->network_id = $unit->network_id;

            $patient->owner_unit_id = $unit->network_id
                ? null
                : $unit->id;

            $patient->status = 'active';

            $patient->save();

            // Associate the patient with this clinic only.
            $unit->patients()->attach($patient->id, [
                'status' => 'active',
            ]);

            // Record field names only. Never store patient values.
            $auditedFields = [
                'first_name',
                'last_name',
                'date_of_birth',
                'sex',
                'email',
                'phone',
                'address',
            ];

            PatientAuditEvent::create([
                'unit_id' => $unit->id,
                'patient_id' => $patient->id,
                'recorded_by' => $recordedBy,
                'action' => 'created',
                'changed_fields' => array_values(
                    array_intersect($auditedFields, array_keys($validated))
                ),
                'occurred_at' => now()->utc(),
            ]);
        });

        return redirect()
            ->route('clinic.patients.index', $unit->id)
            ->with('success', 'Patient registered successfully.');
    }

    /**
     * Check for possible duplicates within the active clinic only.
     *
     * This method returns only a boolean. It never exposes another
     * patient's details to the registration form.
     */
    private function hasPotentialDuplicate($unit, array $validated): bool
    {
        $email = strtolower(trim($validated['email'] ?? ''));

        $phone = preg_replace('/\D+/', '', $validated['phone'] ?? '');

        $firstName = strtolower(trim($validated['first_name'] ?? ''));

        $lastName = strtolower(trim($validated['last_name'] ?? ''));

        $dateOfBirth = $validated['date_of_birth'] ?? null;

        if ($email === '' && $phone === '' && ! (
            $firstName !== ''
            && $lastName !== ''
            && $dateOfBirth
        )) {
            return false;
        }

        $existingPatients = $unit->patients()
            ->wherePivot('status', 'active')
            ->get([
                'patients.id',
                'patients.first_name',
                'patients.last_name',
                'patients.date_of_birth',
                'patients.email',
                'patients.phone',
            ]);

        foreach ($existingPatients as $existingPatient) {
            $existingEmail = strtolower(trim($existingPatient->email ?? ''));

            $existingPhone = preg_replace(
                '/\D+/',
                '',
                $existingPatient->phone ?? ''
            );

            $existingFirstName = strtolower(
                trim($existingPatient->first_name ?? '')
            );

            $existingLastName = strtolower(
                trim($existingPatient->last_name ?? '')
            );

            $existingDateOfBirth = $existingPatient->date_of_birth
                ? $existingPatient->date_of_birth->format('Y-m-d')
                : null;

            $emailMatches = $email !== ''
                && $existingEmail !== ''
                && $email === $existingEmail;

            $phoneMatches = $phone !== ''
                && $existingPhone !== ''
                && $phone === $existingPhone;

            $identityMatches = $firstName !== ''
                && $lastName !== ''
                && $dateOfBirth !== null
                && $firstName === $existingFirstName
                && $lastName === $existingLastName
                && $dateOfBirth === $existingDateOfBirth;

            if ($emailMatches || $phoneMatches || $identityMatches) {
                return true;
            }
        }

        return false;
    }

    // Display a patient's profile.
    public function show(Request $request, int $unit, int $patient)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.view'),
            403,
            'You cannot view patients.'
        );

        $patientRecord = $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patient)
            ->firstOrFail();

        return Inertia::render('Clinic/Patients/Show', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => [
                'id' => $patientRecord->id,
                'first_name' => $patientRecord->first_name,
                'last_name' => $patientRecord->last_name,
                'date_of_birth' => $patientRecord->date_of_birth?->format('Y-m-d'),
                'sex' => $patientRecord->sex,
                'email' => $patientRecord->email,
                'phone' => $patientRecord->phone,
                'address' => $patientRecord->address,
            ],
            'canUpdate' => $request->user()->can('patients.update'),
            'canViewMedicalRecords' => $request->user()->can('medical_records.view'),
            'canViewConsents' => $request->user()->can('patient_consents.view'),
            'canViewAudit' => $request->user()->can('patient_audit.view'),
        ]);
    }

    // Display the patient editing form.
    public function edit(Request $request, int $unit, int $patient)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.update'),
            403,
            'You cannot edit patients.'
        );

        $patientRecord = $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patient)
            ->firstOrFail();

        return Inertia::render('Clinic/Patients/Edit', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => [
                'id' => $patientRecord->id,
                'first_name' => $patientRecord->first_name,
                'last_name' => $patientRecord->last_name,
                'date_of_birth' => $patientRecord->date_of_birth?->format('Y-m-d'),
                'sex' => $patientRecord->sex,
                'email' => $patientRecord->email,
                'phone' => $patientRecord->phone,
                'address' => $patientRecord->address,
            ],
        ]);
    }

    // Update an existing patient.
    public function update(Request $request, int $unit, int $patient)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('patients.update'),
            403,
            'You cannot edit patients.'
        );

        $patientRecord = $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patient)
            ->firstOrFail();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'sex' => [
                'nullable',
                'in:male,female,other,prefer_not_to_say',
            ],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $recordedBy = $request->user()->id;

        DB::transaction(function () use (
            $patientRecord,
            $validated,
            $unit,
            $recordedBy
        ) {
            // Lock the patient row while comparing and saving changes.
            $lockedPatient = Patient::whereKey($patientRecord->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPatient->fill($validated);

            $auditedFields = [
                'first_name',
                'last_name',
                'date_of_birth',
                'sex',
                'email',
                'phone',
                'address',
            ];

            $changedFields = array_values(array_intersect(
                $auditedFields,
                array_keys($lockedPatient->getDirty())
            ));

            if ($changedFields === []) {
                return;
            }

            $lockedPatient->save();

            PatientAuditEvent::create([
                'unit_id' => $unit->id,
                'patient_id' => $lockedPatient->id,
                'recorded_by' => $recordedBy,
                'action' => 'updated',
                'changed_fields' => $changedFields,
                'occurred_at' => now()->utc(),
            ]);
        });

        return redirect()
            ->route('clinic.patients.show', [
                'unit' => $unit->id,
                'patient' => $patientRecord->id,
            ])
            ->with('success', 'Patient updated successfully.');
    }
}

