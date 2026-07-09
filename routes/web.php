<?php

use App\Http\Controllers\ItineraryExportController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use Illuminate\Support\Facades\Route;

// Public: landing page + auth + planner (guest trial allowed)
Route::get('/', fn () => view('welcome'))->name('home');
Route::get('/login', Login::class)->name('login');
Route::get('/register', Register::class)->name('register');
Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Guest trial: planning is open, but exports stay behind auth.
Route::get('/planner', fn () => view('planner'))->name('planner');

// Authenticated users: history, trip detail, exports
Route::middleware('auth')->group(function () {
    Route::get('/history', fn () => view('history'))->name('history');

    Route::get('/trips/{trip}', function (\App\Models\Trip $trip) {
        return view('trip-detail', ['tripId' => $trip->id]);
    })->name('trips.show');

    Route::get('/trips/{trip}/export.ics', [ItineraryExportController::class, 'export'])
        ->name('itinerary.export');
    Route::get('/trips/{trip}/export.txt', [ItineraryExportController::class, 'exportText'])
        ->name('itinerary.export.text');
});

// Admin only: dashboard + runs
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', fn () => view('admin'))->name('admin');
    Route::get('/admin/runs', fn () => view('admin-runs'))->name('admin.runs');
});
