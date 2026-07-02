<?php
/**
 * Web-based DB Migrator for Singapore Visa Types.
 * Solves foreign key constraints and Hostinger execution privilege issues.
 */

// Allow this script to run in browser
require_once __DIR__ . '/auth.php'; // loads DB config and helper functions

try {
    $db = getDB();
    
    // 1. Get Singapore country ID
    $stmt = $db->prepare("SELECT id FROM countries WHERE country_name = 'Singapore' LIMIT 1");
    $stmt->execute();
    $country = $stmt->fetch();
    if (!$country) {
        die("<h2>Error: Country 'Singapore' not found in database.</h2>");
    }
    $country_id = $country['id'];
    
    // 2. Define the 7 real visa types
    $new_types = [
        ['name' => 'Tourist Visa - Bangalore Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '7 working days'],
        ['name' => 'Business Visa - Delhi Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '6 working days'],
        ['name' => 'Singapore - Arrival Card', 'price' => 590.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '1 working day'],
        ['name' => 'Tourist Visa - Delhi Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '6 working days'],
        ['name' => 'Tourist Visa - Kolkata Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '8 working days'],
        ['name' => 'Business Visa - Kolkata Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '8 working days'],
        ['name' => 'Tourist Visa - Mumbai Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '10 working days']
    ];
    
    // 3. Fetch existing visa types for Singapore
    $stmt = $db->prepare("SELECT id, name FROM visa_types WHERE country_id = ? ORDER BY id");
    $stmt->execute([$country_id]);
    $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $updated_count = 0;
    $inserted_count = 0;
    $deleted_count = 0;
    $renamed_count = 0;
    
    $db->beginTransaction();
    
    // 4. Update existing records or insert new ones
    for ($i = 0; $i < count($new_types); $i++) {
        $data = $new_types[$i];
        if (isset($existing[$i])) {
            // Update existing row (preserves the ID so foreign keys don't break!)
            $id = $existing[$i]['id'];
            $update_stmt = $db->prepare("UPDATE visa_types SET name = ?, price = ?, currency = ?, description = ?, processing_time = ? WHERE id = ?");
            $update_stmt->execute([
                $data['name'],
                $data['price'],
                $data['currency'],
                $data['description'],
                $data['processing_time'],
                $id
            ]);
            $updated_count++;
        } else {
            // Insert new row if we have more new types than existing ones
            $insert_stmt = $db->prepare("INSERT INTO visa_types (country_id, name, price, currency, description, processing_time) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_stmt->execute([
                $country_id,
                $data['name'],
                $data['price'],
                $data['currency'],
                $data['description'],
                $data['processing_time']
            ]);
            $inserted_count++;
        }
    }
    
    // 5. Clean up excess records (if there are more than 7 old ones)
    if (count($existing) > count($new_types)) {
        for ($i = count($new_types); $i < count($existing); $i++) {
            $id = $existing[$i]['id'];
            try {
                // Try to delete excess row
                $delete_stmt = $db->prepare("DELETE FROM visa_types WHERE id = ?");
                $delete_stmt->execute([$id]);
                $deleted_count++;
            } catch (PDOException $e) {
                // If it fails (due to a foreign key constraint), rename it to deprecate instead of failing
                $rename_stmt = $db->prepare("UPDATE visa_types SET name = CONCAT(name, ' (Deprecated)') WHERE id = ?");
                $rename_stmt->execute([$id]);
                $renamed_count++;
            }
        }
    }
    
    $db->commit();
    
    // Output UI
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Singapore Visa Types Migration</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #0f172a; color: #f8fafc; padding: 40px; }
            .card { background-color: #1e293b; border-radius: 12px; padding: 32px; max-width: 600px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); border: 1px solid #334155; }
            h1 { color: #38bdf8; margin-top: 0; }
            .stat { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #334155; }
            .stat:last-of-type { border-bottom: none; }
            .label { font-weight: 600; color: #94a3b8; }
            .val { font-family: monospace; font-size: 1.1em; color: #34d399; }
            .warning { background-color: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #fca5a5; padding: 16px; border-radius: 6px; margin-top: 24px; font-size: 0.95em; }
        </style>
    </head>
    <body>
        <div class='card'>
            <h1>Migration Successful!</h1>
            <p>Singapore visa types updated correctly without breaking any database constraints.</p>
            
            <div class='stat'>
                <span class='label'>Updated existing rows:</span>
                <span class='val'>$updated_count</span>
            </div>
            <div class='stat'>
                <span class='label'>Inserted new rows:</span>
                <span class='val'>$inserted_count</span>
            </div>
            <div class='stat'>
                <span class='label'>Deleted excess rows:</span>
                <span class='val'>$deleted_count</span>
            </div>";
            if ($renamed_count > 0) {
                echo "
                <div class='stat'>
                    <span class='label'>Renamed to Deprecated (in use):</span>
                    <span class='val'>$renamed_count</span>
                </div>";
            }
    echo "
            <div class='warning'>
                <strong>SECURITY ACTION REQUIRED:</strong> Please delete this file (<code>b2b/migrate_singapore.php</code>) from your server immediately to prevent unauthorized access.
            </div>
        </div>
    </body>
    </html>";
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "<h1>Migration Failed!</h1>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
