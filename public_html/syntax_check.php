<?php
// Syntax checker - upload this, visit it, then delete it
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if we can include just the top of index.php
$file = __DIR__ . '/index.php';
$output = shell_exec('php -l ' . escapeshellarg($file) . ' 2>&1');
if ($output) {
    echo "<pre>PHP lint result:\n" . htmlspecialchars($output) . "</pre>";
} else {
    echo "<p>shell_exec not available. Trying eval approach...</p>";
}

// Basic file info
echo "<p>index.php size: " . filesize($file) . " bytes</p>";
echo "<p>PHP version: " . phpversion() . "</p>";
echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";

// Check for non-ASCII bytes
$content = file_get_contents($file);
$nonAscii = [];
for ($i = 0; $i < strlen($content); $i++) {
    if (ord($content[$i]) > 127) {
        $nonAscii[] = "byte " . $i . " = " . ord($content[$i]) . " (line ~" . (substr_count(substr($content, 0, $i), "\n") + 1) . ")";
        if (count($nonAscii) >= 20) break;
    }
}
if ($nonAscii) {
    echo "<p><strong>Non-ASCII bytes found:</strong></p><pre>" . implode("\n", $nonAscii) . "</pre>";
} else {
    echo "<p>No non-ASCII bytes found in index.php - file is clean ASCII.</p>";
}
?>
