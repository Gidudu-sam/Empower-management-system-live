<?php
/**
 * Check and Update LIVE Database - Maximum Loan Period
 * Database: empowermanage_new
 */

echo "============================================================\n";
echo "LIVE DATABASE CHECK - Loan Repayment Period Configuration\n";
echo "Database: empowermanage_new\n";
echo "============================================================\n\n";

// LIVE database credentials
$host = 'localhost';
$dbname = 'empowermanage_new';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected to database: $dbname\n\n";
    
    // Check current loan product configurations
    echo "CURRENT Loan Product Configurations:\n";
    echo "=====================================\n";
    $stmt = $db->query('SELECT lpr.id, lt.name, lpr.min_period_months, lpr.max_period_months 
                        FROM loan_product_rules lpr 
                        LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id
                        ORDER BY lpr.id');
    
    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[] = $row;
        echo sprintf("ID: %-2s | %-35s | Min: %2s months | Max: %2s months\n", 
            $row['id'], 
            $row['name'], 
            $row['min_period_months'],
            $row['max_period_months']
        );
    }
    
    echo "\n";
    echo "Total products found: " . count($products) . "\n\n";
    
    // Check if any product has max less than 24
    $needsUpdate = false;
    foreach ($products as $product) {
        if ($product['max_period_months'] < 24) {
            $needsUpdate = true;
            break;
        }
    }
    
    if (!$needsUpdate) {
        echo "✓ All products already allow 24 months or more!\n";
        echo "No update needed.\n";
        exit(0);
    }
    
    // Prompt for update
    echo "Some products have max period less than 24 months.\n";
    echo "\nDo you want to UPDATE ALL products to allow 24 months maximum? (yes/no): ";
    $handle = fopen("php://stdin", "r");
    $confirm = trim(fgets($handle));
    fclose($handle);
    
    if (strtolower($confirm) !== 'yes') {
        echo "\n❌ Update cancelled by user.\n";
        exit(0);
    }
    
    echo "\n⚙ Updating all products to max_period_months = 24...\n";
    
    // Perform the update
    $updateStmt = $db->prepare('UPDATE loan_product_rules SET max_period_months = 24');
    $updateStmt->execute();
    $rowsAffected = $updateStmt->rowCount();
    
    echo "✓ Update completed! ($rowsAffected rows affected)\n\n";
    
    // Show updated values
    echo "UPDATED Loan Product Configurations:\n";
    echo "=====================================\n";
    $stmt = $db->query('SELECT lpr.id, lt.name, lpr.min_period_months, lpr.max_period_months 
                        FROM loan_product_rules lpr 
                        LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id
                        ORDER BY lpr.id');
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf("ID: %-2s | %-35s | Min: %2s months | Max: %2s months\n", 
            $row['id'], 
            $row['name'], 
            $row['min_period_months'],
            $row['max_period_months']
        );
    }
    
    echo "\n";
    echo "✅ SUCCESS! All loan products now allow up to 24 months repayment period.\n";
    echo "\n";
    echo "What this means:\n";
    echo "- You can now record Normal Loans for up to 24 months\n";
    echo "- Business Loans can be up to 24 months\n";
    echo "- All other loan products updated to 24 months maximum\n";
    echo "- Refresh your loan form page to see the changes\n";
    
} catch (PDOException $e) {
    echo "\n❌ DATABASE ERROR: " . $e->getMessage() . "\n\n";
    
    if (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "Authentication failed. Please check:\n";
        echo "- Database username: $username\n";
        echo "- Database password\n";
    } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "Database '$dbname' not found. Please check the database name.\n";
    } else {
        echo "Please check:\n";
        echo "1. MySQL server is running\n";
        echo "2. Database name is correct: $dbname\n";
        echo "3. You have permission to access this database\n";
    }
    exit(1);
}
