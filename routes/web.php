<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevTools\MailpitGateController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TicketController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// The CRM has no public home page: send visitors to the dashboard
// (the 'auth' middleware there redirects guests to the login page).
Route::redirect('/', '/dashboard');

// Logged in but not approved yet: the only CRM page they can see.
Route::get('/pending', function () {
    return auth()->user()->isApproved() ? redirect()->route('dashboard') : view('auth.pending');
})->middleware(['auth', 'verified'])->name('pending');

// Profile pages: also open to users waiting for approval (they can delete their account).
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Everything else needs: logged in (auth) + email verified + approved by an admin.
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/charts', [DashboardController::class, 'charts'])->name('dashboard.charts');

    // The search box in the top bar: customers and tickets on one page.
    Route::get('/search', SearchController::class)->name('search');

    // 7 routes: index, create, store, show, edit, update, destroy
    Route::resource('customers', CustomerController::class);

    // Interactions are created on a customer's page (nested URL), but edited by
    // their own id ("shallow"): /customers/5/interactions  vs  /interactions/42/edit
    Route::get('interactions', [InteractionController::class, 'index'])->name('interactions.index');
    Route::resource('customers.interactions', InteractionController::class)
        ->only(['store', 'edit', 'update', 'destroy'])
        ->shallow();
    Route::patch('interactions/{interaction}/follow-up', [InteractionController::class, 'completeFollowUp'])
        ->name('interactions.follow-up');

    Route::resource('tickets', TicketController::class);
    Route::patch('tickets/{ticket}/quick', [TicketController::class, 'quickUpdate'])->name('tickets.quick-update');

    // AI helpers (local model). throttle:ai = max 10 requests a minute per user (AppServiceProvider).
    Route::middleware('throttle:ai')->group(function () {
        Route::post('customers/{customer}/ai-summary', [AiController::class, 'customerSummary'])->name('ai.customer-summary');
        Route::post('tickets/suggest-priority', [AiController::class, 'suggestPriority'])->name('ai.suggest-priority');
    });

    // Reports: {type} is limited to customers|tickets; ReportRequest checks the export-* gates.
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::prefix('reports/{type}')->whereIn('type', ['customers', 'tickets'])->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'show'])->name('show');
        Route::get('csv', [ReportController::class, 'csv'])->name('csv');
        Route::get('pdf', [ReportController::class, 'pdf'])->name('pdf');
    });

    // Admin area: the 'can' middleware asks UserPolicy@viewAny before any of these run.
    Route::prefix('admin')->name('admin.')->middleware('can:viewAny,'.User::class)->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

// Sign-in page for the Mailpit test inbox on :8025 (see MailpitGateController). 404 without MAILPIT_PASSWORD.
Route::prefix('_gate')->controller(MailpitGateController::class)->group(function () {
    Route::get('check', 'check');
    Route::get('login', 'showLogin');
    Route::post('login', 'login')->middleware('throttle:20,1');
    Route::get('logout', 'logout');
});

require __DIR__.'/auth.php';
