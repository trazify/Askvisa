<?php
// Temporary script to change Hong Kong visa prices on the live database.
// Please upload this to public_html/ and visit it in your browser.
// IMPORTANT: Delete this file from Hostinger as soon as you are done testing!

require_once 'db.php';

$action = $_GET['action'] ?? '';

try {
    // 1. Get Hong Kong country ID
    $stmt = $pdo->prepare("SELECT id FROM countries WHERE country_name = 'Hong Kong' LIMIT 1");
    $stmt->execute();
    $country = $stmt->fetch();
    
    if (!$country) {
        die("Error: Hong Kong country not found in database.");
    }
    $country_id = $country['id'];

    // 2. Perform requested action
    if ($action === 'free') {
        $stmt = $pdo->prepare("UPDATE visa_types SET price = 0.00 WHERE country_id = ?");
        $stmt->execute([$country_id]);
        echo "<h2 style='color: green;'>Successfully set all Hong Kong visa prices to 0.00 INR!</h2>";
    } elseif ($action === 'restore') {
        // Restore Standard
        $stmt1 = $pdo->prepare("UPDATE visa_types SET price = 2999.00 WHERE country_id = ? AND name LIKE '%Standard%'");
        $stmt1->execute([$country_id]);
        
        // Restore Express
        $stmt2 = $pdo->prepare("UPDATE visa_types SET price = 4999.00 WHERE country_id = ? AND name LIKE '%Express%'");
        $stmt2->execute([$country_id]);
        
        echo "<h2 style='color: blue;'>Successfully restored Hong Kong visa prices (Standard: 2999.00, Express: 4999.00)!</h2>";
    }

    // 3. Show current pricing status
    $stmt = $pdo->prepare("SELECT id, name, price, currency, processing_time FROM visa_types WHERE country_id = ?");
    $stmt->execute([$country_id]);
    $types = $stmt->fetchAll();

    echo "<h3>Current Hong Kong Visa Prices in Database:</h3>";
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>
            <thead>
                <tr style='background: #f2f2f2;'>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Currency</th>
                    <th>Processing Time</th>
                </tr>
            </thead>
            <tbody>";
    foreach ($types as $t) {
        echo "<tr>
                <td>{$t['id']}</td>
                <td>" . htmlspecialchars($t['name']) . "</td>
                <td><strong>{$t['price']}</strong></td>
                <td>{$t['currency']}</td>
                <td>" . htmlspecialchars($t['processing_time']) . "</td>
              </tr>";
    }
    echo "</tbody></table>";

    // 4. Show quick action links
    echo "<br><h3>Quick Actions:</h3>";
    echo "<p><a href='?action=free' style='padding: 8px 15px; background: #22c55e; color: white; text-decoration: none; border-radius: 4px; font-weight: bold;'>Set Price to 0 (Free)</a></p>";
    echo "<p><a href='?action=restore' style='padding: 8px 15px; background: #3b82f6; color: white; text-decoration: none; border-radius: 4px; font-weight: bold;'>Restore Original Prices</a></p>";
    
    echo "<hr><p style='color: red;'><strong>WARNING: Delete this file (toggle_hk_price.php) from Hostinger as soon as you are finished testing.</strong></p>";

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
