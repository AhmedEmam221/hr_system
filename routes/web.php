<?php

use App\Http\Controllers\Admin\AdjustmentsController;
use App\Http\Controllers\Admin\AuditLogsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MeetingsController;
use App\Http\Controllers\Admin\SessionsController;
use App\Http\Controllers\Admin\TerminationRequestsController;
use App\Http\Controllers\Admin\TrackAssignmentController;
use App\Http\Controllers\Admin\TrackController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarningRequestsController;
use App\Http\Controllers\Admin\WarningsController;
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
        return redirect()->route('dashboard');
    })->name('home');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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

    // Adjustments (bonuses and minuses)
    Route::get('/adjustments', [AdjustmentsController::class, 'index'])->name('adjustments.index');
    Route::get('/adjustments/create', [AdjustmentsController::class, 'create'])->name('adjustments.create');
    Route::post('/adjustments', [AdjustmentsController::class, 'store'])->name('adjustments.store');
    Route::get('/adjustments/member/{user}', [AdjustmentsController::class, 'memberHistory'])->name('adjustments.member_history');
    Route::patch('/adjustments/{adjustment}/reverse', [AdjustmentsController::class, 'reverse'])->name('adjustments.reverse');

    // Warning requests
    Route::get('/warning-requests', [WarningRequestsController::class, 'index'])->name('warning_requests.index');
    Route::get('/warning-requests/create', [WarningRequestsController::class, 'create'])->name('warning_requests.create');
    Route::post('/warning-requests', [WarningRequestsController::class, 'store'])->name('warning_requests.store');
    Route::get('/warning-requests/{warning_request}', [WarningRequestsController::class, 'show'])->name('warning_requests.show');
    Route::patch('/warning-requests/{warning_request}/review', [WarningRequestsController::class, 'review'])->name('warning_requests.review');
    Route::patch('/warning-requests/{warning_request}/cancel', [WarningRequestsController::class, 'cancel'])->name('warning_requests.cancel');

    // Warnings
    Route::get('/warnings', [WarningsController::class, 'index'])->name('warnings.index');
    Route::get('/warnings/{warning}', [WarningsController::class, 'show'])->name('warnings.show');

    // Termination requests
    Route::get('/termination-requests', [TerminationRequestsController::class, 'index'])->name('termination_requests.index');
    Route::get('/termination-requests/create', [TerminationRequestsController::class, 'create'])->name('termination_requests.create');
    Route::post('/termination-requests', [TerminationRequestsController::class, 'store'])->name('termination_requests.store');
    Route::get('/termination-requests/{termination_request}', [TerminationRequestsController::class, 'show'])->name('termination_requests.show');
    Route::patch('/termination-requests/{termination_request}/review', [TerminationRequestsController::class, 'review'])->name('termination_requests.review');
    Route::patch('/termination-requests/{termination_request}/cancel', [TerminationRequestsController::class, 'cancel'])->name('termination_requests.cancel');

    // Audit logs
    Route::get('/audit-logs', [AuditLogsController::class, 'index'])->name('audit_logs.index');
    Route::get('/audit-logs/{audit_log}', [AuditLogsController::class, 'show'])->name('audit_logs.show');

    // Meeting management
    Route::get('/meetings', [MeetingsController::class, 'index'])->name('meetings.index');
    Route::get('/meetings/create', [MeetingsController::class, 'create'])->name('meetings.create');
    Route::post('/meetings', [MeetingsController::class, 'store'])->name('meetings.store');
    Route::get('/meetings/{meeting}', [MeetingsController::class, 'show'])->name('meetings.show');
    Route::get('/meetings/{meeting}/edit', [MeetingsController::class, 'edit'])->name('meetings.edit');
    Route::put('/meetings/{meeting}', [MeetingsController::class, 'update'])->name('meetings.update');
    Route::delete('/meetings/{meeting}', [MeetingsController::class, 'destroy'])->name('meetings.destroy');

    // Meeting attendees
    Route::post('/meetings/{meeting}/attendees', [MeetingsController::class, 'addAttendee'])->name('meetings.attendees.store');
    Route::patch('/meetings/{meeting}/attendees/{attendee}', [MeetingsController::class, 'updateAttendee'])->name('meetings.attendees.update');
    Route::delete('/meetings/{meeting}/attendees/{attendee}', [MeetingsController::class, 'removeAttendee'])->name('meetings.attendees.destroy');
});
