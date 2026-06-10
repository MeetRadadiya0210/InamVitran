<?php
require 'config/db.php';
$pdo->exec("TRUNCATE TABLE global_attendance");
echo "Table truncated.";
