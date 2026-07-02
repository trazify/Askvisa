<?php
require 'db.php';

echo "<h2>Starting Questionnaire Database Update v3...</h2>";

try {
    $stmt = $pdo->query("SELECT * FROM country_questions");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $updatedCount = 0;

    foreach ($questions as $q) {
        $id = $q['id'];
        $field_key = strtolower($q['field_key']);
        $label = strtolower($q['label']);
        $field_type = $q['field_type'];
        
        $rules = [];
        if (!empty($q['validation_rules']) && $q['validation_rules'] !== 'null') {
            $parsed = json_decode($q['validation_rules'], true);
            if (is_array($parsed)) {
                $rules = $parsed;
            }
        }
        
        $is_required = $q['is_required'];
        $changed = false;

        // 1. Validate Emergency Contact Name & Relation (no numbers/special characters)
        if (strpos($field_key, 'emergency') !== false || strpos($label, 'emergency') !== false) {
            $rules['required'] = true;
            $is_required = 1;
            $changed = true;
            
            // Check if it's name or relation
            if (strpos($field_key, 'name') !== false || strpos($label, 'name') !== false ||
                strpos($field_key, 'relation') !== false || strpos($label, 'relation') !== false || strpos($label, 'relationship') !== false) {
                
                $rules['regex'] = '^[A-Za-z\s]+$';
                $rules['error_message'] = 'Emergency contact name and relation must contain only letters and spaces.';
                echo "<p style='color:orange;'>Adding alphabet validation to Emergency Contact Name/Relation ID $id ($field_key).</p>";
            }
        }

        // 2. Ensure all departure/exit dates have cross_field_rule = after_arrival
        if (($field_type === 'date' || strpos($field_key, 'date') !== false) && 
            (strpos($field_key, 'departure') !== false || strpos($field_key, 'exit') !== false || 
             strpos($label, 'departure') !== false || strpos($label, 'exit') !== false)) {
            
            $rules['cross_field_rule'] = 'after_arrival';
            $rules['required'] = true;
            $is_required = 1;
            $changed = true;
            echo "<p style='color:purple;'>Ensuring cross-field rule for Departure/Exit Date ID $id ($field_key).</p>";
        }

        if ($changed) {
            $json_rules = json_encode($rules, JSON_UNESCAPED_SLASHES);
            $update_stmt = $pdo->prepare("UPDATE country_questions SET validation_rules = ?, is_required = ? WHERE id = ?");
            $update_stmt->execute([$json_rules, $is_required, $id]);
            $updatedCount++;
        }
    }

    echo "<h3>Successfully updated $updatedCount questions in the database.</h3>";
} catch (Exception $e) {
    echo "<h3 style='color:red;'>Error updating database: " . $e->getMessage() . "</h3>";
}
?>
