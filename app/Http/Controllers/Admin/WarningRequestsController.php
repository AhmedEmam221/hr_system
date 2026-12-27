<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewWarningRequest;
use App\Http\Requests\Admin\StoreWarningRequest;
use App\Models\Track;
use App\Models\User;
use App\Models\WarningRequest;
use App\Services\AuthorizationService;
use App\Services\WarningService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * Warning request controller.
 *
 * HR Members submit warning requests. Board members and HR Managers
 * review, approve, or reject them.
 */
class WarningRequestsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth,
        private WarningService $warningService
    ) {}

    /**
     * Display a listing of warning requests accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', WarningRequest::class);

        $query = WarningRequest::with(['targetUser', 'track', 'submitter', 'reviewer', 'warning'])
            ->orderBy('submitted_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('track')) {
            $query->where('track_id', $request->track);
        }

        if ($request->filled('target_user')) {
            $query->where('target_user_id', $request->target_user);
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

        $requests = $query->paginate(25)->withQueryString();

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();
        $statuses = WarningRequest::STATUSES;

        return view('admin.warning_requests.index', compact('requests', 'users', 'tracks', 'statuses'));
    }

    /**
     * Show the form for creating a new warning request.
     */
    public function create()
    {
        $this->authorize('create', new WarningRequest());

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.warning_requests.create', compact('users', 'tracks'));
    }

    /**
     * Store a newly created warning request.
     */
    public function store(StoreWarningRequest $request)
    {
        $validated = $request->validated();

        $track = Track::find($validated['track_id']);
        $targetUser = User::find($validated['target_user_id']);

        $this->authorize('create', new WarningRequest([
            'track_id' => $track->id,
        ]));

        $warningRequest = $this->warningService->submitRequest(
            $targetUser,
            $track,
            $validated['reason'],
            auth()->user()
        );

        return redirect()->route('warning_requests.index')
            ->with('success', 'Warning request submitted successfully.');
    }

    /**
     * Display the specified warning request.
     */
    public function show(WarningRequest $warningRequest)
    {
        $this->authorize('view', $warningRequest);

        $warningRequest->load(['targetUser', 'track', 'submitter', 'reviewer', 'warning', 'evidence']);

        return view('admin.warning_requests.show', compact('warningRequest'));
    }

    /**
     * Review (approve/reject) a warning request.
     */
    public function review(ReviewWarningRequest $request, WarningRequest $warningRequest)
    {
        $this->authorize('review', $warningRequest);

        $validated = $request->validated();

        $decision = $validated['decision'];

        if ($decision === WarningRequest::STATUS_APPROVED
            || $decision === WarningRequest::STATUS_REJECTED
            || $decision === WarningRequest::STATUS_NEEDS_INFORMATION) {
            try {
                $this->warningService->reviewRequest(
                    $warningRequest,
                    $decision,
                    auth()->user(),
                    $validated['decision_reason'] ?? null
                );
            } catch (\Exception $e) {
                return back()->withErrors(['decision' => $e->getMessage()]);
            }
        }

        return redirect()->route('warning_requests.index')
            ->with('success', 'Warning request ' . $decision . ' successfully.');
    }

    /**
     * Cancel a warning request.
     */
    public function cancel(Request $request, WarningRequest $warningRequest)
    {
        $this->authorize('delete', $warningRequest);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->warningService->cancelRequest(
            $warningRequest,
            auth()->user(),
            $request->reason
        );

        return back()->with('success', 'Warning request cancelled.');
    }
}
