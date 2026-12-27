<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMeetingAttendeeRequest;
use App\Http\Requests\Admin\StoreMeetingRequest;
use App\Http\Requests\Admin\UpdateMeetingRequest;
use App\Models\Meeting;
use App\Models\MeetingAttendee;
use App\Models\Track;
use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Meeting management controller.
 *
 * All actions are authorized via MeetingPolicy and MeetingAttendeePolicy.
 * Leadership and manage_meetings users can manage all meetings. Scoped users
 * can only manage meetings for tracks they are assigned to. Org-wide meetings
 * (no track) can be managed by anyone with manage_meetings permission.
 */
class MeetingsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display a listing of meetings accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Meeting::class);

        $query = Meeting::with(['track', 'organizer', 'attendees.user'])
            ->orderBy('starts_at', 'desc');

        if ($request->filled('track')) {
            $query->where('track_id', $request->track);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('organizer')) {
            $query->where('organizer_id', $request->organizer);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Apply track-level access restriction
        if (!$this->auth->isLeadership($request->user())
            && !$request->user()->hasPermissionTo('manage_tracks')) {
            $trackIds = $request->user()->authorizedTrackIds();
            if ($trackIds === null || empty($trackIds)) {
                // Leadership with no track assignment can see org-wide meetings only
                $query->whereNull('track_id');
            } else {
                $query->where(function ($q) use ($trackIds) {
                    $q->whereNull('track_id')
                        ->orWhereIn('track_id', $trackIds);
                });
            }
        }

        $meetings = $query->paginate(25)->withQueryString();

        $tracks = Track::accessibleBy($request->user())->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Meeting::STATUSES;

        return view('admin.meetings.index', compact('meetings', 'tracks', 'users', 'statuses'));
    }

    /**
     * Show the form for creating a new meeting.
     */
    public function create()
    {
        $this->authorize('create', Meeting::class);

        $tracks = Track::accessibleBy(auth()->user())->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Meeting::STATUSES;

        return view('admin.meetings.create', compact('tracks', 'users', 'statuses'));
    }

    /**
     * Store a newly created meeting.
     */
    public function store(StoreMeetingRequest $request)
    {
        $this->authorize('create', Meeting::class);

        $validated = $request->validated();

        // Verify track access if a track is specified
        if ($validated['track_id'] !== null
            && !$this->auth->canAccessTrack(auth()->user(), Track::find($validated['track_id']))) {
            abort(403, 'You do not have access to this track.');
        }

        Meeting::create($validated);

        return redirect()->route('meetings.index')
            ->with('success', 'Meeting created successfully.');
    }

    /**
     * Display the specified meeting.
     */
    public function show(Meeting $meeting)
    {
        $this->authorize('view', $meeting);

        $meeting->load(['track', 'organizer', 'attendees.user']);
        $users = User::where('is_active', true)->orderBy('name')->get();

        return view('admin.meetings.show', compact('meeting', 'users'));
    }

    /**
     * Show the form for editing the specified meeting.
     */
    public function edit(Meeting $meeting)
    {
        $this->authorize('update', $meeting);

        $tracks = Track::accessibleBy(auth()->user())->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Meeting::STATUSES;

        return view('admin.meetings.edit', compact('meeting', 'tracks', 'users', 'statuses'));
    }

    /**
     * Update the specified meeting.
     */
    public function update(UpdateMeetingRequest $request, Meeting $meeting)
    {
        $this->authorize('update', $meeting);

        $validated = $request->validated();

        // Verify track access if track is being changed
        if ($validated['track_id'] !== null
            && $validated['track_id'] !== $meeting->track_id
            && !$this->auth->canAccessTrack(auth()->user(), Track::find($validated['track_id']))) {
            abort(403, 'You do not have access to this track.');
        }

        $meeting->update($validated);

        return redirect()->route('meetings.show', $meeting)
            ->with('success', 'Meeting updated successfully.');
    }

    /**
     * Remove the specified meeting.
     */
    public function destroy(Request $request, Meeting $meeting)
    {
        $this->authorize('delete', $meeting);

        $meeting->delete();

        return redirect()->route('meetings.index')
            ->with('success', 'Meeting deleted successfully.');
    }

    /**
     * Add an attendee to a meeting.
     */
    public function addAttendee(StoreMeetingAttendeeRequest $request, Meeting $meeting)
    {
        $this->authorize('manageAttendees', $meeting);

        $validated = $request->validated();

        MeetingAttendee::firstOrCreate([
            'meeting_id' => $meeting->id,
            'user_id' => $validated['user_id'],
        ], [
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Attendee added successfully.');
    }

    /**
     * Update an attendee's status.
     */
    public function updateAttendee(Request $request, Meeting $meeting, MeetingAttendee $attendee)
    {
        $this->authorize('update', $attendee);

        $request->validate([
            'status' => ['required', Rule::in(MeetingAttendee::STATUSES)],
        ]);

        $attendee->update([
            'status' => $request->status,
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Attendee status updated.');
    }

    /**
     * Remove an attendee from a meeting.
     */
    public function removeAttendee(Request $request, Meeting $meeting, MeetingAttendee $attendee)
    {
        $this->authorize('delete', $attendee);

        $attendee->delete();

        return back()->with('success', 'Attendee removed.');
    }
}
