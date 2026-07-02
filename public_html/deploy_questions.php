<?php
// ============================================================
// Live Deployment Helper Script for Hostinger
// Upload this file and add_country_questions.sql to public_html
// Load in browser: https://your-domain.com/deploy_questions.php
// IMPORTANT: Delete both files immediately after execution!
// ============================================================

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Live Question Deployment Tool</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0f172a; color: #e2e8f0; padding: 2rem; max-width: 900px; margin: 0 auto; }
        h1 { color: #38bdf8; border-bottom: 1px solid #334155; padding-bottom: 0.5rem; }
        .success { color: #4ade80; font-weight: bold; }
        .error { color: #f87171; font-weight: bold; background: #451a03; padding: 0.5rem; border-radius: 4px; border: 1px solid #7c2d12; margin: 0.5rem 0; }
        .warning { color: #fbbf24; background: #78350f; padding: 1rem; border-radius: 6px; border: 1px solid #d97706; margin-bottom: 1.5rem; }
        pre { background: #1e293b; padding: 1rem; border-radius: 6px; overflow-x: auto; border: 1px solid #334155; font-size: 0.875rem; }
        .stats { background: #1e293b; padding: 1rem; border-radius: 6px; border: 1px solid #334155; margin-top: 1.5rem; }
    </style>
</head>
<body>
    <h1>Live Question Deployment Tool</h1>";

echo "<div class='warning'>
    <strong>⚠️ SECURITY WARNING:</strong> This script executes direct database queries. 
    Make sure to <strong>DELETE</strong> both <code>deploy_questions.php</code> and <code>add_country_questions.sql</code> from your server immediately after running them!
</div>";

$sqlFile = __DIR__ . '/add_country_questions.sql';

if (!file_exists($sqlFile)) {
    echo "<p class='error'>Error: <code>add_country_questions.sql</code> not found in the same directory.</p>";
    echo "</body></html>";
    exit;
}

try {
    $sqlContent = file_get_contents($sqlFile);
    
    // Remove SQL comments
    $sqlContent = preg_replace('/--.*$/m', '', $sqlContent);
    
    // Remove START TRANSACTION and COMMIT — PHP handles the transaction
    $sqlContent = preg_replace('/\bSTART\s+TRANSACTION\b/i', '', $sqlContent);
    $sqlContent = preg_replace('/\bCOMMIT\b/i', '', $sqlContent);
    
    // Split queries by semicolon
    $queries = explode(';', $sqlContent);
    
    $successCount = 0;
    $errorCount = 0;
    
    echo "<h3>Executing Database Transaction...</h3>";
    echo "<pre>";
    
    $pdo->beginTransaction();
    
    foreach ($queries as $index => $query) {
        $trimmedQuery = trim($query);
        if (empty($trimmedQuery)) {
            continue;
        }
        
        try {
            $pdo->exec($trimmedQuery);
            $successCount++;
            // Print a snippet of the query for tracking
            $snippet = substr($trimmedQuery, 0, 80) . (strlen($trimmedQuery) > 80 ? '...' : '');
            echo "<span class='success'>[OK]</span> " . htmlspecialchars($snippet) . "\n";
        } catch (Exception $e) {
            $errorCount++;
            echo "<span class='error'>[ERROR] Query " . ($index + 1) . " failed: " . htmlspecialchars($e->getMessage()) . "</span>\n";
            echo "Failed Query: " . htmlspecialchars($trimmedQuery) . "\n\n";
            
            // Rollback the transaction on failure
            $pdo->rollBack();
            echo "</pre>";
            echo "<div class='error'><strong>Deployment Failed:</strong> Transaction rolled back successfully to prevent database corruption. Please fix the error above and try again.</div>";
            echo "</body></html>";
            exit;
        }
    }
    
    $pdo->commit();
    echo "</pre>";
    
    echo "<div class='stats'>";
    echo "<h3>Deployment Status: Success!</h3>";
    echo "<p>Total Queries Executed Successfully: <span class='success'>$successCount</span></p>";
    echo "<p>Errors Encountered: <strong>$errorCount</strong></p>";
    echo "<p style='color: #38bdf8;'>Visa questions for Singapore, Vietnam, and Dubai are now live!</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p class='error'>Transaction/Execution Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body>
</html>";
?>
