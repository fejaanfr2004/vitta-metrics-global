<?php

namespace App\Services;

use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PatientMarketingAudience
{
    /**
     * Active clinic patients whose latest marketing consent is granted.
     */
    public function eligiblePatients(
        Unit $unit,
        ?string $channel = null
    ): BelongsToMany {
        $query = $unit->patients()
            ->wherePivot('status', 'active')
            ->whereExists(function ($consents) use ($unit) {
                $consents->selectRaw('1')
                    ->from('patient_consent_events as marketing_consent')
                    ->whereColumn('marketing_consent.patient_id', 'patients.id')
                    ->where('marketing_consent.unit_id', $unit->id)
                    ->where('marketing_consent.consent_type', 'marketing')
                    ->where('marketing_consent.action', 'granted')
                    ->whereNotExists(function ($newer) {
                        $newer->selectRaw('1')
                            ->from('patient_consent_events as newer_consent')
                            ->whereColumn(
                                'newer_consent.unit_id',
                                'marketing_consent.unit_id'
                            )
                            ->whereColumn(
                                'newer_consent.patient_id',
                                'marketing_consent.patient_id'
                            )
                            ->whereColumn(
                                'newer_consent.consent_type',
                                'marketing_consent.consent_type'
                            )
                            ->where(function ($comparison) {
                                $comparison->whereColumn(
                                    'newer_consent.occurred_at',
                                    '>',
                                    'marketing_consent.occurred_at'
                                )->orWhere(function ($tie) {
                                    $tie->whereColumn(
                                        'newer_consent.occurred_at',
                                        '=',
                                        'marketing_consent.occurred_at'
                                    )->whereColumn(
                                        'newer_consent.id',
                                        '>',
                                        'marketing_consent.id'
                                    );
                                });
                            });
                    });
            });

        if ($channel === 'email') {
            $query->whereNotNull('patients.email')
                ->where('patients.email', '!=', '');
        }

        if (in_array($channel, ['sms', 'whatsapp'], true)) {
            $query->whereNotNull('patients.phone')
                ->where('patients.phone', '!=', '');
        }

        return $query;
    }

    /**
     * Marketing-consented patients with birthdays in the requested window.
     * Uses month/day conditions so it works across year boundaries.
     */
    public function upcomingBirthdays(
        Unit $unit,
        Carbon $start,
        int $daysAhead = 30,
        ?string $channel = null
    ): BelongsToMany {
        $dates = [];

        for ($day = 0; $day <= $daysAhead; $day++) {
            $dates[] = $start->copy()->addDays($day);
        }

        return $this->eligiblePatients($unit, $channel)
            ->whereNotNull('patients.date_of_birth')
            ->where(function ($birthdays) use ($dates) {
                foreach ($dates as $date) {
                    $birthdays->orWhere(function ($day) use ($date) {
                        $day->whereMonth('patients.date_of_birth', $date->month)
                            ->whereDay('patients.date_of_birth', $date->day);
                    });
                }
            });
    }
}
