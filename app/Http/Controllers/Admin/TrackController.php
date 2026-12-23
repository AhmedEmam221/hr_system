<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrackRequest;
use App\Http\Requests\Admin\UpdateTrackRequest;
use App\Models\Track;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Track administration controller.
 *
 * All actions are authorized via the TrackPolicy. Leadership and
 * manage_tracks users can administer all tracks. Scoped users can only
 * administer tracks they are explicitly assigned to.
 */
class TrackController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display a listing of tracks accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Track::class);

        $query = Track::accessibleBy($request->user())
            ->orderBy('name');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $tracks = $query->paginate(25)->withQueryString();

        $categories = ['technical', 'operational', 'hr', 'management'];

        return view('admin.tracks.index', compact('tracks', 'categories'));
    }

    /**
     * Show the form for creating a new track.
     */
    public function create()
    {
        $this->authorize('create', Track::class);

        return view('admin.tracks.create');
    }

    /**
     * Store a newly created track.
     */
    public function store(StoreTrackRequest $request)
    {
        $this->authorize('create', Track::class);

        Track::create($request->validated());

        return redirect()->route('tracks.index')
            ->with('success', 'Track created successfully.');
    }

    /**
     * Display the specified track.
     */
    public function show(Track $track)
    {
        $this->authorize('view', $track);

        $track->load('members', 'staffAssignments.user');

        return view('admin.tracks.show', compact('track'));
    }

    /**
     * Show the form for editing the specified track.
     */
    public function edit(Track $track)
    {
        $this->authorize('update', $track);

        return view('admin.tracks.edit', compact('track'));
    }

    /**
     * Update the specified track.
     */
    public function update(UpdateTrackRequest $request, Track $track)
    {
        $this->authorize('update', $track);

        $track->update($request->validated());

        return redirect()->route('tracks.show', $track)
            ->with('success', 'Track updated successfully.');
    }

    /**
     * Remove the specified track.
     */
    public function destroy(Request $request, Track $track)
    {
        $this->authorize('delete', $track);

        $track->delete();

        return redirect()->route('tracks.index')
            ->with('success', 'Track deleted successfully.');
    }
}
