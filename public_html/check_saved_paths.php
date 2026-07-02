<?php
require 'db.php';
try {
    $stmt = $pdo->prepare("SELECT * FROM applicant_files ORDER BY id DESC LIMIT 5");
    $stmt->execute();
    $files = $stmt->fetchAll();
    echo "APPLICANT FILES:\n";
    print_r($files);
    
    $stmt2 = $pdo->prepare("SELECT * FROM visa_orders ORDER BY id DESC LIMIT 5");
    $stmt2->execute();
    $orders = $stmt2->fetchAll();
    echo "\nVISA ORDERS:\n";
    print_r($orders);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
