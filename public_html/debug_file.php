<?php
require_once __DIR__ . '/cps-admin/auth.php';
cpsRequireLogin();

$db = cpsGetDB();
$baseDir  = dirname($_SERVER['DOCUMENT_ROOT']) . DIRECTORY_SEPARATOR . 'gov_id';

function cpsNormalizeStoredFilePath(string $storedPath): string
{
    $filePath = trim($storedPath);
    if ($filePath === '') return '';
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
echo "<pre>";
echo "BaseDir: " . $baseDir . "\n";
echo "RealBase: " . var_export(realpath($baseDir), true) . "\n";

if ($fileId > 0) {
    $stmt = $db->prepare('SELECT af.file_path, af.file_type FROM applicant_files af WHERE af.id = ?');
    $stmt->execute([$fileId]);
    $row = $stmt->fetch();
    if (!$row) {
        die("File ID $fileId not found in DB.");
    }
    echo "Stored File Path in DB: " . $row['file_path'] . "\n";
    $filePath = cpsNormalizeStoredFilePath((string) $row['file_path']);
    echo "Normalized File Path: " . $filePath . "\n";
    
    $fullPath = $baseDir . DIRECTORY_SEPARATOR . $filePath;
    echo "FullPath: " . $fullPath . "\n";
    $realBase = realpath($baseDir);
    $realFile = realpath($fullPath);
    echo "RealFile: " . var_export($realFile, true) . "\n";
    
    if ($realBase === false) echo "Check Failed: realBase is false\n";
    if ($realFile === false) echo "Check Failed: realFile is false (File does not exist on disk at that location)\n";
    if ($realFile !== false && $realBase !== false && strpos($realFile, $realBase . DIRECTORY_SEPARATOR) !== 0) {
        echo "Check Failed: Path traversal check failed. RealFile ($realFile) does not start with RealBase + slash ($realBase" . DIRECTORY_SEPARATOR . ")\n";
    }
    
    if (is_file($fullPath)) {
        echo "is_file(fullPath): true\n";
    } else {
        echo "is_file(fullPath): false\n";
    }
    
    if (is_readable($fullPath)) {
        echo "is_readable(fullPath): true\n";
    } else {
        echo "is_readable(fullPath): false\n";
    }
} else {
    echo "Provide a file_id via URL parameter, e.g. debug_file.php?file_id=8\n";
}
echo "</pre>";
