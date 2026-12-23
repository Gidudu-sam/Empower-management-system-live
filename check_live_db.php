<?php
/**
 * Check LIVE Database - Maximum Loan Period (Non-interactive version)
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
    $needsUpdate = 0;
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[] = $row;
        $status = $row['max_period_months'] < 24 ? '❌ NEEDS UPDATE' : '✓ OK';
        if ($row['max_period_months'] < 24) {
            $needsUpdate++;
        }
        
        echo sprintf("ID: %-2s | %-35s | Min: %2s | Max: %2s months  %s\n", 
            $row['id'], 
            $row['name'], 
            $row['min_period_months'],
            $row['max_period_months'],
            $status
        );
    }
    
    echo "\n";
    echo "Total products found: " . count($products) . "\n";
    echo "Products needing update: $needsUpdate\n\n";
    
    if ($needsUpdate == 0) {
        echo "✅ All products already allow 24 months or more!\n";
        echo "No update needed.\n";
    } else {
        echo "⚠ WARNING: $needsUpdate product(s) have max period less than 24 months.\n\n";
        echo "To update all products to 24 months, run:\n";
        echo "php update_to_24_months.php\n";
    }
    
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
