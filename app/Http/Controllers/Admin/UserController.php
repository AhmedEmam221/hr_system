<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * User administration controller.
 *
 * All actions are authorized via the UserPolicy. Track-scoped users can only
 * act on users who share at least one authorized track.
 */
class UserController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display a listing of users accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::accessibleBy($request->user())
            ->with('roles')
            ->orderBy('name');

        // Filters
        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        if ($request->filled('track')) {
            $query->whereHas('trackMemberships', function ($q) use ($request) {
                $q->where('track_id', $request->track);
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(25)->withQueryString();

        $roles = Role::orderBy('name')->get();
        $tracks = \App\Models\Track::active()->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'tracks'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        $this->authorize('create', User::class);

        $roles = Role::orderBy('name')->get();
        $tracks = \App\Models\Track::active()->orderBy('name')->get();

        return view('admin.users.create', compact('roles', 'tracks'));
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request)
    {
        $this->authorize('create', User::class);

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => bcrypt($request->validated('password')),
            'is_active' => $request->boolean('is_active'),
        ]);

        $user->syncRoles($request->validated('roles', []));

        // Handle track memberships and staff assignments
        $this->syncTrackAssignments($user, $request);

        return redirect()->route('users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load('roles', 'trackMemberships.track', 'trackStaffAssignments.track');

        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        $this->authorize('update', $user);

        $roles = Role::orderBy('name')->get();
        $tracks = \App\Models\Track::active()->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles', 'tracks'));
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $data['is_active'],
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => bcrypt($data['password'])]);
        }

        // Only assign_roles permission holders can change roles
        if ($request->user()->hasPermissionTo('assign_roles')
            || $request->user()->hasAnyRole(['bod', 'campus_director', 'vice_campus_director'])) {
            $user->syncRoles($data['roles'] ?? []);
        }

        $this->syncTrackAssignments($user, $request);

        return redirect()->route('users.show', $user)
            ->with('success', 'User updated successfully.');
    }

    /**
     * Deactivate the specified user (soft delete / is_active = false).
     */
    public function deactivate(Request $request, User $user)
    {
        $this->authorize('deactivate', $user);

        $user->update(['is_active' => false]);

        return redirect()->route('users.index')
            ->with('success', 'User deactivated. Historical records are preserved.');
    }

    /**
     * Reactivate a previously deactivated user.
     */
    public function reactivate(Request $request, User $user)
    {
        $this->authorize('deactivate', $user);

        $user->update(['is_active' => true]);

        return redirect()->route('users.show', $user)
            ->with('success', 'User reactivated.');
    }

    /**
     * Synchronize track memberships and staff assignments from the request.
     */
    private function syncTrackAssignments(User $user, Request $request): void
    {
        // Track memberships: member belongs to track
        $membershipTrackIds = $request->validated('membership_track_ids', []);
        $user->tracks()->sync($membershipTrackIds);

        // Staff assignments: user is responsible for track in a capacity
        // Format: [['track_id' => 1, 'capacities' => ['technical_board']], ...]
        $staffAssignments = $request->validated('staff_assignments', []);

        // Remove all existing staff assignments for this user, then re-create
        $user->trackStaffAssignments()->delete();

        foreach ($staffAssignments as $assignment) {
            $trackId = $assignment['track_id'] ?? null;
            $capacities = $assignment['capacities'] ?? [];
            if (!$trackId) {
                continue;
            }
            foreach ((array) $capacities as $capacity) {
                \App\Models\TrackStaffAssignment::create([
                    'user_id' => $user->id,
                    'track_id' => $trackId,
                    'assignment_type' => $capacity,
                ]);
            }
        }
    }
}
