<?php
// Direct update to 24 months for empowermanage_new database
$db = new PDO('mysql:host=localhost;dbname=empowermanage_new', 'root', '');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "Updating empowermanage_new database...\n\n";

// Show before
echo "BEFORE UPDATE:\n";
$stmt = $db->query('SELECT lpr.id, lt.name, lpr.max_period_months FROM loan_product_rules lpr LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id');
while ($row = $stmt->fetch()) {
    echo "  {$row['name']}: {$row['max_period_months']} months\n";
}

// Update
echo "\nUpdating to 24 months...\n";
$db->exec('UPDATE loan_product_rules SET max_period_months = 24');

// Show after
echo "\nAFTER UPDATE:\n";
$stmt = $db->query('SELECT lpr.id, lt.name, lpr.max_period_months FROM loan_product_rules lpr LEFT JOIN loan_types lt ON lt.id = lpr.loan_type_id');
while ($row = $stmt->fetch()) {
    echo "  {$row['name']}: {$row['max_period_months']} months\n";
}

echo "\n✅ DONE! All loan products now allow 24 months.\n";
