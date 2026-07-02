<?php
// Temporary script to restore Hong Kong visa prices on production database.
// After visiting this page once, please delete it from the server.
require_once 'db.php';

try {
    // 1. Get Hong Kong country ID
    $stmt = $pdo->prepare("SELECT id FROM countries WHERE country_name = 'Hong Kong' LIMIT 1");
    $stmt->execute();
    $country = $stmt->fetch();
    
    if (!$country) {
        die("Error: Hong Kong country not found in database.");
    }
    
    $country_id = $country['id'];
    
    // 2. Revert Standard Processing price to 2999.00 INR
    $stmt = $pdo->prepare("UPDATE visa_types SET price = 2999.00 WHERE country_id = ? AND name LIKE '%Standard%'");
    $stmt->execute([$country_id]);
    
    // 3. Revert Express Processing price to 4999.00 INR
    $stmt = $pdo->prepare("UPDATE visa_types SET price = 4999.00 WHERE country_id = ? AND name LIKE '%Express%'");
    $stmt->execute([$country_id]);
    
    echo "<h1>Database Restored Successfully!</h1>";
    echo "<p>Successfully restored Hong Kong Standard Processing price to 2999.00 INR and Express Processing to 4999.00 INR for Country ID: <strong>$country_id</strong>.</p>";
    
    // 4. Display current values
    $stmt = $pdo->prepare("SELECT name, price, currency, processing_time FROM visa_types WHERE country_id = ?");
    $stmt->execute([$country_id]);
    $types = $stmt->fetchAll();
    
    echo "<h3>Current Hong Kong Visa Types:</h3>";
    echo "<pre>";
    print_r($types);
    echo "</pre>";
    
    echo "<p style='color: red;'><strong>IMPORTANT: Delete this file (update_hk_price.php) from Hostinger now for security.</strong></p>";

} catch (Exception $e) {
    die("Error updating database: " . $e->getMessage());
}
