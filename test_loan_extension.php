<?php
// Direct test of loan extension controller
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Setup required constants
define('CORE_PATH', __DIR__ . '/core');
define('APP_PATH', __DIR__ . '/app');
define('VIEW_PATH', __DIR__ . '/app/views');
define('APP_URL', 'http://localhost/empower%20management-sys.live');
define('APP_NAME', 'Empower');

// Start session
session_start();

// Load required files
require_once 'core/Database.php';
require_once 'core/Model.php';
require_once 'core/Controller.php';
require_once 'core/Session.php';

// Simulate logged in System Administrator
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'System Administrator';
$_SESSION['user_role'] = 'System Administrator';
$_SESSION['user_email'] = 'admin@test.com';
$_SESSION['logged_in'] = true;

// Set test loan ID
$_GET['loan_id'] = 62;

try {
    require_once 'app/models/LoanModel.php';
    require_once 'app/controllers/LoanExtensionController.php';
    
    $controller = new LoanExtensionController();
    $controller->form();
    
} catch (Throwable $e) {
    echo "<h1 style='color:red;'>ERROR</h1>";
    echo "<pre style='background:#ffebee;padding:20px;border:2px solid red;'>";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "\n\n";
    echo "File: " . htmlspecialchars($e->getFile()) . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    echo "Stack Trace:\n" . htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}
?>
