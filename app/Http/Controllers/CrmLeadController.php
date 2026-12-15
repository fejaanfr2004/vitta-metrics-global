<?php

namespace App\Http\Controllers;

use App\Models\CrmLead;
use App\Models\CrmLeadActivity;
use App\Models\CrmLeadStageHistory;
use App\Models\CrmTag;
use App\Models\Patient;
use App\Models\PatientAuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CrmLeadController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function authorizePermission(Request $request, string $permission): void
    {
        abort_unless(
            $request->user()->can($permission),
            403,
            'You do not have permission to perform this CRM action.'
        );
    }

    private function findLead($unit, int $leadId): CrmLead
    {
        return $unit->crmLeads()
            ->whereKey($leadId)
            ->firstOrFail();
    }

    private function ensureActiveStaff($unit, ?int $userId): void
    {
        if ($userId === null) {
            return;
        }

        $exists = $unit->users()
            ->wherePivot('status', 'active')
            ->where('users.id', $userId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'assigned_to' => 'The selected staff member is not active in this clinic.',
            ]);
        }
    }

    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.view');

        $query = $unit->crmLeads()
            ->with([
                'assignee:id,name',
                'tags:id,name,color',
                'activities',
                'stageHistories',
            ])
            ->orderByDesc('updated_at');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($builder) use ($search) {
                $builder->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('stage') && in_array($request->stage, CrmLead::STAGES, true)) {
            $query->where('stage', $request->stage);
        }

        $tagId = $request->query('tag_id');

        if ($tagId !== null && $tagId !== '') {
            $validatedTag = $request->validate([
                'tag_id' => [
                    'integer',
                    Rule::exists('crm_tags', 'id')->where(
                        fn ($query) => $query->where('unit_id', $unit->id)
                    ),
                ],
            ]);

            $query->whereHas('tags', function ($tagQuery) use ($validatedTag, $unit) {
                $tagQuery->where('crm_tags.id', $validatedTag['tag_id'])
                    ->where('crm_tags.unit_id', $unit->id);
            });
        }

        return Inertia::render('Clinic/CRM/Index', [
            'unit' => $unit->only(['id', 'name']),
            'leads' => $query->paginate(100)->withQueryString(),
            'stages' => [
                ['value' => 'new_lead', 'label' => 'New Lead'],
                ['value' => 'contacted', 'label' => 'Contacted'],
                ['value' => 'interested', 'label' => 'Interested'],
                ['value' => 'appointment_booked', 'label' => 'Appointment Booked'],
                ['value' => 'converted', 'label' => 'Converted'],
                ['value' => 'lost', 'label' => 'Lost'],
            ],
            'campaigns' => $unit->crmCampaigns()
                ->orderByDesc('created_at')
                ->get(['id', 'name']),
            'staff' => $unit->users()
                ->wherePivot('status', 'active')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name']),
            'tags' => $unit->crmTags()
                ->orderBy('name')
                ->get(['id', 'name', 'color']),
            'filters' => [
                'search' => $request->query('search', ''),
                'stage' => $request->query('stage', ''),
                'tag_id' => $request->query('tag_id', ''),
            ],
            'permissions' => [
                'canCreate' => $request->user()->can('crm.create'),
                'canUpdate' => $request->user()->can('crm.update'),
                'canAssign' => $request->user()->can('crm.assign'),
                'canManageTags' => $request->user()->can('crm.manage_tags'),
                'canManageActivities' => $request->user()->can('crm.manage_activities'),
                'canConvert' => $request->user()->can('crm.convert'),
                'canDelete' => $request->user()->can('crm.delete'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.create');

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:100'],
            'source_details' => ['nullable', 'string', 'max:2000'],
            'crm_campaign_id' => [
                'nullable',
                'integer',
                Rule::exists('crm_campaigns', 'id')->where(
                    fn ($query) => $query->where('unit_id', $unit->id)
                ),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer'],
        ]);

        $assignedTo = $validated['assigned_to'] ?? null;

        if ($assignedTo !== null) {
            $this->authorizePermission($request, 'crm.assign');
            $this->ensureActiveStaff($unit, (int) $assignedTo);
        }

        DB::transaction(function () use ($unit, $request, $validated) {
            $lead = $unit->crmLeads()->create([
                ...$validated,
                'created_by' => $request->user()->id,
                'stage' => CrmLead::STAGE_NEW,
            ]);

            CrmLeadStageHistory::create([
                'unit_id' => $unit->id,
                'crm_lead_id' => $lead->id,
                'changed_by' => $request->user()->id,
                'from_stage' => null,
                'to_stage' => CrmLead::STAGE_NEW,
                'changed_at' => now()->utc(),
            ]);
        });

        return back()->with('success', 'CRM lead created successfully.');
    }

    public function update(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.update');

        $crmLead = $this->findLead($activeUnit, $lead);

        abort_if(
            $crmLead->stage === CrmLead::STAGE_CONVERTED,
            422,
            'Converted leads cannot be edited.'
        );

        if ($request->exists('assigned_to')) {
            $this->authorizePermission($request, 'crm.assign');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:100'],
            'source_details' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'crm_campaign_id' => [
                'nullable',
                'integer',
                Rule::exists('crm_campaigns', 'id')->where(
                    fn ($query) => $query->where('unit_id', $activeUnit->id)
                ),
            ],
            'assigned_to' => ['sometimes', 'nullable', 'integer'],
        ]);

        if (array_key_exists('assigned_to', $validated)) {
            $this->ensureActiveStaff(
                $activeUnit,
                $validated['assigned_to'] === null
                    ? null
                    : (int) $validated['assigned_to']
            );
        }

        $crmLead->update($validated);

        return back()->with('success', 'CRM lead updated successfully.');
    }

    public function destroy(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.delete');

        DB::transaction(function () use ($activeUnit, $lead) {
            $crmLead = $activeUnit->crmLeads()
                ->whereKey($lead)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $crmLead->stage === CrmLead::STAGE_CONVERTED,
                422,
                'Converted leads cannot be deleted.'
            );

            $crmLead->delete();
        });

        return back()->with('success', 'CRM lead deleted successfully. Its history has been preserved.');
    }

    public function updateStage(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.update');

        $crmLead = $this->findLead($activeUnit, $lead);

        abort_if(
            in_array($crmLead->stage, [
                CrmLead::STAGE_CONVERTED,
                CrmLead::STAGE_LOST,
            ], true),
            422,
            'This lead cannot be moved from its current stage.'
        );

        $validated = $request->validate([
            'stage' => ['required', 'in:new_lead,contacted,interested,appointment_booked,lost'],
            'lost_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['stage'] === CrmLead::STAGE_LOST &&
            empty($validated['lost_reason'])) {
            throw ValidationException::withMessages([
                'lost_reason' => 'Please provide a reason for marking this lead as lost.',
            ]);
        }

        DB::transaction(function () use ($crmLead, $validated, $request, $activeUnit) {
            $lockedLead = $activeUnit->crmLeads()
                ->whereKey($crmLead->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLead->stage !== $validated['stage']) {
                CrmLeadStageHistory::create([
                    'unit_id' => $activeUnit->id,
                    'crm_lead_id' => $lockedLead->id,
                    'changed_by' => $request->user()->id,
                    'from_stage' => $lockedLead->stage,
                    'to_stage' => $validated['stage'],
                    'changed_at' => now()->utc(),
                ]);

                $lockedLead->stage = $validated['stage'];
                $lockedLead->lost_reason = $validated['lost_reason'] ?? null;

                if ($validated['stage'] === CrmLead::STAGE_CONTACTED) {
                    $lockedLead->last_contacted_at = now()->utc();
                }

                $lockedLead->save();
            }
        });

        return back()->with('success', 'Lead stage updated.');
    }

    public function assign(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.assign');

        $crmLead = $this->findLead($activeUnit, $lead);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer'],
        ]);

        $assignedTo = $validated['assigned_to'] ?? null;

        $this->ensureActiveStaff(
            $activeUnit,
            $assignedTo === null ? null : (int) $assignedTo
        );

        $crmLead->update(['assigned_to' => $assignedTo]);

        return back()->with('success', 'Lead assignment updated.');
    }

    public function storeActivity(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.manage_activities');

        $crmLead = $this->findLead($activeUnit, $lead);

        $validated = $request->validate([
            'activity_type' => ['required', 'in:call,email,meeting,follow_up,note'],
            'subject' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['nullable', 'date'],
            'completed' => ['sometimes', 'boolean'],
        ]);

        CrmLeadActivity::create([
            'unit_id' => $activeUnit->id,
            'crm_lead_id' => $crmLead->id,
            'created_by' => $request->user()->id,
            'activity_type' => $validated['activity_type'],
            'subject' => $validated['subject'] ?? null,
            'description' => $validated['description'] ?? null,
            'due_at' => $validated['due_at'] ?? null,
            'completed_at' => ! empty($validated['completed']) ? now()->utc() : null,
        ]);

        return back()->with('success', 'CRM activity recorded.');
    }

    public function storeTag(Request $request, int $unit)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.manage_tags');

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('crm_tags', 'name')->where(
                    fn ($query) => $query->where('unit_id', $activeUnit->id)
                ),
            ],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $activeUnit->crmTags()->create([
            'created_by' => $request->user()->id,
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#d4af72',
        ]);

        return back()->with('success', 'CRM tag created.');
    }

    public function updateTag(Request $request, int $unit, int $tag)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.manage_tags');

        $crmTag = $activeUnit->crmTags()->whereKey($tag)->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('crm_tags', 'name')
                    ->where(fn ($query) => $query->where('unit_id', $activeUnit->id))
                    ->ignore($crmTag->id),
            ],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $crmTag->update([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? $crmTag->color,
        ]);

        return back()->with('success', 'CRM tag updated.');
    }

    public function destroyTag(Request $request, int $unit, int $tag)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.manage_tags');

        $crmTag = $activeUnit->crmTags()->whereKey($tag)->firstOrFail();
        $crmTag->delete();

        return back()->with('success', 'CRM tag deleted.');
    }

    public function syncTags(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.manage_tags');

        $crmLead = $this->findLead($activeUnit, $lead);

        $validated = $request->validate([
            'tag_ids' => ['present', 'array'],
            'tag_ids.*' => ['integer', 'distinct'],
        ]);

        $tagIds = $validated['tag_ids'];

        $validCount = $activeUnit->crmTags()
            ->whereIn('id', $tagIds)
            ->count();

        if ($validCount !== count($tagIds)) {
            throw ValidationException::withMessages([
                'tag_ids' => 'One or more selected tags do not belong to this clinic.',
            ]);
        }

        $sync = [];

        foreach ($tagIds as $tagId) {
            $sync[$tagId] = ['unit_id' => $activeUnit->id];
        }

        $crmLead->tags()->sync($sync);

        return back()->with('success', 'Lead tags updated.');
    }

    public function convert(Request $request, int $unit, int $lead)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizePermission($request, 'crm.convert');

        $validated = $request->validate([
            'create_patient' => ['required', 'boolean'],
            'patient_id' => ['nullable', 'integer'],
        ]);

        $patientId = DB::transaction(function () use (
            $activeUnit,
            $lead,
            $validated,
            $request
        ) {
            $crmLead = $activeUnit->crmLeads()
                ->whereKey($lead)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($crmLead->stage, [
                CrmLead::STAGE_CONVERTED,
                CrmLead::STAGE_LOST,
            ], true)) {
                throw ValidationException::withMessages([
                    'lead' => 'Lost or already converted leads cannot be converted.',
                ]);
            }

            if ($validated['create_patient']) {
                $duplicateQuery = $activeUnit->patients()
                    ->wherePivot('status', 'active');

                $hasContact = false;

                if (! empty($crmLead->email) || ! empty($crmLead->phone)) {
                    $duplicateQuery->where(function ($contactQuery) use ($crmLead) {
                        if (! empty($crmLead->email)) {
                            $contactQuery->where('patients.email', $crmLead->email);
                        }

                        if (! empty($crmLead->phone)) {
                            $contactQuery->orWhere('patients.phone', $crmLead->phone);
                        }
                    });

                    $hasContact = true;
                }

                if ($hasContact && $duplicateQuery->exists()) {
                    throw ValidationException::withMessages([
                        'patient' => 'A matching patient already exists in this clinic. Select that patient instead of creating a duplicate.',
                    ]);
                }

                $patient = new Patient([
                    'first_name' => $crmLead->first_name,
                    'last_name' => $crmLead->last_name,
                    'email' => $crmLead->email,
                    'phone' => $crmLead->phone,
                ]);

                $patient->network_id = $activeUnit->network_id;
                $patient->owner_unit_id = $activeUnit->network_id
                    ? null
                    : $activeUnit->id;
                $patient->status = 'active';
                $patient->save();

                $activeUnit->patients()->attach($patient->id, [
                    'status' => 'active',
                ]);

                PatientAuditEvent::create([
                    'unit_id' => $activeUnit->id,
                    'patient_id' => $patient->id,
                    'recorded_by' => $request->user()->id,
                    'action' => 'created',
                    'changed_fields' => [
                        'first_name',
                        'last_name',
                        'email',
                        'phone',
                    ],
                    'occurred_at' => now()->utc(),
                ]);

                $patientId = $patient->id;
            } else {
                if (empty($validated['patient_id'])) {
                    throw ValidationException::withMessages([
                        'patient_id' => 'Select an existing patient.',
                    ]);
                }

                $patient = $activeUnit->patients()
                    ->wherePivot('status', 'active')
                    ->where('patients.id', $validated['patient_id'])
                    ->first();

                if (! $patient) {
                    throw ValidationException::withMessages([
                        'patient_id' => 'The selected patient is not active in this clinic.',
                    ]);
                }

                $patientId = $patient->id;
            }

            $previousStage = $crmLead->stage;

            $crmLead->update([
                'converted_patient_id' => $patientId,
                'stage' => CrmLead::STAGE_CONVERTED,
                'converted_at' => now()->utc(),
            ]);

            CrmLeadStageHistory::create([
                'unit_id' => $activeUnit->id,
                'crm_lead_id' => $crmLead->id,
                'changed_by' => $request->user()->id,
                'from_stage' => $previousStage,
                'to_stage' => CrmLead::STAGE_CONVERTED,
                'changed_at' => now()->utc(),
            ]);

            return $patientId;
        });

        return redirect()
            ->route('clinic.patients.show', [
                'unit' => $activeUnit->id,
                'patient' => $patientId,
            ])
            ->with('success', 'Lead converted to patient successfully.');
    }
}
