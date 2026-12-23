<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $db = new PDO('mysql:host=localhost;dbname=empowermanage_new', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    print("Connected to empowermanage_new\n");
    
    // Update
    $result = $db->exec('UPDATE loan_product_rules SET max_period_months = 24');
    print("Updated $result rows\n");
    
    // Verify
    $stmt = $db->query('SELECT lt.name, lpr.max_period_months FROM loan_product_rules lpr LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id LIMIT 3');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print("{$row['name']}: {$row['max_period_months']} months\n");
    }
    
    print("\nDONE!\n");
    
} catch (Exception $e) {
    print("ERROR: " . $e->getMessage() . "\n");
}
