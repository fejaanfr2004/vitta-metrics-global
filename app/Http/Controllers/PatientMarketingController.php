<?php

namespace App\Http\Controllers;

use App\Models\CrmCampaign;
use App\Models\Unit;
use App\Services\PatientMarketingAudience;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PatientMarketingController extends Controller
{
    public function __construct(
        private PatientMarketingAudience $audience
    ) {
    }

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
            'You cannot view patient marketing.'
        );
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()->can('crm.manage_campaigns'),
            403,
            'You cannot manage marketing campaigns.'
        );
    }

    public function index(Request $request, int $unit)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeView($request);

        $timezone = $unit->timezone ?: 'UTC';
        $today = Carbon::now($timezone)->startOfDay();

        $birthdays = $this->audience
            ->upcomingBirthdays($unit, $today, 30)
            ->get([
                'patients.id',
                'patients.first_name',
                'patients.last_name',
                'patients.date_of_birth',
                'patients.email',
                'patients.phone',
            ])
            ->map(function ($patient) use ($today, $timezone) {
                $dob = $patient->date_of_birth;

                $nextBirthday = Carbon::create(
                    $today->year,
                    $dob->month,
                    $dob->day,
                    0,
                    0,
                    0,
                    $timezone
                );

                if ($nextBirthday->lt($today)) {
                    $nextBirthday->addYear();
                }

                return [
                    'id' => $patient->id,
                    'first_name' => $patient->first_name,
                    'last_name' => $patient->last_name,
                    'email' => $patient->email,
                    'phone' => $patient->phone,
                    'date_of_birth' => $dob->format('Y-m-d'),
                    'next_birthday' => $nextBirthday->toDateString(),
                    'days_until' => (int) $today->diffInDays($nextBirthday),
                ];
            })
            ->sortBy('days_until')
            ->values();

        $campaigns = $unit->crmCampaigns()
            ->with('creator:id,name')
            ->withCount('recipients')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->through(fn (CrmCampaign $campaign) => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'audience' => $campaign->audience,
                'channel' => $campaign->channel,
                'subject' => $campaign->subject,
                'status' => $campaign->status,
                'recipient_count' => $campaign->recipients_count,
                'created_by' => $campaign->creator?->name,
                'created_at' => $campaign->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Clinic/CRM/Campaigns', [
            'unit' => $unit->only(['id', 'name']),
            'birthdays' => $birthdays,
            'campaigns' => $campaigns,
            'canManageCampaigns' => $request->user()->can('crm.manage_campaigns'),
        ]);
    }

    public function store(Request $request, int $unit)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManage($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'audience' => [
                'required',
                Rule::in([
                    'upcoming_birthdays',
                    'all_marketing_opted_in',
                ]),
            ],
            'channel' => [
                'required',
                Rule::in(['email', 'sms', 'whatsapp']),
            ],
            'subject' => [
                Rule::requiredIf($request->input('channel') === 'email'),
                'nullable',
                'string',
                'max:190',
            ],
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $timezone = $unit->timezone ?: 'UTC';
        $today = Carbon::now($timezone)->startOfDay();

        if ($validated['audience'] === 'upcoming_birthdays') {
            $patientQuery = $this->audience->upcomingBirthdays(
                $unit,
                $today,
                30,
                $validated['channel']
            );
        } else {
            $patientQuery = $this->audience->eligiblePatients(
                $unit,
                $validated['channel']
            );
        }

        $patients = $patientQuery->get(['patients.id']);

        if ($patients->isEmpty()) {
            throw ValidationException::withMessages([
                'audience' => 'No patients with current marketing consent and valid contact details match this campaign.',
            ]);
        }

        DB::transaction(function () use ($unit, $request, $validated, $patients) {
            $campaign = $unit->crmCampaigns()->create([
                'created_by' => $request->user()->id,
                'name' => $validated['name'],
                'audience' => $validated['audience'],
                'channel' => $validated['channel'],
                'subject' => $validated['subject'] ?? null,
                'message' => $validated['message'],
                'status' => 'draft',
            ]);

            $campaign->recipients()->createMany(
                $patients->map(fn ($patient) => [
                    'unit_id' => $unit->id,
                    'patient_id' => $patient->id,
                    'delivery_status' => 'pending',
                ])->all()
            );
        });

        return back()->with(
            'success',
            'Campaign draft created with consent-eligible recipients. No messages have been sent.'
        );
    }
}
