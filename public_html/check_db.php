<?php
try {
    $pdo = new PDO("mysql:host=askvisa.in;dbname=u261509590_askvisa_group", "u261509590_askvisa", "a+3oYU3>JflH");
    echo "CONNECTED TO REMOTE DB!\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
