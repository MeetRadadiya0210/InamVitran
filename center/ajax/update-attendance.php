<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['center']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $mandal_name = $_POST['mandal_name'] ?? '';
    $volunteer_id = $_POST['volunteer_id'] ?? '';
    $child_name = $_POST['child_name'] ?? '';
    $mother_name = $_POST['mother_name'] ?? '';
    $father_name = $_POST['father_name'] ?? '';
    $child_smvs_id = $_POST['child_smvs_id'] ?? '';
    $mother_smvs_id = $_POST['mother_smvs_id'] ?? '';
    $father_smvs_id = $_POST['father_smvs_id'] ?? '';
    $status = $_POST['status'] ?? 'approved';
    $source = $_POST['source'] ?? 'manual';
    
    $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

    $action = $_POST['action'] ?? '';

    if ($action === 'inline_save') {
        if (empty($id) || empty($source)) {
            echo json_encode(['success' => false, 'message' => 'Required fields are missing.']);
            exit;
        }

        try {
            if ($source === 'form') {
                $chk = $pdo->prepare("SELECT id FROM forms WHERE id = ? AND center_id = ?");
                $chk->execute([$id, $center_id]);
                if (!$chk->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
                $stmt = $pdo->prepare("UPDATE forms SET child_member_id=?, mother_member_id=?, father_member_id=? WHERE id=?");
                $stmt->execute([$child_smvs_id, $mother_smvs_id, $father_smvs_id, $id]);
            } else {
                $chk = $pdo->prepare("SELECT id FROM global_attendance WHERE id = ? AND center_id = ?");
                $chk->execute([$id, $center_id]);
                if (!$chk->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
                $stmt = $pdo->prepare("UPDATE global_attendance SET child_smvs_id=?, mother_smvs_id=?, father_smvs_id=? WHERE id=?");
                $stmt->execute([$child_smvs_id, $mother_smvs_id, $father_smvs_id, $id]);
            }
            if ($stmt->rowCount() >= 0) { // Execute actually works
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No rows affected or update failed.']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    if (empty($id) || empty($mandal_name) || empty($volunteer_id) || empty($child_name) || empty($mother_name) || empty($father_name)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing.']);
        exit;
    }
    
    try {
        if ($source === 'form') {
            // Verify center ownership
            $chk = $pdo->prepare("SELECT id FROM forms WHERE id = ? AND center_id = ?");
            $chk->execute([$id, $center_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE forms SET volunteer_id=?, applicant_name=?, mother_name=?, father_name=?, child_member_id=?, mother_member_id=?, father_member_id=?, mandal_name=?, status=? WHERE id=?");
            $stmt->execute([
                $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $status, $id
            ]);
        } else {
            // Verify center ownership
            $chk = $pdo->prepare("SELECT id FROM global_attendance WHERE id = ? AND center_id = ?");
            $chk->execute([$id, $center_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE global_attendance SET volunteer_id=?, child_name=?, mother_name=?, father_name=?, child_smvs_id=?, mother_smvs_id=?, father_smvs_id=?, mandal_name=?, status=? WHERE id=?");
            $stmt->execute([
                $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $status, $id
            ]);
        }
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
