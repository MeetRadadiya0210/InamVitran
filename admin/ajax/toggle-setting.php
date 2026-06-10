<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $toggle = isset($_POST['toggle']) && $_POST['toggle'] == 1 ? 1 : 0;
    
    try {
    $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->execute([$toggle, 'attendance_card_toggle']);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
