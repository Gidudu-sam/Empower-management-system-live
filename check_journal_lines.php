<?php
$mysqli = new mysqli('localhost', 'root', '', 'empowermanage_new');
if ($mysqli->connect_error) die('Connection failed: ' . $mysqli->connect_error);

// Check if journal_lines table exists
$result = $mysqli->query("SHOW TABLES LIKE 'journal_lines'");
echo 'journal_lines table exists: ' . ($result->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;

if ($result->num_rows > 0) {
    // Get structure
    echo PHP_EOL . 'Table structure:' . PHP_EOL;
    $result = $mysqli->query('DESCRIBE journal_lines');
    while ($row = $result->fetch_assoc()) {
        echo '  ' . $row['Field'] . ' - ' . $row['Type'] . PHP_EOL;
    }
    
    // Get count
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM journal_lines');
    $row = $result->fetch_assoc();
    echo PHP_EOL . 'Total rows: ' . $row['cnt'] . PHP_EOL;
    
    // Check for account 3010 entries
    echo PHP_EOL . 'Checking for account 3010 (Share Capital) entries:' . PHP_EOL;
    $result = $mysqli->query("
        SELECT jl.*, je.journal_number, je.entry_date 
        FROM journal_lines jl
        JOIN journal_entries je ON je.id = jl.journal_entry_id
        WHERE jl.account_id = 24
        ORDER BY je.entry_date DESC
        LIMIT 5
    ");
    echo 'Found ' . $result->num_rows . ' entries for account 3010' . PHP_EOL;
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
}

$mysqli->close();
