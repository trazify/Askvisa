<?php
/**
 * CPS Admin — Gated Document Download
 * public_html/cps-admin/fetch_document.php
 *
 * Admin version of fetch_document.php — no agent ownership check,
 * admins can access any file. Still enforces path traversal guards.
 */
require_once __DIR__ . '/auth.php';
cpsRequireLogin();

$db = cpsGetDB();
// Determine gov_id path dynamically to prevent Hostinger subdomain mapping mismatches
$baseDir = '';
$possibleDirs = [
    dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'gov_id', // 2 levels up: public_html/cps-admin/ -> askvisa.in/gov_id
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
function cpsNormalizeStoredFilePath(string $storedPath): string
{
    $filePath = trim($storedPath);
    if ($filePath === '') {
        return '';
    }

    if (str_contains($filePath, 'fetch_file.php')) {
        $parsed = parse_url($filePath);
        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);
            if (isset($queryParams['path'])) {
                $filePath = (string) $queryParams['path'];
            }
        }
    }

    return ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath), DIRECTORY_SEPARATOR);
}

$fileId = (int)($_GET['file_id'] ?? 0);
$pathParam = isset($_GET['path']) ? (string) $_GET['path'] : '';
$filePath = '';

if ($fileId > 0) {
    $stmt = $db->prepare('
        SELECT af.file_path, af.file_type
        FROM applicant_files af
        WHERE af.id = ?
    ');
    $stmt->execute([$fileId]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        exit('404 Not Found');
    }

    $filePath = cpsNormalizeStoredFilePath((string) $row['file_path']);
} elseif ($pathParam !== '') {
    $filePath = cpsNormalizeStoredFilePath(urldecode($pathParam));
}

if ($filePath === '' || strpos($filePath, '..') !== false) {
    http_response_code(404);
    exit('404 Not Found');
}

$fullPath = $baseDir . DIRECTORY_SEPARATOR . $filePath;
$realBase = realpath($baseDir);
$realFile = realpath($fullPath);

if ($realBase === false || $realFile === false || strpos($realFile, $realBase . DIRECTORY_SEPARATOR) !== 0) {
    http_response_code(404);
    exit('404 Not Found');
}

if (!is_file($realFile) || !is_readable($realFile)) {
    http_response_code(404);
    exit('404 Not Found');
}

$finfo        = new finfo(FILEINFO_MIME_TYPE);
$mimeType     = $finfo->file($realFile) ?: 'application/octet-stream';
$downloadName = preg_replace('/[^\w.\-]/', '_', basename($filePath));

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($realFile));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

readfile($realFile);
exit;
