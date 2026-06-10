<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_id = $_POST['form_id'] ?? null;
    if (!$form_id) {
        echo json_encode(['success' => false, 'message' => 'Missing Form ID']);
        exit;
    }

    try {
        $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
        $stmt = $pdo->prepare("SELECT * FROM forms WHERE id = ? AND center_id = ?");
        $stmt->execute([$form_id, $center_id]);
        $form = $stmt->fetch();

        if (!$form) {
            echo json_encode(['success' => false, 'message' => 'Form not found or access denied']);
            exit;
        }

        if ($form['status'] !== 'approved') {
            echo json_encode(['success' => false, 'message' => 'Form must be approved first']);
            exit;
        }

        if (!empty($form['token_number'])) {
            echo json_encode(['success' => true, 'token_number' => $form['token_number']]);
            exit;
        }

        $std = intval($form['standard']);
        if ($std <= 0) {
            $std = 1;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE standard = ? AND token_number IS NOT NULL");
        $countStmt->execute([$form['standard']]);
        $count = $countStmt->fetchColumn();
        
        $seq = $count + 1;
        $token = $std . '0' . $seq;

        while (true) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE token_number = ?");
            $checkStmt->execute([$token]);
            if ($checkStmt->fetchColumn() == 0) {
                break;
            }
            $seq++;
            $token = $std . '0' . $seq;
        }

        $updateStmt = $pdo->prepare("UPDATE forms SET token_number = ? WHERE id = ?");
        $updateStmt->execute([$token, $form_id]);

        echo json_encode(['success' => true, 'token_number' => $token]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
