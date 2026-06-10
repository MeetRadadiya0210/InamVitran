<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['admin']);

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
    
    if (empty($id) || empty($mandal_name) || empty($volunteer_id) || empty($child_name) || empty($mother_name) || empty($father_name)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing.']);
        exit;
    }
    
    try {
        if ($source === 'form') {
            $stmt = $pdo->prepare("UPDATE forms SET volunteer_id=?, applicant_name=?, mother_name=?, father_name=?, child_member_id=?, mother_member_id=?, father_member_id=?, mandal_name=?, status=? WHERE id=?");
            $stmt->execute([
                $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $status, $id
            ]);
        } else {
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
