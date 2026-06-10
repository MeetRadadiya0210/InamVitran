<?php
require 'config/db.php';
$stmt = $pdo->prepare('UPDATE system_settings SET setting_value = ? WHERE setting_key = ?');
$stmt->execute([1, 'attendance_card_toggle']);
echo 'Setting updated';
?>