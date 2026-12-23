<?php
/**
 * Debug script for loan extension - shows actual error
 * Access this at: yourdomain.com/debug_extension.php?loan_id=62
 */

// Enable all error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h1>Loan Extension Debug</h1>";
echo "<hr>";

// Check if constants are defined
echo "<h2>1. Checking Constants:</h2>";
echo "CORE_PATH defined: " . (defined('CORE_PATH') ? '✓ ' . CORE_PATH : '✗ NOT DEFINED') . "<br>";
echo "APP_PATH defined: " . (defined('APP_PATH') ? '✓ ' . APP_PATH : '✗ NOT DEFINED') . "<br>";
echo "VIEW_PATH defined: " . (defined('VIEW_PATH') ? '✓ ' . VIEW_PATH : '✗ NOT DEFINED') . "<br>";
echo "APP_URL defined: " . (defined('APP_URL') ? '✓ ' . APP_URL : '✗ NOT DEFINED') . "<br>";
echo "APP_NAME defined: " . (defined('APP_NAME') ? '✓ ' . APP_NAME : '✗ NOT DEFINED') . "<br>";

// If not defined, define them (for live server)
if (!defined('CORE_PATH')) define('CORE_PATH', __DIR__ . '/core');
if (!defined('APP_PATH')) define('APP_PATH', __DIR__ . '/app');
if (!defined('VIEW_PATH')) define('VIEW_PATH', __DIR__ . '/app/views');
if (!defined('APP_URL')) define('APP_URL', 'https://empowermanagementsystem.com');
if (!defined('APP_NAME')) define('APP_NAME', 'Empower');

echo "<hr>";

// Check if files exist
echo "<h2>2. Checking Required Files:</h2>";
$files = [
    'Database' => CORE_PATH . '/Database.php',
    'Model' => CORE_PATH . '/Model.php',
    'Controller' => CORE_PATH . '/Controller.php',
    'Session' => CORE_PATH . '/Session.php',
    'LoanModel' => APP_PATH . '/models/LoanModel.php',
    'LoanExtensionController' => APP_PATH . '/controllers/LoanExtensionController.php',
    'View File' => VIEW_PATH . '/loans/extend.php',
];

foreach ($files as $name => $path) {
    $exists = file_exists($path);
    echo "$name: " . ($exists ? '✓ EXISTS' : '✗ MISSING') . " ($path)<br>";
}

echo "<hr>";

// Try to load the files
echo "<h2>3. Loading Files:</h2>";
try {
    require_once CORE_PATH . '/Database.php';
    echo "✓ Database.php loaded<br>";
    
    require_once CORE_PATH . '/Model.php';
    echo "✓ Model.php loaded<br>";
    
    require_once CORE_PATH . '/Controller.php';
    echo "✓ Controller.php loaded<br>";
    
    require_once CORE_PATH . '/Session.php';
    echo "✓ Session.php loaded<br>";
    
    require_once APP_PATH . '/models/LoanModel.php';
    echo "✓ LoanModel.php loaded<br>";
    
    require_once APP_PATH . '/controllers/LoanExtensionController.php';
    echo "✓ LoanExtensionController.php loaded<br>";
    
} catch (Throwable $e) {
    echo "<div style='color:red; background:#ffebee; padding:20px; border:2px solid red;'>";
    echo "<strong>ERROR Loading Files:</strong><br>";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "File: " . htmlspecialchars($e->getFile()) . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    echo "</div>";
    exit;
}

echo "<hr>";

// Check database connection
echo "<h2>4. Checking Database Connection:</h2>";
try {
    $db = Database::getInstance()->getConnection();
    echo "✓ Database connection successful<br>";
    echo "Database: Connected to MySQL<br>";
} catch (Throwable $e) {
    echo "<div style='color:red;'>✗ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";

// Try to instantiate controller
echo "<h2>5. Creating Controller Instance:</h2>";
try {
    session_start();
    $_SESSION['user_id'] = 1;
    $_SESSION['user_role'] = 'System Administrator';
    $_SESSION['logged_in'] = true;
    
    $controller = new LoanExtensionController();
    echo "✓ LoanExtensionController created successfully<br>";
    
    echo "<hr>";
    echo "<h2>6. Testing form() Method:</h2>";
    echo "Attempting to call form() method with loan_id from URL...<br>";
    
    // This will show the actual error if there is one
    $controller->form();
    
} catch (Throwable $e) {
    echo "<div style='color:red; background:#ffebee; padding:20px; border:2px solid red; margin-top:20px;'>";
    echo "<h3>ERROR in Controller:</h3>";
    echo "<strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
    echo "<strong>File:</strong> " . htmlspecialchars($e->getFile()) . "<br>";
    echo "<strong>Line:</strong> " . $e->getLine() . "<br><br>";
    echo "<strong>Stack Trace:</strong><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>Debug completed.</strong> If you see this message, check the errors above.</p>";
?>
