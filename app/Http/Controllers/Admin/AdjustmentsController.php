<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdjustmentRequest;
use App\Http\Requests\Admin\UpdateAdjustmentRequest;
use App\Models\MemberAdjustment;
use App\Models\Track;
use App\Models\User;
use App\Services\AdjustmentService;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Adjustment management controller.
 *
 * Handles bonuses and minuses. All actions are authorized via
 * MemberAdjustmentPolicy. Totals are calculated from transactions.
 */
class AdjustmentsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth,
        private AdjustmentService $adjustmentService
    ) {}

    /**
     * Display a listing of adjustments accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', MemberAdjustment::class);

        $query = MemberAdjustment::with(['user', 'track', 'creator'])
            ->whereNull('deleted_at')
            ->orderBy('effective_date', 'desc')
            ->orderBy('created_at', 'desc');

        if ($request->filled('user')) {
            $query->where('user_id', $request->user);
        }

        if ($request->filled('track')) {
            $query->where('track_id', $request->track);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('start_date')) {
            $query->where('effective_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('effective_date', '<=', $request->end_date);
        }

        // Apply track-level access restriction
        if (!$this->auth->isLeadership($request->user())
            && !$request->user()->hasPermissionTo('manage_tracks')) {
            $trackIds = $request->user()->authorizedTrackIds();
            if ($trackIds === null || empty($trackIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('track_id', $trackIds);
            }
        }

        $adjustments = $query->paginate(25)->withQueryString();

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.adjustments.index', compact('adjustments', 'users', 'tracks'));
    }

    /**
     * Show the form for creating a new adjustment.
     */
    public function create()
    {
        $this->authorize('create', new MemberAdjustment());

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.adjustments.create', compact('users', 'tracks'));
    }

    /**
     * Store a newly created adjustment.
     */
    public function store(StoreAdjustmentRequest $request)
    {
        $this->authorize('create', new MemberAdjustment());

        $validated = $request->validated();

        $track = Track::find($validated['track_id']);
        $member = User::find($validated['user_id']);

        // Verify track access
        $this->authorize('create', new MemberAdjustment([
            'track_id' => $track->id,
        ]));

        $adjustment = $this->adjustmentService->createAdjustment(
            $member,
            $track,
            $validated['type'],
            (float) $validated['points'],
            $validated['reason'],
            isset($validated['session_id']) && $validated['session_id'] ? \App\Models\Session::find($validated['session_id']) : null,
            auth()->user()
        );

        return redirect()->route('adjustments.index')
            ->with('success', ucfirst($validated['type']) . ' recorded successfully.');
    }

    /**
     * Show the adjustment history for a specific member.
     */
    public function memberHistory(Request $request, User $user)
    {
        $this->authorize('viewAny', MemberAdjustment::class);

        $trackId = $request->filled('track') ? $request->track : null;
        $track = $trackId ? \App\Models\Track::find($trackId) : null;

        if ($track && !$this->auth->canAccessTrack(auth()->user(), $track)) {
            abort(403);
        }

        $adjustments = $this->adjustmentService->getHistory($user, $track);
        $total = $this->adjustmentService->calculateTotal($user, $track);
        $tracks = \App\Models\Track::accessibleBy(auth()->user())->orderBy('name')->get();

        return view('admin.adjustments.member_history', compact('user', 'adjustments', 'total', 'tracks', 'track'));
    }

    /**
     * Reverse an adjustment.
     */
    public function reverse(Request $request, MemberAdjustment $adjustment)
    {
        $this->authorize('reverse', $adjustment);

        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->adjustmentService->reverseAdjustment(
            $adjustment,
            $request->reason,
            auth()->user()
        );

        return back()->with('success', 'Adjustment reversed successfully.');
    }
}
