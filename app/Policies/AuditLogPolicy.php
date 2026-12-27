<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for audit logs.
 *
 * Audit logs are append-only. No user can edit or delete audit records
 * through the application UI. Only leadership and users with
 * view_audit_logs permission can view them.
 */
class AuditLogPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->canViewAuditLogs($user);
    }

    public function view(User $authUser, AuditLog $auditLog): bool
    {
        return $this->auth->canViewAuditLogs($authUser);
    }

    public function create(User $user): bool
    {
        // Audit logs are created internally by the system, not through UI
        return false;
    }

    public function update(User $user): bool
    {
        // Audit logs are append-only; cannot be updated
        return false;
    }

    public function delete(User $user): bool
    {
        // Audit logs are append-only; cannot be deleted
        return false;
    }
}
