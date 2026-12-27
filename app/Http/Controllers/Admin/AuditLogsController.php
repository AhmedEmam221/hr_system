<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Track;
use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Audit log controller.
 *
 * Audit logs are append-only and cannot be edited or deleted through
 * the UI. Only users with view_audit_logs permission can view them.
 */
class AuditLogsController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display a listing of audit logs accessible to the current user.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', AuditLog::class);

        $query = AuditLog::with(['actor', 'member', 'track'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        if ($request->filled('actor')) {
            $query->where('actor_user_id', $request->actor);
        }

        if ($request->filled('track')) {
            $query->where('track_id', $request->track);
        }

        if ($request->filled('start_date')) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('created_at', '<=', $request->end_date);
        }

        $logs = $query->paginate(50)->withQueryString();

        $users = User::where('is_active', true)->orderBy('name')->get();
        $tracks = Track::active()->orderBy('name')->get();

        return view('admin.audit_logs.index', compact('logs', 'users', 'tracks'));
    }

    /**
     * Display the specified audit log entry.
     */
    public function show(AuditLog $auditLog)
    {
        $this->authorize('view', $auditLog);

        $auditLog->load(['actor', 'member', 'track']);

        return view('admin.audit_logs.show', compact('auditLog'));
    }
}
