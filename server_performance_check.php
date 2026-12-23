<?php
/**
 * Server Performance Diagnostic Tool
 * Check what's making your DirectAdmin server slow
 */

// Measure script execution time
$startTime = microtime(true);

echo "<style>
body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 20px; background: #f5f5f5; }
.card { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
.good { color: green; font-weight: bold; }
.warning { color: orange; font-weight: bold; }
.bad { color: red; font-weight: bold; }
h1 { color: #2c3e50; }
h2 { color: #34495e; border-bottom: 2px solid #3498db; padding-bottom: 5px; }
table { width: 100%; border-collapse: collapse; }
th { background: #34495e; color: white; padding: 10px; text-align: left; }
td { padding: 8px; border-bottom: 1px solid #ddd; }
tr:hover { background: #f9f9f9; }
</style>";

echo "<h1>🔍 Server Performance Diagnostic Report</h1>";

// 1. PHP Configuration
echo "<div class='card'>";
echo "<h2>1. PHP Configuration</h2>";
echo "<table>";
echo "<tr><th>Setting</th><th>Value</th><th>Status</th></tr>";

$phpSettings = [
    'PHP Version' => PHP_VERSION,
    'Memory Limit' => ini_get('memory_limit'),
    'Max Execution Time' => ini_get('max_execution_time') . ' seconds',
    'Upload Max Filesize' => ini_get('upload_max_filesize'),
    'Post Max Size' => ini_get('post_max_size'),
    'Max Input Vars' => ini_get('max_input_vars'),
    'OPcache Enabled' => extension_loaded('Zend OPcache') ? 'Yes' : 'No',
];

foreach ($phpSettings as $setting => $value) {
    $status = '';
    if ($setting == 'Memory Limit') {
        $memVal = (int)$value;
        $status = $memVal >= 256 ? "<span class='good'>✓ Good</span>" : "<span class='warning'>⚠ Low (recommend 256M+)</span>";
    } elseif ($setting == 'Max Execution Time') {
        $timeVal = (int)$value;
        $status = $timeVal >= 60 ? "<span class='good'>✓ Good</span>" : "<span class='warning'>⚠ Low (recommend 60+)</span>";
    } elseif ($setting == 'OPcache Enabled') {
        $status = $value == 'Yes' ? "<span class='good'>✓ Enabled</span>" : "<span class='bad'>✗ Disabled (Enable for speed!)</span>";
    }
    
    echo "<tr><td><strong>$setting</strong></td><td>$value</td><td>$status</td></tr>";
}
echo "</table>";
echo "</div>";

// 2. Database Performance
echo "<div class='card'>";
echo "<h2>2. Database Performance</h2>";

try {
    require_once __DIR__ . '/config/Database.php';
    $db = Database::getInstance()->getConnection();
    
    // Test query speed
    $queryStart = microtime(true);
    $stmt = $db->query("SELECT COUNT(*) FROM members");
    $memberCount = $stmt->fetchColumn();
    $queryTime = (microtime(true) - $queryStart) * 1000;
    
    echo "<table>";
    echo "<tr><th>Metric</th><th>Value</th><th>Status</th></tr>";
    echo "<tr><td><strong>Members Count</strong></td><td>$memberCount</td><td><span class='good'>✓</span></td></tr>";
    echo "<tr><td><strong>Query Response Time</strong></td><td>" . number_format($queryTime, 2) . " ms</td><td>";
    if ($queryTime < 50) {
        echo "<span class='good'>✓ Fast</span>";
    } elseif ($queryTime < 200) {
        echo "<span class='warning'>⚠ Moderate</span>";
    } else {
        echo "<span class='bad'>✗ Slow (needs optimization)</span>";
    }
    echo "</td></tr>";
    
    // Check table sizes
    $stmt = $db->query("
        SELECT 
            table_name,
            ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb,
            table_rows
        FROM information_schema.TABLES
        WHERE table_schema = DATABASE()
        ORDER BY (data_length + index_length) DESC
        LIMIT 10
    ");
    $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "</table>";
    
    echo "<h3>Top 10 Largest Tables:</h3>";
    echo "<table>";
    echo "<tr><th>Table Name</th><th>Size (MB)</th><th>Rows</th></tr>";
    foreach ($tables as $table) {
        echo "<tr><td>{$table['table_name']}</td><td>" . number_format($table['size_mb'], 2) . "</td><td>" . number_format($table['table_rows']) . "</td></tr>";
    }
    echo "</table>";
    
    // Check for missing indexes
    echo "<h3>Index Check:</h3>";
    $stmt = $db->query("
        SELECT 
            table_name,
            COUNT(*) as index_count
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
        GROUP BY table_name
    ");
    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>Table</th><th>Indexes</th><th>Status</th></tr>";
    foreach ($indexes as $idx) {
        $status = $idx['index_count'] > 1 ? "<span class='good'>✓</span>" : "<span class='warning'>⚠ Needs indexes</span>";
        echo "<tr><td>{$idx['table_name']}</td><td>{$idx['index_count']}</td><td>$status</td></tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p class='bad'>Database Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 3. File System Performance
echo "<div class='card'>";
echo "<h2>3. File System</h2>";
echo "<table>";
echo "<tr><th>Check</th><th>Result</th><th>Status</th></tr>";

$appRoot = __DIR__;
$fileCount = 0;
$dirSize = 0;

// Count files
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($appRoot, RecursiveDirectoryIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    $fileCount++;
    $dirSize += $file->getSize();
}

$dirSizeMB = round($dirSize / 1024 / 1024, 2);

echo "<tr><td><strong>Total Files</strong></td><td>$fileCount</td><td><span class='good'>✓</span></td></tr>";
echo "<tr><td><strong>Total Size</strong></td><td>{$dirSizeMB} MB</td><td><span class='good'>✓</span></td></tr>";

// Check writable directories
$writableDirs = ['logs', 'cache', 'uploads', 'temp'];
foreach ($writableDirs as $dir) {
    $path = $appRoot . '/' . $dir;
    if (file_exists($path)) {
        $writable = is_writable($path);
        $status = $writable ? "<span class='good'>✓ Writable</span>" : "<span class='bad'>✗ Not writable</span>";
        echo "<tr><td><strong>$dir/</strong></td><td>" . ($writable ? 'Yes' : 'No') . "</td><td>$status</td></tr>";
    }
}

echo "</table>";
echo "</div>";

// 4. Session Configuration
echo "<div class='card'>";
echo "<h2>4. Session Configuration</h2>";
echo "<table>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td><strong>Session Save Path</strong></td><td>" . session_save_path() . "</td></tr>";
echo "<tr><td><strong>Session Handler</strong></td><td>" . ini_get('session.save_handler') . "</td></tr>";
echo "<tr><td><strong>Session GC Maxlifetime</strong></td><td>" . ini_get('session.gc_maxlifetime') . " seconds</td></tr>";
echo "</table>";
echo "</div>";

// 5. Loaded Extensions
echo "<div class='card'>";
echo "<h2>5. PHP Extensions</h2>";
$extensions = [
    'mysqli' => 'MySQL Support',
    'pdo_mysql' => 'PDO MySQL',
    'mbstring' => 'Multibyte String',
    'openssl' => 'OpenSSL',
    'curl' => 'cURL',
    'gd' => 'GD Image Library',
    'zip' => 'Zip Archive',
    'json' => 'JSON',
    'Zend OPcache' => 'OPcache (Performance)'
];

echo "<table>";
echo "<tr><th>Extension</th><th>Status</th></tr>";
foreach ($extensions as $ext => $desc) {
    $loaded = extension_loaded($ext);
    $status = $loaded ? "<span class='good'>✓ Loaded</span>" : "<span class='bad'>✗ Not Loaded</span>";
    echo "<tr><td><strong>$desc</strong> ($ext)</td><td>$status</td></tr>";
}
echo "</table>";
echo "</div>";

// 6. Server Load Test
echo "<div class='card'>";
echo "<h2>6. Performance Test</h2>";

// CPU test
$cpuStart = microtime(true);
$sum = 0;
for ($i = 0; $i < 1000000; $i++) {
    $sum += $i;
}
$cpuTime = (microtime(true) - $cpuStart) * 1000;

// Memory test
$memStart = memory_get_usage();
$array = [];
for ($i = 0; $i < 10000; $i++) {
    $array[] = str_repeat('x', 100);
}
$memUsed = (memory_get_usage() - $memStart) / 1024 / 1024;

echo "<table>";
echo "<tr><th>Test</th><th>Result</th><th>Status</th></tr>";
echo "<tr><td><strong>CPU Test (1M iterations)</strong></td><td>" . number_format($cpuTime, 2) . " ms</td><td>";
if ($cpuTime < 100) {
    echo "<span class='good'>✓ Fast</span>";
} elseif ($cpuTime < 300) {
    echo "<span class='warning'>⚠ Moderate</span>";
} else {
    echo "<span class='bad'>✗ Slow CPU</span>";
}
echo "</td></tr>";

echo "<tr><td><strong>Memory Allocation Test</strong></td><td>" . number_format($memUsed, 2) . " MB</td><td><span class='good'>✓</span></td></tr>";
echo "<tr><td><strong>Peak Memory Usage</strong></td><td>" . number_format(memory_get_peak_usage() / 1024 / 1024, 2) . " MB</td><td><span class='good'>✓</span></td></tr>";
echo "</table>";
echo "</div>";

// 7. Recommendations
echo "<div class='card'>";
echo "<h2>7. Performance Recommendations</h2>";
echo "<ul>";

$recommendations = [];

if (!extension_loaded('Zend OPcache')) {
    $recommendations[] = "<strong>Enable OPcache</strong> - This can improve performance by 2-3x. Add to php.ini: <code>opcache.enable=1</code>";
}

if ((int)ini_get('memory_limit') < 256) {
    $recommendations[] = "<strong>Increase memory_limit</strong> - Current: " . ini_get('memory_limit') . ". Recommended: 256M or higher";
}

if ((int)ini_get('max_execution_time') < 60) {
    $recommendations[] = "<strong>Increase max_execution_time</strong> - For reports and batch operations, increase to 60+ seconds";
}

$recommendations[] = "<strong>Add Database Indexes</strong> - Ensure all foreign keys and frequently queried columns have indexes";
$recommendations[] = "<strong>Enable Browser Caching</strong> - Set proper cache headers for static assets (CSS, JS, images)";
$recommendations[] = "<strong>Minimize Database Queries</strong> - Use query optimization and avoid N+1 query problems";
$recommendations[] = "<strong>Use CDN</strong> - For static assets like Bootstrap, jQuery, use CDN instead of local files";
$recommendations[] = "<strong>Compress Output</strong> - Enable gzip compression in Apache/PHP";

foreach ($recommendations as $rec) {
    echo "<li>$rec</li>";
}

echo "</ul>";
echo "</div>";

// Total execution time
$totalTime = (microtime(true) - $startTime) * 1000;
echo "<div class='card'>";
echo "<h2>Summary</h2>";
echo "<p><strong>This diagnostic page loaded in:</strong> " . number_format($totalTime, 2) . " ms</p>";
if ($totalTime < 500) {
    echo "<p class='good'>✓ Your server is performing well!</p>";
} elseif ($totalTime < 2000) {
    echo "<p class='warning'>⚠ Moderate performance. See recommendations above.</p>";
} else {
    echo "<p class='bad'>✗ Slow performance detected. Optimization needed!</p>";
}
echo "</div>";

echo "<p style='text-align:center; color:#95a5a6; margin-top:30px;'>";
echo "<small>Performance Diagnostic Tool v1.0</small>";
echo "</p>";
