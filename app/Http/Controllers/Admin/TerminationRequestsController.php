<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewTerminationRequest;
use App\Http\Requests\Admin\StoreTerminationRequest;
use App\Models\Track;
use App\Models\User;
use App\Models\TerminationRequest;
use App\Services\AuthorizationService;
use App\Services\TerminationService;
use Illuminate\Http\Request;

/**
 * Termination request controller.
 *
 * Authorized users submit termination requests. HR Managers and
 * leadership review, approve, or reject. Self-approval is prohibited.
 */
class TerminationRequestsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth,
        private TerminationService $terminationService
    ) {}

    /**
     * Display a listing of termination requests accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', TerminationRequest::class);

        $query = TerminationRequest::with(['targetUser', 'track', 'submitter', 'reviewer'])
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
        $statuses = TerminationRequest::STATUSES;

        return view('admin.termination_requests.index', compact('requests', 'users', 'tracks', 'statuses'));
    }

    /**
     * Show the form for creating a new termination request.
     */
    public function create()
    {
        $this->authorize('create', new TerminationRequest());

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.termination_requests.create', compact('users', 'tracks'));
    }

    /**
     * Store a newly created termination request.
     */
    public function store(StoreTerminationRequest $request)
    {
        $validated = $request->validated();

        $track = $validated['track_id'] ? Track::find($validated['track_id']) : null;
        $targetUser = User::find($validated['target_user_id']);

        $this->authorize('create', new TerminationRequest([
            'track_id' => $track ? $track->id : null,
        ]));

        $terminationRequest = $this->terminationService->submitRequest(
            $targetUser,
            $track,
            $validated['reason'],
            $validated['evidence_summary'] ?? null,
            $validated['requested_effective_date'] ?? null,
            auth()->user()
        );

        return redirect()->route('termination_requests.index')
            ->with('success', 'Termination request submitted successfully.');
    }

    /**
     * Display the specified termination request.
     */
    public function show(TerminationRequest $terminationRequest)
    {
        $this->authorize('view', $terminationRequest);

        $terminationRequest->load(['targetUser', 'track', 'submitter', 'reviewer', 'evidence']);

        return view('admin.termination_requests.show', compact('terminationRequest'));
    }

    /**
     * Review (approve/reject) a termination request.
     */
    public function review(ReviewTerminationRequest $request, TerminationRequest $terminationRequest)
    {
        try {
            $this->authorize('review', $terminationRequest);

            $validated = $request->validated();

            $this->terminationService->reviewRequest(
                $terminationRequest,
                $validated['decision'],
                auth()->user(),
                $validated['decision_reason'] ?? null,
                $validated['effective_termination_date'] ?? null
            );

            return redirect()->route('termination_requests.index')
                ->with('success', 'Termination request ' . $validated['decision'] . ' successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }
    }

    /**
     * Cancel a termination request.
     */
    public function cancel(Request $request, TerminationRequest $terminationRequest)
    {
        $this->authorize('delete', $terminationRequest);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->terminationService->cancelRequest(
            $terminationRequest,
            auth()->user(),
            $request->reason
        );

        return back()->with('success', 'Termination request cancelled.');
    }
}
