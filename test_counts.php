<?php
require_once 'config/db.php';

$stmt = $pdo->query("SELECT center_id, 
    COUNT(*) as total, 
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN resubmit_count > 0 THEN 1 ELSE 0 END) as resubmitted
    FROM forms WHERE is_archived = 0 GROUP BY center_id");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

print_r($rows);
?>
