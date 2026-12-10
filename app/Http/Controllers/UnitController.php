<?php

namespace App\Http\Controllers;

use App\Models\Network;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UnitController extends Controller
{
    // Display the clinic registration form.
    public function create(Network $network)
    {
        return Inertia::render('Units/Create', [
            'network' => $network,
        ]);
    }

    // Register a new clinic under the selected network.
    public function store(Request $request, Network $network)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $baseSlug = Str::slug($validated['name']);

        if ($baseSlug === '') {
            $baseSlug = 'clinic';
        }

        // Ensure the slug is unique across all clinics.
        $slug = $baseSlug;
        $counter = 2;

        while (Unit::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        // Create the clinic under the selected network.
        $network->units()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'status' => 'active',
        ]);

        return redirect()
            ->route('networks.show', $network->id)
            ->with('success', 'Clinic registered successfully.');
    }

    // Display individual clinic details.
    public function show(Network $network, int $unit)
    {
        $clinic = $network->units()->findOrFail($unit);

        return Inertia::render('Units/Show', [
            'network' => $network,
            'unit' => $clinic,
        ]);
    }

    // Display the clinic editing form.
    public function edit(Network $network, int $unit)
    {
        $clinic = $network->units()->findOrFail($unit);

        return Inertia::render('Units/Edit', [
            'network' => $network,
            'unit' => $clinic,
        ]);
    }

    // Update an existing clinic.
    public function update(Request $request, Network $network, int $unit)
    {
        // Find the clinic only within the selected network.
        $clinic = $network->units()->findOrFail($unit);

        // Validate submitted information.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', 'in:active,suspended'],
        ]);

        // Generate a URL-friendly clinic slug.
        $baseSlug = Str::slug($validated['name']);

        if ($baseSlug === '') {
            $baseSlug = 'clinic';
        }

        // Ensure slug uniqueness, excluding the current clinic.
        $slug = $baseSlug;
        $counter = 2;

        while (
            Unit::where('slug', $slug)
                ->where('id', '!=', $clinic->id)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        // Update the existing clinic record.
        $clinic->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('networks.units.show', [
                'network' => $network->id,
                'unit' => $clinic->id,
            ])
            ->with('success', 'Clinic updated successfully.');
    }
    // Display the authenticated user's clinic dashboard.
    public function dashboard(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic context not found.');

        abort_unless(
            $request->user()->can('dashboard.view'),
            403,
            'You do not have permission to access this dashboard.'
        );

        $canViewPatients = $request->user()->can('patients.view');

        $patientStats = [
            'active' => 0,
            'new_this_month' => 0,
        ];

        if ($canViewPatients) {
            $activePatients = $unit->patients()
                ->wherePivot('status', 'active');

            $patientStats['active'] = (clone $activePatients)->count();

            $patientStats['new_this_month'] = (clone $activePatients)
                ->wherePivot('created_at', '>=', now()->startOfMonth())
                ->wherePivot('created_at', '<=', now()->endOfMonth())
                ->count();
        }

        return Inertia::render('Clinic/Dashboard', [
            'unit' => $unit->only([
                'id',
                'name',
                'slug',
                'status',
                'network_id',
            ]),
            'network' => $unit->network?->only([
                'id',
                'name',
                'status',
            ]),
            'canViewPatients' => $canViewPatients,
            'patientStats' => $patientStats,
        ]);
    }
}
