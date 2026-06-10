<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    // Verify Password (strictly Smvs2026 case-insensitively)
    if (empty($password) || strtolower($password) !== 'smvs2026') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized or incorrect master password']);
        exit;
    }

    try {
        $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

        $pdo->beginTransaction();

        // 1. Permanently delete all archived forms of this center
        $stmtForms = $pdo->prepare("DELETE FROM forms WHERE center_id = ? AND is_archived = 1");
        $stmtForms->execute([$center_id]);
        $deletedForms = $stmtForms->rowCount();

        // 2. Permanently delete all archived physical gift distribution logs of this center
        $stmtDist = $pdo->prepare("DELETE FROM distribution_records WHERE center_id = ? AND is_archived = 1");
        $stmtDist->execute([$center_id]);
        $deletedDists = $stmtDist->rowCount();

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => "Campaign history permanently deleted! Removed $deletedForms student forms and $deletedDists gift distribution records."
        ]);

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
