<?php
require_once 'config/db.php';
$tables = ['volunteers', 'forms', 'distribution_records'];
foreach ($tables as $t) {
    echo "--- Table: $t ---\n";
    $stmt = $pdo->query("DESCRIBE $t");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['Field']} - {$row['Type']} - Null: {$row['Null']} - Key: {$row['Key']}\n";
    }
}
