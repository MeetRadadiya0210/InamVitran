<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if (empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Password is required']);
        exit;
    }

    // Retrieve approval password from system_settings
    $settingStmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'approval_password'");
    $settingStmt->execute();
    $actualPassword = $settingStmt->fetchColumn() ?: 'smvs2026';

    if (strtolower($password) !== strtolower($actualPassword)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized or incorrect master password']);
        exit;
    }

    try {
        $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

        $pdo->beginTransaction();

        // Archive all active student forms of this center
        $stmtForms = $pdo->prepare("UPDATE forms SET is_archived = 1 WHERE center_id = ? AND is_archived = 0");
        $stmtForms->execute([$center_id]);
        $archivedFormsCount = $stmtForms->rowCount();

        // Archive all physical gift distribution logs of this center
        $stmtDist = $pdo->prepare("UPDATE distribution_records SET is_archived = 1 WHERE center_id = ? AND is_archived = 0");
        $stmtDist->execute([$center_id]);
        $archivedLogsCount = $stmtDist->rowCount();

        // Archive all global attendance records of this center
        $stmtGA = $pdo->prepare("UPDATE global_attendance SET is_archived = 1 WHERE center_id = ? AND is_archived = 0");
        $stmtGA->execute([$center_id]);
        $archivedGACount = $stmtGA->rowCount();

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => "Campaign data archived successfully! Archived $archivedFormsCount forms, $archivedLogsCount gift records, and $archivedGACount attendance cards to history database."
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
