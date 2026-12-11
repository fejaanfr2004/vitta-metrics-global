<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MedicalRecordController extends Controller
{
    // Retrieve the clinic established by SetActiveTenant.
    private function activeUnit(Request $request): Unit
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit instanceof Unit, 404, 'Active clinic not found.');

        return $unit;
    }

    // Only patients actively associated with this clinic are accessible.
    private function activePatient(Unit $unit, int $patientId): Patient
    {
        return $unit->patients()
            ->wherePivot('status', 'active')
            ->where('patients.id', $patientId)
            ->firstOrFail();
    }

    // Never retrieve a medical record outside its clinic and patient.
    private function activeMedicalRecord(
        Unit $unit,
        int $patientId,
        int $medicalRecordId
    ): MedicalRecord {
        return $unit->medicalRecords()
            ->where('patient_id', $patientId)
            ->whereKey($medicalRecordId)
            ->firstOrFail();
    }

    // Create an immutable snapshot of the current clinical information.
    private function makeSnapshot(MedicalRecord $record): array
    {
        return [
            'record_date' => $record->record_date?->toDateString(),
            'diagnosis' => $record->diagnosis,
            'symptoms' => $record->symptoms,
            'clinical_notes' => $record->clinical_notes,
            'treatment_plan' => $record->treatment_plan,
            'follow_up_date' => $record->follow_up_date?->toDateString(),
        ];
    }

    private function validatedRecord(Request $request): array
    {
        return $request->validate([
            'record_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'diagnosis' => [
                'required',
                'string',
                'max:10000',
            ],
            'symptoms' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'clinical_notes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'treatment_plan' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'follow_up_date' => [
                'nullable',
                'date',
                'after_or_equal:record_date',
            ],
        ]);
    }

    // Display a patient's medical history.
    public function index(Request $request)
    {
        $patient = (int) $request->route('patient');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.view'),
            403,
            'You cannot view medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);

        $records = $unit->medicalRecords()
            ->where('patient_id', $patientRecord->id)
            ->with('doctor:id,name')
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->paginate(10);

        $records->getCollection()->transform(function ($record) {
            return [
                'id' => $record->id,
                'record_date' => $record->record_date?->format('Y-m-d'),
                'diagnosis' => $record->diagnosis,
                'doctor_name' => $record->doctor?->name,
                'follow_up_date' => $record->follow_up_date?->format('Y-m-d'),
            ];
        });

        return Inertia::render('Clinic/MedicalRecords/Index', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => $patientRecord->only([
                'id',
                'first_name',
                'last_name',
            ]),
            'records' => $records,
            'canCreate' => $request->user()->can('medical_records.create'),
        ]);
    }

    // Display the medical record registration form.
    public function create(Request $request)
    {
        $patient = (int) $request->route('patient');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.create'),
            403,
            'You cannot create medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);

        return Inertia::render('Clinic/MedicalRecords/Create', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => $patientRecord->only([
                'id',
                'first_name',
                'last_name',
            ]),
        ]);
    }

    // Save a new medical record and its first historical version.
    public function store(Request $request)
    {
        $patient = (int) $request->route('patient');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.create'),
            403,
            'You cannot create medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);
        $validated = $this->validatedRecord($request);

        $record = DB::transaction(function () use (
            $unit,
            $patientRecord,
            $request,
            $validated
        ) {
            $record = new MedicalRecord($validated);

            // Assign trusted clinic, patient and doctor IDs.
            $record->unit_id = $unit->id;
            $record->patient_id = $patientRecord->id;
            $record->doctor_id = $request->user()->id;

            $record->save();

            $record->versions()->create([
                'changed_by' => $request->user()->id,
                'version_number' => 1,
                'action' => 'created',
                'snapshot' => $this->makeSnapshot($record),
            ]);

            return $record;
        });

        return redirect()
            ->route('clinic.medical-records.show', [
                'unit' => $unit->id,
                'patient' => $patientRecord->id,
                'medicalRecord' => $record->id,
            ])
            ->with('success', 'Medical record created successfully.');
    }

    // Display a medical record and its version history.
    public function show(Request $request)
    {
        $patient = (int) $request->route('patient');
        $medicalRecord = (int) $request->route('medicalRecord');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.view'),
            403,
            'You cannot view medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);

        $record = $this->activeMedicalRecord(
            $unit,
            $patientRecord->id,
            $medicalRecord
        );

        $record->load([
            'doctor:id,name',
            'versions.changedBy:id,name',
        ]);

        $versions = $record->versions
            ->sortByDesc('version_number')
            ->values()
            ->map(function ($version) {
                return [
                    'version_number' => $version->version_number,
                    'action' => $version->action,
                    'changed_by' => $version->changedBy?->name,
                    'created_at' => $version->created_at?->toDateTimeString(),
                    'snapshot' => $version->snapshot,
                ];
            });

        return Inertia::render('Clinic/MedicalRecords/Show', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => $patientRecord->only([
                'id',
                'first_name',
                'last_name',
            ]),
            'medicalRecord' => [
                'id' => $record->id,
                'record_date' => $record->record_date?->format('Y-m-d'),
                'diagnosis' => $record->diagnosis,
                'symptoms' => $record->symptoms,
                'clinical_notes' => $record->clinical_notes,
                'treatment_plan' => $record->treatment_plan,
                'follow_up_date' => $record->follow_up_date?->format('Y-m-d'),
                'doctor_name' => $record->doctor?->name,
                'created_at' => $record->created_at?->toDateTimeString(),
                'updated_at' => $record->updated_at?->toDateTimeString(),
            ],
            'versions' => $versions,
            'canUpdate' => $request->user()->can('medical_records.update'),
        ]);
    }

    // Display the medical record editing form.
    public function edit(Request $request)
    {
        $patient = (int) $request->route('patient');
        $medicalRecord = (int) $request->route('medicalRecord');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.update'),
            403,
            'You cannot update medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);

        $record = $this->activeMedicalRecord(
            $unit,
            $patientRecord->id,
            $medicalRecord
        );

        return Inertia::render('Clinic/MedicalRecords/Edit', [
            'unit' => $unit->only(['id', 'name']),
            'patient' => $patientRecord->only([
                'id',
                'first_name',
                'last_name',
            ]),
            'medicalRecord' => [
                'id' => $record->id,
                'record_date' => $record->record_date?->format('Y-m-d'),
                'diagnosis' => $record->diagnosis,
                'symptoms' => $record->symptoms,
                'clinical_notes' => $record->clinical_notes,
                'treatment_plan' => $record->treatment_plan,
                'follow_up_date' => $record->follow_up_date?->format('Y-m-d'),
            ],
        ]);
    }

    // Update a medical record and preserve its new version.
    public function update(Request $request)
    {
        $patient = (int) $request->route('patient');
        $medicalRecord = (int) $request->route('medicalRecord');
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('medical_records.update'),
            403,
            'You cannot update medical records.'
        );

        $patientRecord = $this->activePatient($unit, $patient);
        $validated = $this->validatedRecord($request);

        $record = DB::transaction(function () use (
            $unit,
            $patientRecord,
            $medicalRecord,
            $request,
            $validated
        ) {
            // Lock the record so concurrent updates cannot reuse a version number.
            $record = $unit->medicalRecords()
                ->where('patient_id', $patientRecord->id)
                ->whereKey($medicalRecord)
                ->lockForUpdate()
                ->firstOrFail();

            $record->fill($validated);
            $record->save();

            $nextVersion = ((int) $record->versions()->max('version_number')) + 1;

            $record->versions()->create([
                'changed_by' => $request->user()->id,
                'version_number' => $nextVersion,
                'action' => 'updated',
                'snapshot' => $this->makeSnapshot($record),
            ]);

            return $record;
        });

        return redirect()
            ->route('clinic.medical-records.show', [
                'unit' => $unit->id,
                'patient' => $patientRecord->id,
                'medicalRecord' => $record->id,
            ])
            ->with('success', 'Medical record updated successfully.');
    }
}
