<?php
/**
 * Audit logging helper — public_html/b2b/audit.php
 *
 * Provides a single function to record agent actions into the `audit_log` table.
 * Loaded automatically via security.php so it's available to every B2B endpoint.
 *
 * CRITICAL: auditLog() must NEVER throw or break the user request.
 * All exceptions are swallowed and logged to php_errors.log.
 *
 * Created by T8.
 */

/**
 * Record an auditable event.
 *
 * @param string      $action     Short action key (e.g. 'login_success', 'logout', 'view_order')
 * @param string|null $targetType Entity type being acted upon (e.g. 'agent', 'order', 'file')
 * @param int|null    $targetId   ID of the target entity
 * @param array       $metadata   Additional context (serialized as JSON)
 */
function auditLog(string $action, ?string $targetType = null, ?int $targetId = null, array $metadata = []): void
{
    try {
        $db = getDB();

        $agentId   = $_SESSION['agent_id'] ?? 0;
        $ip        = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // TODO: If HTTP_X_FORWARDED_FOR is set and the request comes from a
        // trusted proxy, use the first IP in that header. For now, REMOTE_ADDR
        // is sufficient since Hostinger terminates TLS at the same host.

        $metaJson = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $stmt = $db->prepare(
            'INSERT INTO audit_log (agent_id, action, target_type, target_id, ip, user_agent, metadata, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $agentId,
            $action,
            $targetType,
            $targetId,
            $ip,
            $userAgent,
            $metaJson,
        ]);
    } catch (\Throwable $e) {
        // Audit failures must never break the user request.
        error_log('auditLog FAILED: action=' . $action . ' error=' . $e->getMessage());
    }
}
