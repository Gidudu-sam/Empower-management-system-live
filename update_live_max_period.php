<?php
/**
 * Update LIVE Database - Set max_period_months to 24 for all loan products
 */

echo "====================================================\n";
echo "LIVE DATABASE UPDATE - Maximum Loan Period to 24 Months\n";
echo "====================================================\n\n";

// LIVE database credentials - UPDATE THESE if different
$host = 'localhost';
$dbname = 'empower_sacco';  // Replace with your LIVE database name
$username = 'root';          // Replace with your LIVE database username
$password = '';              // Replace with your LIVE database password

echo "Connecting to LIVE database...\n";
echo "Host: $host\n";
echo "Database: $dbname\n\n";

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected successfully!\n\n";
    
    // Show current values
    echo "CURRENT loan product configurations:\n";
    echo "=====================================\n";
    $stmt = $db->query('SELECT lpr.id, lt.name, lpr.max_period_months 
                        FROM loan_product_rules lpr 
                        LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id
                        ORDER BY lpr.id');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf("ID: %-2s | %-35s | Max Period: %2s months\n", 
            $row['id'], 
            $row['name'], 
            $row['max_period_months']
        );
    }
    
    echo "\n";
    echo "Do you want to update ALL products to max_period_months = 24? (yes/no): ";
    $confirm = trim(fgets(STDIN));
    
    if (strtolower($confirm) !== 'yes') {
        echo "\nUpdate cancelled.\n";
        exit(0);
    }
    
    echo "\nUpdating all products to max_period_months = 24...\n";
    
    // Update all products to 24 months
    $updateStmt = $db->prepare('UPDATE loan_product_rules SET max_period_months = 24');
    $updateStmt->execute();
    $rowsAffected = $updateStmt->rowCount();
    
    echo "✓ Updated successfully! ($rowsAffected rows affected)\n\n";
    
    // Show updated values
    echo "UPDATED configurations:\n";
    echo "=====================================\n";
    $stmt = $db->query('SELECT lpr.id, lt.name, lpr.max_period_months 
                        FROM loan_product_rules lpr 
                        LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id
                        ORDER BY lpr.id');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf("ID: %-2s | %-35s | Max Period: %2s months\n", 
            $row['id'], 
            $row['name'], 
            $row['max_period_months']
        );
    }
    
    echo "\n✓ LIVE DATABASE UPDATE COMPLETE!\n";
    
} catch (PDOException $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "1. Database name is correct\n";
    echo "2. Database credentials are correct\n";
    echo "3. Database server is running\n";
    exit(1);
}
