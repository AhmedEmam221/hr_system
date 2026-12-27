<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

/**
 * Centralized audit logging service.
 *
 * All business changes and approval decisions are logged through this
 * service to ensure append-only, consistent audit records. Audit records
 * are written within the same database transaction as the business change.
 */
class AuditService
{
    /**
     * Record an audit log entry.
     *
     * @param  array|null  $before  Before values (strip sensitive data)
     * @param  array|null  $after   After values (strip sensitive data)
     */
    public function log(
        string $action,
        string $entityType,
        int $entityId,
        ?User $actor = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $memberId = null,
        ?int $trackId = null,
        ?int $approvalRequestId = null,
        ?string $requestCorrelationId = null
    ): AuditLog {
        $actor = $actor ?? auth()->user();

        return AuditLog::create([
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'member_id' => $memberId,
            'track_id' => $trackId,
            'before' => $this->sanitize($before),
            'after' => $this->sanitize($after),
            'reason' => $reason,
            'approval_request_id' => $approvalRequestId,
            'request_correlation_id' => $requestCorrelationId,
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Log an action that requires approval (requester + approver preserved).
     */
    public function logApproval(
        string $action,
        string $entityType,
        int $entityId,
        User $requester,
        ?User $approver = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $memberId = null,
        ?int $trackId = null,
        ?int $approvalRequestId = null,
        ?string $requestCorrelationId = null
    ): AuditLog {
        return $this->log(
            action: $action,
            entityType: $entityType,
            entityId: $entityId,
            actor: $requester,
            before: $before,
            after: $after,
            reason: $reason,
            memberId: $memberId,
            trackId: $trackId,
            approvalRequestId: $approvalRequestId,
            requestCorrelationId: $requestCorrelationId,
        );
    }

    /**
     * Strip sensitive credentials from audit payloads.
     */
    private function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $sensitiveKeys = ['password', 'password_confirmation', 'token', 'api_token', 'secret', 'access_token', 'refresh_token'];

        return array_map(function ($value) use ($sensitiveKeys) {
            if (is_array($value)) {
                return $this->sanitize($value);
            }

            return $value;
        }, array_filter($data, function ($key) use ($sensitiveKeys) {
            return ! in_array(strtolower((string) $key), $sensitiveKeys, true);
        }, ARRAY_FILTER_USE_KEY));
    }
}
