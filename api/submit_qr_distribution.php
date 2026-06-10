<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $remarks = $_POST['remarks'] ?? '';

    if (empty($token)) {
        echo json_encode(['success' => false, 'message' => 'Token number is required']);
        exit;
    }

    try {
        $center_id = $_SESSION['center_id'];
        $volunteer_id = $_SESSION['user_id'];

        $stmt = $pdo->prepare("SELECT * FROM forms WHERE token_number = ? AND center_id = ?");
        $stmt->execute([$token, $center_id]);
        $form = $stmt->fetch();

        if (!$form) {
            echo json_encode(['success' => false, 'message' => 'Student not found in your center']);
            exit;
        }

        // Fetch volunteer range assignment
        $vStmt = $pdo->prepare("SELECT std_range FROM volunteers WHERE id = ?");
        $vStmt->execute([$volunteer_id]);
        $vRange = $vStmt->fetchColumn() ?: 'all';

        if (!isStandardInRange($form['standard'], $vRange)) {
            $rangeName = "All Standards";
            if ($vRange === 'range_1_2') $rangeName = "Junior KG to Std 2";
            elseif ($vRange === 'range_3_7') $rangeName = "Std 3 to Std 7";
            elseif ($vRange === 'range_8_10') $rangeName = "Std 8 to Std 10";
            elseif ($vRange === 'range_11_up') $rangeName = "Std 11 to College All";
            
            echo json_encode([
                'success' => false, 
                'message' => "Access Denied: You are assigned to \"$rangeName\". This student is in Standard " . $form['standard'] . "."
            ]);
            exit;
        }

        if ($form['gift_distributed'] == 1) {
            echo json_encode(['success' => false, 'message' => 'Gift already distributed for this student']);
            exit;
        }

        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare("UPDATE forms SET gift_distributed = 1, distributed_at = CURRENT_TIMESTAMP, distributed_by = ? WHERE id = ?");
        $updateStmt->execute([$volunteer_id, $form['id']]);

        $receiver_name = (count(explode(' ', trim($form['applicant_name']))) >= 3) ? $form['applicant_name'] : $form['applicant_name'] . ' ' . ($form['father_name'] ?? '');
        $receiver_mobile = $form['mobile'] ?? '';
        $item_name = "Standard " . $form['standard'] . " Gift";
        $quantity = 1;
        $distribution_date = date('Y-m-d');
        $final_remarks = "Distributed via QR Scanner (Token: " . $token . ")";
        if (!empty($remarks)) {
            $final_remarks .= " | Remarks: " . $remarks;
        }

        $logStmt = $pdo->prepare("INSERT INTO distribution_records (volunteer_id, center_id, receiver_name, receiver_mobile, item_name, quantity, distribution_date, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $logStmt->execute([
            $volunteer_id,
            $center_id,
            $receiver_name,
            $receiver_mobile,
            $item_name,
            $quantity,
            $distribution_date,
            $final_remarks
        ]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Distribution recorded successfully!', 'receiver_name' => $receiver_name]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
