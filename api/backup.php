<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin']);

// Very basic backup script
$filename = "backup_" . date("Y-m-d_H-i-s") . ".sql";

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Fetch all tables
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    // Structure
    $res = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
    echo "\n\n" . $res['Create Table'] . ";\n\n";
    
    // Data
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $cols = array_keys($row);
        $vals = array_map(function($v) use ($pdo) {
            return $v === null ? 'NULL' : $pdo->quote($v);
        }, array_values($row));
        
        echo "INSERT INTO `$table` (`" . implode("`, `", $cols) . "`) VALUES (" . implode(", ", $vals) . ");\n";
    }
}
exit;
