<?php
/**
 * Gated document download — public_html/b2b/crm/fetch_document.php
 *
 * Streams a file from /gov_id/ after verifying:
 *  1. Agent is logged in (requireLogin)
 *  2. File belongs to an order owned by this agent (JOIN verification)
 *  3. File path resolves inside the gov_id base directory (realpath check)
 *
 * Returns 404 for all denial cases to avoid confirming file existence
 * to unauthorized agents.
 *
 * Created by T7.
 */

require_once __DIR__ . '/../auth.php';
requireLogin();

$agent = getAgent();

// Cast to int immediately — eliminates path-traversal at the input layer.
$fileId = (int)($_GET['file_id'] ?? 0);
if ($fileId <= 0) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
    exit;
}

// JOIN-verify ownership: file → applicant → order → agent
$db = getDB();
$stmt = $db->prepare('
    SELECT af.file_path, af.file_type
    FROM applicant_files af
    JOIN applicants a ON a.id = af.applicant_id
    JOIN visa_orders vo ON vo.id = a.order_id
    WHERE af.id = ? AND vo.agent_id = ?
');
$stmt->execute([$fileId, $agent['id']]);
$row = $stmt->fetch();

if (!$row) {
    // 404, not 403 — don't confirm the file's existence to other agents
    http_response_code(404);
    echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
    exit;
}

// Resolve the full filesystem path.
// gov_id/ is one level above the document root (outside the docroot).
// Determine gov_id path dynamically to prevent Hostinger subdomain mapping mismatches
$baseDir = '';
$possibleDirs = [
    dirname(dirname(dirname(dirname(__DIR__)))) . DIRECTORY_SEPARATOR . 'gov_id', // 4 levels up: public_html/b2b/crm/ -> askvisa.in/gov_id
    dirname(dirname(dirname(__DIR__))) . DIRECTORY_SEPARATOR . 'gov_id', // 3 levels up
    dirname($_SERVER['DOCUMENT_ROOT']) . DIRECTORY_SEPARATOR . 'gov_id',
    $_SERVER['DOCUMENT_ROOT'] . DIRECTORY_SEPARATOR . 'gov_id'
];
foreach ($possibleDirs as $dir) {
    if (is_dir($dir)) {
        $baseDir = realpath($dir);
        if ($baseDir) break;
    }
}
if (!$baseDir) {
    $baseDir = dirname($_SERVER['DOCUMENT_ROOT']) . DIRECTORY_SEPARATOR . 'gov_id';
}
$filePath = $row['file_path'];

// Backwards compatibility: if file_path is stored as a /fetch_file.php?path=... URL (Phase 1)
if (str_starts_with($filePath, '/fetch_file.php') || str_contains($filePath, 'fetch_file.php?path=')) {
    $parsed = parse_url($filePath);
    if (isset($parsed['query'])) {
        parse_str($parsed['query'], $queryParams);
        if (isset($queryParams['path'])) {
            $filePath = $queryParams['path'];
        }
    }
}

// Defensive: reject any stored path containing ".."
if (strpos($filePath, '..') !== false) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
    exit;
}

$fullPath = $baseDir . DIRECTORY_SEPARATOR . $filePath;

// Canonicalize and verify the resolved path is within the base directory.
$realBase = realpath($baseDir);
$realFile = realpath($fullPath);

if ($realBase === false || $realFile === false || strpos($realFile, $realBase . DIRECTORY_SEPARATOR) !== 0) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
    exit;
}

if (!is_file($realFile) || !is_readable($realFile)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body><h1>404 Not Found</h1></body></html>';
    exit;
}

// Determine MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($realFile) ?: 'application/octet-stream';

// Determine a safe download filename
$downloadName = basename($filePath);
// Strip any characters that could cause header injection
$downloadName = preg_replace('/[^\w.\-]/', '_', $downloadName);

// Get the order ID for the audit log
$orderStmt = $db->prepare('
    SELECT vo.id as order_id
    FROM applicant_files af
    JOIN applicants a ON a.id = af.applicant_id
    JOIN visa_orders vo ON vo.id = a.order_id
    WHERE af.id = ?
');
$orderStmt->execute([$fileId]);
$orderRow = $orderStmt->fetch();

// T8: Audit the download
auditLog('download_document', 'file', $fileId, [
    'order_id' => $orderRow['order_id'] ?? null,
    'mime' => $mimeType,
    'filename' => $downloadName,
]);

// Stream the file
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($realFile));
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

readfile($realFile);
exit;
