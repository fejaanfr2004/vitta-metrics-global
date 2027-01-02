<?php
use App\Support\UserDashboardRedirector;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\UnitController;
use App\Http\Middleware\EnsurePlatformAdministrator;
use App\Http\Middleware\SetActiveTenant;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientConsentController;
use App\Http\Controllers\PatientAuditController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CrmLeadController;
use App\Http\Controllers\PatientRecallController;
use App\Http\Controllers\PatientMarketingController;
use App\Http\Controllers\PatientSurveyController;
use App\Http\Controllers\MarketingPerformanceController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\CashFlowStatementController;
use App\Http\Controllers\FinanceCategoryController;
use App\Http\Controllers\FinancialEntryController;
use App\Http\Controllers\FinancialPaymentController;
use App\Http\Controllers\FinancialPositionController;
use App\Http\Controllers\ProfitAndLossController;
use App\Http\Controllers\DailyCashClosingController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\BankStatementController;
Route::get('/', function () {

    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->to(
        UserDashboardRedirector::destinationFor(auth()->user())
    );

});

// Public patient feedback links. Access is protected by a random, expiring token.
Route::get('/patient-feedback/{token}', [PatientSurveyController::class, 'show'])
    ->name('patient-feedback.show');

Route::post('/patient-feedback/{token}', [PatientSurveyController::class, 'submit'])
    ->name('patient-feedback.submit');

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

    Route::get('/{unit}/crm/marketing/performance', [MarketingPerformanceController::class, 'index'])
        ->name('crm.marketing.performance');

    Route::post('/{unit}/crm/marketing/performance/expenses', [MarketingPerformanceController::class, 'storeExpense'])
        ->name('crm.marketing.expenses.store');

    Route::post('/{unit}/crm/marketing/performance/revenues', [MarketingPerformanceController::class, 'storeRevenue'])
        ->name('crm.marketing.revenues.store');

    Route::get('/{unit}/finance', [FinanceController::class, 'index'])
        ->name('finance.index');

    Route::get('/{unit}/finance/profit-and-loss', [ProfitAndLossController::class, 'index'])
        ->name('finance.profit-and-loss.index');

    Route::get('/{unit}/finance/cash-flow', [CashFlowController::class, 'index'])
        ->name('finance.cash-flow.index');

    Route::get('/{unit}/finance/cash-flow-statement', [CashFlowStatementController::class, 'index'])
        ->name('finance.cash-flow-statement.index');

    Route::get('/{unit}/finance/daily-cash-closing', [DailyCashClosingController::class, 'index'])
        ->name('finance.daily-cash-closing.index');

    Route::post('/{unit}/finance/daily-cash-closing', [DailyCashClosingController::class, 'store'])
        ->name('finance.daily-cash-closing.store');

    Route::get('/{unit}/finance/bank-accounts', [BankAccountController::class, 'index'])
        ->name('finance.bank-accounts.index');

    Route::post('/{unit}/finance/bank-accounts', [BankAccountController::class, 'store'])
        ->name('finance.bank-accounts.store');

    Route::put('/{unit}/finance/bank-accounts/{account}', [BankAccountController::class, 'update'])
        ->name('finance.bank-accounts.update');

    Route::patch('/{unit}/finance/bank-accounts/{account}/status', [BankAccountController::class, 'updateStatus'])
        ->name('finance.bank-accounts.status');

    Route::get('/{unit}/finance/bank-accounts/{account}/statements', [BankStatementController::class, 'index'])
        ->name('finance.bank-statements.index');

    Route::post('/{unit}/finance/bank-accounts/{account}/statements', [BankStatementController::class, 'store'])
        ->name('finance.bank-statements.store');

    Route::post('/{unit}/finance/bank-accounts/{account}/statements/{transaction}/match', [BankStatementController::class, 'confirmMatch'])
        ->name('finance.bank-statements.match');

    Route::delete('/{unit}/finance/bank-accounts/{account}/statements/{transaction}/match', [BankStatementController::class, 'undoMatch'])
        ->name('finance.bank-statements.unmatch');

    Route::get('/{unit}/finance/entries', [FinancialEntryController::class, 'index'])
        ->name('finance.entries.index');

    Route::get('/{unit}/finance/receivables-payables', [FinancialPositionController::class, 'index'])
        ->name('finance.receivables-payables.index');

    Route::get('/{unit}/finance/entries/create', [FinancialEntryController::class, 'create'])
        ->name('finance.entries.create');

    Route::post('/{unit}/finance/entries', [FinancialEntryController::class, 'store'])
        ->name('finance.entries.store');

    Route::get('/{unit}/finance/entries/{entry}', [FinancialPaymentController::class, 'show'])
        ->name('finance.entries.show');

    Route::post('/{unit}/finance/entries/{entry}/payments', [FinancialPaymentController::class, 'store'])
        ->name('finance.entries.payments.store');

    Route::put('/{unit}/finance/entries/{entry}/payments/{payment}', [FinancialPaymentController::class, 'update'])
        ->name('finance.entries.payments.update');

    Route::get('/{unit}/finance/categories', [FinanceCategoryController::class, 'index'])
        ->name('finance.categories.index');

    Route::post('/{unit}/finance/categories', [FinanceCategoryController::class, 'store'])
        ->name('finance.categories.store');

    Route::put('/{unit}/finance/categories/{category}', [FinanceCategoryController::class, 'update'])
        ->name('finance.categories.update');

    Route::patch('/{unit}/finance/categories/{category}/status', [FinanceCategoryController::class, 'updateStatus'])
        ->name('finance.categories.status');

    Route::get('/{unit}/dashboard', [UnitController::class, 'dashboard'])
        ->name('dashboard');

    // Clinic Staff Management
    Route::get('/{unit}/staff', [StaffController::class, 'index'])
        ->name('staff.index');

    Route::get('/{unit}/staff/create', [StaffController::class, 'create'])
        ->name('staff.create');

    Route::post('/{unit}/staff', [StaffController::class, 'store'])
        ->name('staff.store');

    Route::get('/{unit}/staff/{staff}/edit', [StaffController::class, 'edit'])
        ->name('staff.edit');

    Route::put('/{unit}/staff/{staff}', [StaffController::class, 'update'])
        ->name('staff.update');

    Route::patch('/{unit}/staff/{staff}/status', [StaffController::class, 'updateStatus'])
        ->name('staff.status');

    Route::get('/{unit}/staff/{staff}', [StaffController::class, 'show'])
        ->name('staff.show');

    // Patient CRM
    Route::get('/{unit}/crm', [CrmLeadController::class, 'index'])
        ->name('crm.index');

    Route::get('/{unit}/crm/recall', [PatientRecallController::class, 'index'])
        ->name('crm.recall.index');

    Route::post(
        '/{unit}/crm/recall/{patient}/outreach',
        [PatientRecallController::class, 'store']
    )->name('crm.recall.outreach.store');

    Route::get(
        '/{unit}/crm/marketing',
        [PatientMarketingController::class, 'index']
    )->name('crm.marketing.index');

    Route::post(
        '/{unit}/crm/marketing/campaigns',
        [PatientMarketingController::class, 'store']
    )->name('crm.marketing.campaigns.store');

    Route::get(
        '/{unit}/crm/surveys',
        [PatientSurveyController::class, 'index']
    )->name('crm.surveys.index');

    Route::post('/{unit}/crm/leads', [CrmLeadController::class, 'store'])
        ->name('crm.leads.store');

    Route::put('/{unit}/crm/leads/{lead}', [CrmLeadController::class, 'update'])
        ->name('crm.leads.update');

    Route::delete('/{unit}/crm/leads/{lead}', [CrmLeadController::class, 'destroy'])
        ->name('crm.leads.destroy');

    Route::patch('/{unit}/crm/leads/{lead}/stage', [CrmLeadController::class, 'updateStage'])
        ->name('crm.leads.stage');

    Route::patch('/{unit}/crm/leads/{lead}/assign', [CrmLeadController::class, 'assign'])
        ->name('crm.leads.assign');

    Route::post('/{unit}/crm/leads/{lead}/activities', [CrmLeadController::class, 'storeActivity'])
        ->name('crm.leads.activities.store');

    Route::post('/{unit}/crm/tags', [CrmLeadController::class, 'storeTag'])
        ->name('crm.tags.store');

    Route::patch('/{unit}/crm/tags/{tag}', [CrmLeadController::class, 'updateTag'])
        ->name('crm.tags.update');

    Route::delete('/{unit}/crm/tags/{tag}', [CrmLeadController::class, 'destroyTag'])
        ->name('crm.tags.destroy');

    Route::put('/{unit}/crm/leads/{lead}/tags', [CrmLeadController::class, 'syncTags'])
        ->name('crm.leads.tags.sync');

    Route::post('/{unit}/crm/leads/{lead}/convert', [CrmLeadController::class, 'convert'])
        ->name('crm.leads.convert');

// Appointment Management
    Route::get('/{unit}/appointments', [AppointmentController::class, 'index'])
        ->name('appointments.index');

    Route::get('/{unit}/appointments/create', [AppointmentController::class, 'create'])
        ->name('appointments.create');

    Route::post('/{unit}/appointments', [AppointmentController::class, 'store'])
        ->name('appointments.store');

    Route::patch('/{unit}/appointments/{appointment}/status',
        [AppointmentController::class, 'updateStatus']
    )->name('appointments.status');

    Route::get('/{unit}/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])
        ->name('appointments.edit');

    Route::put('/{unit}/appointments/{appointment}', [AppointmentController::class, 'update'])
        ->name('appointments.update');

    Route::get('/{unit}/appointments/{appointment}', [AppointmentController::class, 'show'])
        ->name('appointments.show');


// Patient Management
Route::get('/{unit}/patients', [PatientController::class, 'index'])
    ->name('patients.index');

Route::get('/{unit}/patients/create', [PatientController::class, 'create'])
    ->name('patients.create');

Route::post('/{unit}/patients', [PatientController::class, 'store'])
    ->name('patients.store');

Route::get('/{unit}/patients/{patient}/edit', [PatientController::class, 'edit'])
    ->name('patients.edit');

Route::put('/{unit}/patients/{patient}', [PatientController::class, 'update'])
    ->name('patients.update');

Route::get('/{unit}/patients/{patient}', [PatientController::class, 'show'])
    ->name('patients.show');

// Patient Audit History (read-only).
Route::get('/{unit}/patients/{patient}/audit-history',
    [PatientAuditController::class, 'index']
)->name('patient-audit.index');

// Patient Consent Management
Route::get('/{unit}/patients/{patient}/consents',
    [PatientConsentController::class, 'index']
)->name('patient-consents.index');

Route::post('/{unit}/patients/{patient}/consents',
    [PatientConsentController::class, 'store']
)->name('patient-consents.store');


// Medical Records
Route::get('/{unit}/patients/{patient}/medical-records',
    [MedicalRecordController::class, 'index']
)->name('medical-records.index');

Route::get('/{unit}/patients/{patient}/medical-records/create',
    [MedicalRecordController::class, 'create']
)->name('medical-records.create');

Route::post('/{unit}/patients/{patient}/medical-records',
    [MedicalRecordController::class, 'store']
)->name('medical-records.store');

Route::get('/{unit}/patients/{patient}/medical-records/{medicalRecord}/edit',
    [MedicalRecordController::class, 'edit']
)->name('medical-records.edit');

Route::put('/{unit}/patients/{patient}/medical-records/{medicalRecord}',
    [MedicalRecordController::class, 'update']
)->name('medical-records.update');

Route::get('/{unit}/patients/{patient}/medical-records/{medicalRecord}',
    [MedicalRecordController::class, 'show']
)->name('medical-records.show');
});
