<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAttendanceRequest;
use App\Http\Requests\Admin\StoreSessionRequest;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Http\Requests\Admin\UpdateSessionRequest;
use App\Models\Attendance;
use App\Models\Session;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Session management controller.
 *
 * All actions are authorized via SessionPolicy. Track-scoped users can
 * only manage sessions for tracks they are assigned to.
 */
class SessionsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth,
        private AttendanceService $attendanceService
    ) {}

    /**
     * Display a listing of sessions accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Session::class);

        $query = Session::accessibleBy($request->user())
            ->with('track', 'creator')
            ->orderBy('starts_at', 'desc');

        if ($request->filled('track')) {
            $query->where('track_id', $request->track);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $sessions = $query->paginate(25)->withQueryString();

        $tracks = \App\Models\Track::accessibleBy($request->user())->orderBy('name')->get();
        $statuses = Session::STATUSES;

        return view('admin.sessions.index', compact('sessions', 'tracks', 'statuses'));
    }

    /**
     * Show the form for creating a new session.
     */
    public function create()
    {
        $this->authorize('create', Session::class);

        $tracks = \App\Models\Track::accessibleBy(auth()->user())->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Session::STATUSES;

        return view('admin.sessions.create', compact('tracks', 'users', 'statuses'));
    }

    /**
     * Store a newly created session.
     */
    public function store(StoreSessionRequest $request)
    {
        $this->authorize('create', Session::class);

        $data = $request->validated();
        $data['created_by'] = auth()->id();

        Session::create($data);

        return redirect()->route('sessions.index')
            ->with('success', 'Session created successfully.');
    }

    /**
     * Display the specified session.
     */
    public function show(Session $session)
    {
        $this->authorize('view', $session);

        $session->load('track', 'creator', 'attendanceMonitor', 'attendances.user');

        $summary = $this->attendanceService->getSessionSummary($session);

        return view('admin.sessions.show', compact('session', 'summary'));
    }

    /**
     * Show the form for editing the specified session.
     */
    public function edit(Session $session)
    {
        $this->authorize('update', $session);

        $tracks = \App\Models\Track::accessibleBy(auth()->user())->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Session::STATUSES;

        return view('admin.sessions.edit', compact('session', 'tracks', 'users', 'statuses'));
    }

    /**
     * Update the specified session.
     */
    public function update(UpdateSessionRequest $request, Session $session)
    {
        $this->authorize('update', $session);

        $session->update($request->validated());

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Session updated successfully.');
    }

    /**
     * Remove the specified session.
     */
    public function destroy(Request $request, Session $session)
    {
        $this->authorize('delete', $session);

        $session->delete();

        return redirect()->route('sessions.index')
            ->with('success', 'Session deleted successfully.');
    }

    /**
     * Record attendance for members of a session.
     */
    public function attendance(Session $session)
    {
        $this->authorize('recordAttendance', $session);

        $session->load('track');

        // Get users who are members of the session's track and don't have attendance yet
        $trackMembers = $session->track->members()
            ->where('users.is_active', true)
            ->whereDoesntHave('attendances', function ($q) use ($session) {
                $q->where('session_id', $session->id);
            })
            ->orderBy('name')
            ->get();

        $existingAttendance = $session->attendances()->with('user')->get();

        return view('admin.sessions.attendance', compact('session', 'trackMembers', 'existingAttendance'));
    }

    /**
     * Store attendance records for a session.
     */
    public function storeAttendance(StoreAttendanceRequest $request, Session $session)
    {
        $this->authorize('recordAttendance', $session);

        $validated = $request->validated();

        // Prevent duplicate attendance
        if ($this->attendanceService->existsForSessionAndUser($session, User::find($validated['user_id']))) {
            return back()->withErrors(['user_id' => 'Attendance already recorded for this member in this session.']);
        }

        $attendance = $this->attendanceService->recordAttendance(
            $session,
            User::find($validated['user_id']),
            $validated['status'],
            $validated['reason'] ?? null,
            auth()->user()
        );

        $this->attendanceService->logChange(
            $attendance,
            null,
            ['status' => $validated['status'], 'reason' => $validated['reason'] ?? null],
            auth()->user(),
            'Initial attendance recorded'
        );

        return back()->with('success', 'Attendance recorded successfully.');
    }

    /**
     * Update an existing attendance record.
     */
    public function updateAttendance(UpdateAttendanceRequest $request, Session $session, Attendance $attendance)
    {
        $this->authorize('update', $attendance);

        $validated = $request->validated();

        // Require a reason when correcting a previous record
        if (empty($validated['reason'])) {
            return back()->withErrors(['reason' => 'A reason is required when correcting attendance.']);
        }

        // Capture before state before updating
        $before = [
            'status' => $attendance->status,
            'reason' => $attendance->reason,
        ];

        $attendance = $this->attendanceService->updateAttendance(
            $attendance,
            $validated,
            auth()->user()
        );

        $after = [
            'status' => $validated['status'] ?? $attendance->status,
            'reason' => $validated['reason'] ?? $attendance->reason,
        ];

        $this->attendanceService->logChange(
            $attendance,
            $before,
            $after,
            auth()->user(),
            $validated['reason']
        );

        return back()->with('success', 'Attendance updated successfully.');
    }
}
