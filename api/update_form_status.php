<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Allow both admin and center to update status
checkAuth(['admin', 'center']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_id = $_POST['form_id'] ?? null;
    $status = $_POST['status'] ?? null; // 'approved' or 'rejected'
    $reason = $_POST['reason'] ?? '';

    if ($form_id && in_array($status, ['approved', 'rejected'])) {
        try {
            $stmt = $pdo->prepare("UPDATE forms SET status = ?, rejection_reason = ? WHERE id = ?");
            $stmt->execute([$status, $reason, $form_id]);
            
            logActivity($pdo, $_SESSION['user_id'], $_SESSION['role'], ucfirst($status) . " form ID: $form_id");
            
            echo json_encode(['success' => true, 'message' => 'Form status updated to ' . $status]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
    }
}
