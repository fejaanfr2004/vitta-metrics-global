<?php

namespace App\Http\Controllers;

use App\Models\Network;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class NetworkController extends Controller
{
    // Display all registered healthcare networks.
    // Display and filter registered healthcare networks.
public function index(Request $request)
{
    // Validate search and filter inputs.
    $validated = $request->validate([
        'search' => ['nullable', 'string', 'max:150'],
        'status' => ['nullable', 'in:active,suspended'],
    ]);

    // Start retrieving network records.
    $query = Network::query()
        ->withCount('units');

    // Search by network name or slug.
    if (! empty($validated['search'])) {

        $search = $validated['search'];

        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%");
        });
    }

    // Filter by network status.
    if (! empty($validated['status'])) {
        $query->where('status', $validated['status']);
    }

    // Retrieve results and preserve filters during pagination.
    $networks = $query
        ->latest()
        ->paginate(10)
        ->withQueryString();

    // Send results and current filters to Vue.
    return Inertia::render('Networks/Index', [
        'networks' => $networks,

        'filters' => [
            'search' => $validated['search'] ?? '',
            'status' => $validated['status'] ?? '',
        ],
    ]);
}    // Display the network registration form.
    public function create()
    {
        return Inertia::render('Networks/Create');
    }

    // Save a new healthcare network.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        // Generate a URL-friendly slug.
        $baseSlug = Str::slug($validated['name']);

        if ($baseSlug === '') {
            $baseSlug = 'network';
        }

        // Ensure the slug is unique.
        $slug = $baseSlug;
        $counter = 2;

        while (Network::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        // Save the network in MySQL.
        Network::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'status' => 'active',
        ]);

        return redirect()
            ->route('networks.index')
            ->with('success', 'Network created successfully.');
    }

    // Display individual network details.
    public function show(Network $network)
    {
        $network->load('units');

        return Inertia::render('Networks/Show', [
            'network' => $network,
        ]);
    }

    // Display the network editing form.
    public function edit(Network $network)
    {
        return Inertia::render('Networks/Edit', [
            'network' => $network,
        ]);
    }
    // Update an existing healthcare network.
public function update(Request $request, Network $network)
{
    // Validate submitted information.
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'status' => ['required', 'in:active,suspended'],
    ]);

    // Generate a URL-friendly slug.
    $baseSlug = Str::slug($validated['name']);

    if ($baseSlug === '') {
        $baseSlug = 'network';
    }

    // Ensure the slug is unique, excluding this network.
    $slug = $baseSlug;
    $counter = 2;

    while (
        Network::where('slug', $slug)
            ->where('id', '!=', $network->id)
            ->exists()
    ) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    // Update the existing database record.
    $network->update([
        'name' => $validated['name'],
        'slug' => $slug,
        'status' => $validated['status'],
    ]);

    return redirect()
        ->route('networks.show', $network->id)
        ->with('success', 'Network updated successfully.');
}
}
