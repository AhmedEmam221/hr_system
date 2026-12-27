<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Track;
use App\Models\User;
use App\Models\Warning;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Warning controller.
 *
 * Official warning records issued after approval (or directly by board
 * members within their track scope).
 */
class WarningsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display a listing of warnings accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Warning::class);

        $query = Warning::with(['targetUser', 'track', 'issuer', 'sourceRequest'])
            ->orderBy('issued_at', 'desc');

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

        $warnings = $query->paginate(25)->withQueryString();

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.warnings.index', compact('warnings', 'users', 'tracks'));
    }

    /**
     * Display the specified warning.
     */
    public function show(Warning $warning)
    {
        $this->authorize('view', $warning);

        $warning->load(['targetUser', 'track', 'issuer', 'sourceRequest', 'evidence']);

        return view('admin.warnings.show', compact('warning'));
    }
}
