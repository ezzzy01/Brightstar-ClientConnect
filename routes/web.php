<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// The CRM has no public home page: send visitors to the dashboard
// (the 'auth' middleware there redirects guests to the login page).
Route::redirect('/', '/dashboard');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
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

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
