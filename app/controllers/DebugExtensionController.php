<?php
/**
 * Debug Controller for Loan Extension
 * Access via: index.php?page=debug-extension&loan_id=62
 */

require_once CORE_PATH . '/Controller.php';

class DebugExtensionController extends Controller
{
    public function index()
    {
        // Enable error display
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        
        echo "<!DOCTYPE html><html><head><title>Loan Extension Debug</title>";
        echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;background:#ffebee;padding:10px;border:2px solid red;margin:10px 0;} .info{background:#e3f2fd;padding:10px;margin:10px 0;border-left:4px solid #2196F3;}</style>";
        echo "</head><body>";
        
        echo "<h1>🔍 Loan Extension Debug Report</h1>";
        echo "<hr>";
        
        // 1. Check constants
        echo "<h2>1. Environment Check</h2>";
        echo "<div class='info'>";
        echo "CORE_PATH: " . (defined('CORE_PATH') ? CORE_PATH : 'NOT DEFINED') . "<br>";
        echo "APP_PATH: " . (defined('APP_PATH') ? APP_PATH : 'NOT DEFINED') . "<br>";
        echo "VIEW_PATH: " . (defined('VIEW_PATH') ? VIEW_PATH : 'NOT DEFINED') . "<br>";
        echo "APP_URL: " . (defined('APP_URL') ? APP_URL : 'NOT DEFINED') . "<br>";
        echo "APP_NAME: " . (defined('APP_NAME') ? APP_NAME : 'NOT DEFINED') . "<br>";
        echo "</div>";
        
        // 2. Check files
        echo "<h2>2. File Existence Check</h2>";
        $files = [
            'LoanModel' => APP_PATH . '/models/LoanModel.php',
            'LoanExtensionController' => APP_PATH . '/controllers/LoanExtensionController.php',
            'View File (extend.php)' => VIEW_PATH . '/loans/extend.php',
            'Main Layout' => VIEW_PATH . '/layouts/main.php',
        ];
        
        echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
        echo "<tr><th>File</th><th>Status</th><th>Path</th></tr>";
        foreach ($files as $name => $path) {
            $exists = file_exists($path);
            $status = $exists ? "<span class='success'>✓ EXISTS</span>" : "<span class='error'>✗ MISSING</span>";
            echo "<tr><td>$name</td><td>$status</td><td><small>$path</small></td></tr>";
        }
        echo "</table>";
        
        // 3. Check if view file is readable
        echo "<h2>3. View File Details</h2>";
        $viewFile = VIEW_PATH . '/loans/extend.php';
        if (file_exists($viewFile)) {
            echo "<div class='success'>✓ View file exists</div>";
            echo "File size: " . filesize($viewFile) . " bytes<br>";
            echo "Readable: " . (is_readable($viewFile) ? 'Yes' : 'No') . "<br>";
            echo "Permissions: " . substr(sprintf('%o', fileperms($viewFile)), -4) . "<br>";
        } else {
            echo "<div class='error'>✗ View file is MISSING at: $viewFile</div>";
            echo "<p><strong>This is likely your problem!</strong></p>";
            echo "<p>You need to upload the file from your local machine:<br>";
            echo "<code>app/views/loans/extend.php</code> → <code>public_html/app/views/loans/extend.php</code></p>";
        }
        
        // 4. Try to load controller
        echo "<h2>4. Controller Loading Test</h2>";
        try {
            require_once APP_PATH . '/models/LoanModel.php';
            echo "<div class='success'>✓ LoanModel loaded</div>";
            
            require_once APP_PATH . '/controllers/LoanExtensionController.php';
            echo "<div class='success'>✓ LoanExtensionController loaded</div>";
            
            // Try to instantiate
            $testController = new LoanExtensionController();
            echo "<div class='success'>✓ Controller instantiated successfully</div>";
            
        } catch (Throwable $e) {
            echo "<div class='error'>";
            echo "<strong>ERROR Loading Controller:</strong><br>";
            echo "Message: " . htmlspecialchars($e->getMessage()) . "<br>";
            echo "File: " . htmlspecialchars($e->getFile()) . "<br>";
            echo "Line: " . $e->getLine() . "<br>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
            echo "</div>";
        }
        
        // 5. Check session
        echo "<h2>5. Session Check</h2>";
        echo "<div class='info'>";
        echo "Session started: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "<br>";
        echo "User ID: " . (Session::get('user_id') ?? 'Not set') . "<br>";
        echo "User Role: " . (Session::get('user_role') ?? 'Not set') . "<br>";
        echo "Logged in: " . (Session::get('logged_in') ? 'Yes' : 'No') . "<br>";
        echo "</div>";
        
        // 6. Test actual form() call
        echo "<h2>6. Form Method Test</h2>";
        $loanId = (int)($_GET['loan_id'] ?? 0);
        
        if ($loanId > 0) {
            echo "<p>Testing with Loan ID: <strong>$loanId</strong></p>";
            
            try {
                // Set up test parameters
                $_GET['loan_id'] = $loanId;
                
                echo "<p>Attempting to call LoanExtensionController->form()...</p>";
                
                require_once APP_PATH . '/models/LoanModel.php';
                require_once APP_PATH . '/controllers/LoanExtensionController.php';
                
                $controller = new LoanExtensionController();
                
                // This will either render the form OR show the error
                echo "<div style='border:2px solid blue; padding:10px; margin:10px 0;'>";
                echo "<strong>Calling form() method now...</strong><br>";
                echo "</div>";
                
                $controller->form();
                
                echo "<div class='success'>If you see this, form() completed without errors!</div>";
                
            } catch (Throwable $e) {
                echo "<div class='error'>";
                echo "<h3>❌ ERROR in form() Method:</h3>";
                echo "<strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
                echo "<strong>File:</strong> " . htmlspecialchars($e->getFile()) . "<br>";
                echo "<strong>Line:</strong> " . $e->getLine() . "<br><br>";
                echo "<strong>Stack Trace:</strong>";
                echo "<pre style='background:#fff;padding:10px;overflow:auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
                echo "</div>";
            }
        } else {
            echo "<p class='error'>⚠️ No loan_id provided. Add <code>&loan_id=62</code> to URL to test with a specific loan.</p>";
        }
        
        echo "<hr>";
        echo "<h2>Summary</h2>";
        echo "<p>If the view file is missing, that's your issue. Upload it from local machine.</p>";
        echo "<p>If there's a PHP error above, that shows the exact problem.</p>";
        
        echo "</body></html>";
        exit;
    }
}
