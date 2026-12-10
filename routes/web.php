<?php
use App\Support\UserDashboardRedirector;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\UnitController;
use App\Http\Middleware\EnsurePlatformAdministrator;
use App\Http\Middleware\SetActiveTenant;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {

    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->to(
        UserDashboardRedirector::destinationFor(auth()->user())
    );

});

// Platform Administrator routes.
Route::middleware([
    'auth',
    EnsurePlatformAdministrator::class,
])->group(function () {

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Network Management.
    Route::get('/networks', [NetworkController::class, 'index'])
        ->name('networks.index');

    Route::get('/networks/create', [NetworkController::class, 'create'])
        ->name('networks.create');

    Route::post('/networks', [NetworkController::class, 'store'])
        ->name('networks.store');

    Route::get('/networks/{network}/edit', [NetworkController::class, 'edit'])
        ->name('networks.edit');

    Route::put('/networks/{network}', [NetworkController::class, 'update'])
        ->name('networks.update');

    Route::get('/networks/{network}', [NetworkController::class, 'show'])
        ->name('networks.show');

    // Clinic Management.
    Route::get('/networks/{network}/units/create', [UnitController::class, 'create'])
        ->name('networks.units.create');

    Route::post('/networks/{network}/units', [UnitController::class, 'store'])
        ->name('networks.units.store');

    Route::get('/networks/{network}/units/{unit}/edit', [UnitController::class, 'edit'])
        ->name('networks.units.edit');

    Route::put('/networks/{network}/units/{unit}', [UnitController::class, 'update'])
        ->name('networks.units.update');

    Route::get('/networks/{network}/units/{unit}', [UnitController::class, 'show'])
        ->name('networks.units.show');
});

// Separate clinic operational routes.
// These must NOT use EnsurePlatformAdministrator.
Route::middleware([
    'auth',
    SetActiveTenant::class,
])->prefix('clinic')->name('clinic.')->group(function () {

    Route::get('/{unit}/dashboard', [UnitController::class, 'dashboard'])
        ->name('dashboard');

});
