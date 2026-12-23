<?php
/**
 * Quick diagnostic to test admin delete permissions
 * Place this in your webroot and access it while logged in as System Administrator
 */

// Start session to check current user
session_start();

echo "<h1>Delete Permission Diagnostic</h1>";
echo "<hr>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ Not logged in. Please log in first.</p>";
    exit;
}

echo "<h2>Current User Information:</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Session Variable</th><th>Value</th></tr>";
echo "<tr><td>user_id</td><td>" . ($_SESSION['user_id'] ?? 'Not set') . "</td></tr>";
echo "<tr><td>user_name</td><td>" . ($_SESSION['user_name'] ?? 'Not set') . "</td></tr>";
echo "<tr><td>user_role</td><td><strong>" . ($_SESSION['user_role'] ?? 'Not set') . "</strong></td></tr>";
echo "<tr><td>user_email</td><td>" . ($_SESSION['user_email'] ?? 'Not set') . "</td></tr>";
echo "</table>";

echo "<hr>";

$userRole = $_SESSION['user_role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;

echo "<h2>Permission Check:</h2>";

// Simulate the permission check
$isSystemAdmin = ($userRole === 'System Administrator');

if ($isSystemAdmin) {
    echo "<p style='color: green; font-size: 18px;'>";
    echo "✅ <strong>You are a System Administrator</strong><br>";
    echo "You should be able to delete loans and repayments you created.";
    echo "</p>";
} else {
    echo "<p style='color: orange; font-size: 18px;'>";
    echo "⚠️ <strong>You are NOT a System Administrator</strong><br>";
    echo "Current role: <strong>$userRole</strong><br>";
    echo "You will NOT be able to delete your own transactions.";
    echo "</p>";
}

echo "<hr>";

echo "<h2>Expected Behavior:</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Action</th><th>System Administrator</th><th>Other Roles</th></tr>";
echo "<tr><td>Delete own loan repayment</td><td style='background: #d4edda;'>✅ Allowed (logged)</td><td style='background: #f8d7da;'>❌ Blocked</td></tr>";
echo "<tr><td>Delete own loan</td><td style='background: #d4edda;'>✅ Allowed (logged)</td><td style='background: #f8d7da;'>❌ Blocked</td></tr>";
echo "<tr><td>Delete others' transactions</td><td style='background: #d4edda;'>✅ Allowed</td><td style='background: #d4edda;'>✅ Allowed</td></tr>";
echo "</table>";

echo "<hr>";

echo "<h2>What to Test:</h2>";
echo "<ol>";
echo "<li>Try deleting a <strong>loan repayment</strong> that you (user ID $userId) recorded</li>";
echo "<li>Try deleting a <strong>loan</strong> that you (user ID $userId) disbursed</li>";
echo "<li>Check the error log for audit entries with <code>AUDIT [ADMIN-OVERRIDE]</code></li>";
echo "</ol>";

echo "<hr>";

echo "<h2>Files That Were Modified:</h2>";
echo "<ul>";
echo "<li><code>app/services/JournalService.php</code> - Added admin bypass</li>";
echo "<li><code>app/models/RepaymentModel.php</code> - Insurance reset + user role</li>";
echo "<li><code>app/controllers/RepaymentController.php</code> - Pass user role</li>";
echo "<li><code>app/models/LoanModel.php</code> - Accept user role</li>";
echo "<li><code>app/controllers/LoanController.php</code> - Pass user role</li>";
echo "<li>+ live code duplicates</li>";
echo "</ul>";

echo "<hr>";
echo "<p><a href='index.php?page=loans'>← Go to Loans</a> | <a href='index.php?page=repayments'>Go to Repayments →</a></p>";
?>
