<?php
/**
 * Login rate limiting — public_html/b2b/rate_limit.php
 *
 * Provides per-IP and per-email throttling for the login endpoint.
 * Uses the `login_attempts` table created by 2026_05_29_phase1.sql.
 *
 * Created by T4.
 */

require_once __DIR__ . '/auth.php';

/**
 * Check whether a login attempt should be allowed.
 *
 * Rules (within a 15-minute window):
 *  - Same IP:    ≥10 failed attempts → deny
 *  - Same email: ≥5  failed attempts → deny
 *
 * @param  string $email  The email being attempted.
 * @return array  ['allowed' => bool, 'retry_after_seconds' => int]
 */
function rateLimitCheck(string $email): array
{
    try {
        $db  = getDB();
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $window = 15 * 60; // 15 minutes in seconds
        $since  = date('Y-m-d H:i:s', time() - $window);

        // Count failed attempts by IP
        $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND attempted_at > ?');
        $stmt->execute([$ip, $since]);
        $ipFails = (int) $stmt->fetchColumn();

        if ($ipFails >= 10) {
            return ['allowed' => false, 'retry_after_seconds' => $window];
        }

        // Count failed attempts by email
        $emailNorm = strtolower(trim($email));
        $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND attempted_at > ?');
        $stmt->execute([$emailNorm, $since]);
        $emailFails = (int) $stmt->fetchColumn();

        if ($emailFails >= 5) {
            // Also set locked_until on the agent row for fast checks
            try {
                $lockUntil = date('Y-m-d H:i:s', time() + $window);
                $db->prepare('UPDATE b2b_agents SET locked_until = ? WHERE LOWER(email) = ?')
                   ->execute([$lockUntil, $emailNorm]);
            } catch (PDOException $e) {
                // Non-critical — the login_attempts table is the authoritative source
            }

            return ['allowed' => false, 'retry_after_seconds' => $window];
        }

        return ['allowed' => true, 'retry_after_seconds' => 0];
    } catch (\Throwable $e) {
        // Graceful degradation: if login_attempts table doesn't exist
        // (migrations not yet run), allow the login attempt.
        error_log('rateLimitCheck FAILED: ' . $e->getMessage());
        return ['allowed' => true, 'retry_after_seconds' => 0];
    }
}

/**
 * Record a login attempt (success or failure).
 *
 * @param string $email   The email attempted.
 * @param bool   $success Whether the attempt succeeded.
 */
function rateLimitRecord(string $email, bool $success): void
{
    try {
        $db = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $emailNorm = strtolower(trim($email));

        $stmt = $db->prepare('INSERT INTO login_attempts (ip, email, success, attempted_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$ip, $emailNorm, $success ? 1 : 0]);
    } catch (\Throwable $e) {
        // Graceful degradation: don't crash login if table is missing.
        error_log('rateLimitRecord FAILED: ' . $e->getMessage());
    }
}
