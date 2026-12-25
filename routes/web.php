<?php

use App\Http\Controllers\Admin\SessionsController;
use App\Http\Controllers\Admin\TrackAssignmentController;
use App\Http\Controllers\Admin\TrackController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return auth()->check() ? redirect()->route('home') : redirect()->route('login');
});

// Authentication (guest-only routes)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt');

    Route::get('/password/reset', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/password/email', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/password/reset/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [AuthController::class, 'reset'])->name('password.reset.submit');
});

// Authenticated routes
Route::middleware(['auth', 'user.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/home', function () {
        return view('home');
    })->name('home');

    // User administration
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');

    // Track administration
    Route::get('/tracks', [TrackController::class, 'index'])->name('tracks.index');
    Route::get('/tracks/create', [TrackController::class, 'create'])->name('tracks.create');
    Route::post('/tracks', [TrackController::class, 'store'])->name('tracks.store');
    Route::get('/tracks/{track}', [TrackController::class, 'show'])->name('tracks.show');
    Route::get('/tracks/{track}/edit', [TrackController::class, 'edit'])->name('tracks.edit');
    Route::put('/tracks/{track}', [TrackController::class, 'update'])->name('tracks.update');
    Route::delete('/tracks/{track}', [TrackController::class, 'destroy'])->name('tracks.destroy');

    // Track memberships
    Route::get('/tracks/{track}/memberships', [TrackAssignmentController::class, 'memberships'])->name('tracks.memberships');
    Route::post('/tracks/{track}/memberships', [TrackAssignmentController::class, 'attachMember'])->name('tracks.memberships.attach');
    Route::delete('/tracks/{track}/memberships/{user}', [TrackAssignmentController::class, 'detachMember'])->name('tracks.memberships.detach');

    Route::get('/tracks/{track}/staff', [TrackAssignmentController::class, 'staff'])->name('tracks.staff');
    Route::post('/tracks/{track}/staff', [TrackAssignmentController::class, 'attachStaff'])->name('tracks.staff.attach');
    Route::delete('/tracks/{track}/staff/{assignment}', [TrackAssignmentController::class, 'detachStaff'])->name('tracks.staff.detach');

    // Session administration
    Route::get('/sessions', [SessionsController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/create', [SessionsController::class, 'create'])->name('sessions.create');
    Route::post('/sessions', [SessionsController::class, 'store'])->name('sessions.store');
    Route::get('/sessions/{session}', [SessionsController::class, 'show'])->name('sessions.show');
    Route::get('/sessions/{session}/edit', [SessionsController::class, 'edit'])->name('sessions.edit');
    Route::put('/sessions/{session}', [SessionsController::class, 'update'])->name('sessions.update');
    Route::delete('/sessions/{session}', [SessionsController::class, 'destroy'])->name('sessions.destroy');

    // Attendance
    Route::get('/sessions/{session}/attendance', [SessionsController::class, 'attendance'])->name('sessions.attendance');
    Route::post('/sessions/{session}/attendance', [SessionsController::class, 'storeAttendance'])->name('sessions.attendance.store');
    Route::patch('/sessions/{session}/attendance/{attendance}', [SessionsController::class, 'updateAttendance'])->name('sessions.attendance.update');
});
