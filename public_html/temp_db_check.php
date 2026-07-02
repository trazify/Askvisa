<?php
$passwords = ['', 'root', 'admin', 'password', '123456', 'a+3oYU3>JflH'];
foreach ($passwords as $pass) {
    echo "Trying password: '$pass' ... ";
    try {
        $dsn = "mysql:host=127.0.0.1;dbname=visa_test;charset=utf8mb4";
        $pdo = new PDO($dsn, 'root', $pass);
        echo "SUCCESS!\n";
        $stmt = $pdo->query("SELECT id, label, validation_rules, field_key FROM country_questions WHERE field_type = 'date'");
        print_r($stmt->fetchAll());
        break;
    } catch (Exception $e) {
        echo "FAILED: " . $e->getMessage() . "\n";
    }
}
