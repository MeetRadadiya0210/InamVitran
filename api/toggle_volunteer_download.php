<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

header('Content-Type: application/json');

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("UPDATE centers SET allow_volunteer_card_download = NOT allow_volunteer_card_download WHERE id = ?");
    $stmt->execute([$center_id]);

    $stmt2 = $pdo->prepare("SELECT allow_volunteer_card_download FROM centers WHERE id = ?");
    $stmt2->execute([$center_id]);
    $new_status = $stmt2->fetchColumn();

    echo json_encode(['success' => true, 'new_status' => $new_status]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
