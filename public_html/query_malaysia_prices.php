<?php
require 'db.php';
try {
    // Find country ID of Malaysia
    $stmt = $pdo->prepare("SELECT id, country_name FROM countries WHERE country_name LIKE '%Malaysia%'");
    $stmt->execute();
    $countries = $stmt->fetchAll();
    echo "COUNTRIES:\n";
    print_r($countries);
    
    if (!empty($countries)) {
        $country_ids = array_column($countries, 'id');
        $in_clause = implode(',', array_fill(0, count($country_ids), '?'));
        
        $stmt2 = $pdo->prepare("SELECT * FROM visa_types WHERE country_id IN ($in_clause)");
        $stmt2->execute($country_ids);
        $types = $stmt2->fetchAll();
        echo "\nVISA TYPES:\n";
        print_r($types);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
