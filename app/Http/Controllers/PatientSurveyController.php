<?php

namespace App\Http\Controllers;

use App\Models\PatientSurveyInvitation;
use App\Models\PatientSurveyResponse;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PatientSurveyController extends Controller
{
    private function activeUnit(Request $request): Unit
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit instanceof Unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function findInvitation(string $token): PatientSurveyInvitation
    {
        abort_unless(
            preg_match('/^[a-f0-9]{64}$/', $token) === 1,
            404
        );

        return PatientSurveyInvitation::query()
            ->with(['patient:id,first_name,last_name', 'unit:id,name'])
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();
    }

    /**
     * Clinic survey dashboard and NPS calculations.
     */
    public function index(Request $request, int $unit)
    {
        $unit = $this->activeUnit($request);

        abort_unless(
            $request->user()->can('crm.view'),
            403,
            'You cannot view patient survey reports.'
        );

        $unit->patientSurveyInvitations()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now('UTC'))
            ->update(['status' => 'expired']);

        $responses = $unit->patientSurveyResponses();

        $total = (clone $responses)->count();

        $promoters = (clone $responses)
            ->where('nps_score', '>=', 9)
            ->count();

        $passives = (clone $responses)
            ->whereBetween('nps_score', [7, 8])
            ->count();

        $detractors = (clone $responses)
            ->where('nps_score', '<=', 6)
            ->count();

        $averageSatisfaction = (clone $responses)
            ->avg('satisfaction_score');

        $nps = $total > 0
            ? (int) round((($promoters - $detractors) / $total) * 100)
            : null;

        $invitations = $unit->patientSurveyInvitations()
            ->with([
                'patient:id,first_name,last_name',
                'response',
            ])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (PatientSurveyInvitation $invitation) => [
                'id' => $invitation->id,
                'patient_name' => trim(
                    ($invitation->patient?->first_name ?? '')
                    . ' '
                    . ($invitation->patient?->last_name ?? '')
                ),
                'status' => $invitation->status,
                'created_at' => $invitation->created_at?->toIso8601String(),
                'expires_at' => $invitation->expires_at?->toIso8601String(),
                'survey_url' => route('patient-feedback.show', [
                    'token' => $invitation->token,
                ]),
                'response' => $invitation->response ? [
                    'nps_score' => $invitation->response->nps_score,
                    'satisfaction_score' => $invitation->response->satisfaction_score,
                    'submitted_at' => $invitation->response->submitted_at?->toIso8601String(),
                ] : null,
            ]);

        return Inertia::render('Clinic/CRM/Surveys', [
            'unit' => $unit->only(['id', 'name']),
            'metrics' => [
                'total_responses' => $total,
                'promoters' => $promoters,
                'passives' => $passives,
                'detractors' => $detractors,
                'nps' => $nps,
                'average_satisfaction' => $averageSatisfaction !== null
                    ? round((float) $averageSatisfaction, 1)
                    : null,
            ],
            'invitations' => $invitations,
        ]);
    }

    /**
     * Public patient-facing survey page.
     * The unguessable token is the patient's access credential.
     */
    public function show(string $token)
    {
        $invitation = $this->findInvitation($token);

        if (
            $invitation->status === 'pending'
            && $invitation->expires_at->isPast()
        ) {
            $invitation->update(['status' => 'expired']);
            $invitation->refresh();
        }

        return Inertia::render('PatientFeedback/Show', [
            'clinicName' => $invitation->unit->name,
            'patientFirstName' => $invitation->patient->first_name,
            'status' => $invitation->status,
            'expiresAt' => $invitation->expires_at->toIso8601String(),
        ]);
    }

    /**
     * Store one NPS and satisfaction response for the invitation.
     */
    public function submit(Request $request, string $token)
    {
        $invitation = $this->findInvitation($token);

        $validated = $request->validate([
            'nps_score' => ['required', 'integer', 'between:0,10'],
            'satisfaction_score' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $expired = DB::transaction(function () use (
            $token,
            $validated
        ) {
            $lockedInvitation = PatientSurveyInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== 'pending') {
                abort(410, 'This feedback invitation has already been used or has expired.');
            }

            if ($lockedInvitation->expires_at->isPast()) {
                $lockedInvitation->update(['status' => 'expired']);
                return true;
            }

            PatientSurveyResponse::create([
                'unit_id' => $lockedInvitation->unit_id,
                'invitation_id' => $lockedInvitation->id,
                'patient_id' => $lockedInvitation->patient_id,
                'nps_score' => $validated['nps_score'],
                'satisfaction_score' => $validated['satisfaction_score'],
                'feedback' => $validated['feedback'] ?? null,
                'submitted_at' => now('UTC'),
            ]);

            $lockedInvitation->update([
                'status' => 'responded',
                'responded_at' => now('UTC'),
            ]);

            return false;
        });

        if ($expired) {
            abort(410, 'This feedback invitation has expired.');
        }

        return redirect()
            ->route('patient-feedback.show', ['token' => $token])
            ->with('success', 'Thank you for sharing your feedback.');
    }
}
