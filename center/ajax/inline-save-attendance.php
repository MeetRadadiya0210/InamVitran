<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['center']);

header('Content-Type: application/json');

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

$id = $_POST['id'] ?? '';
$source = $_POST['source'] ?? '';
$child_smvs_id = $_POST['child_smvs_id'] ?? '';
$mother_smvs_id = $_POST['mother_smvs_id'] ?? '';
$father_smvs_id = $_POST['father_smvs_id'] ?? '';

if (empty($id) || empty($source)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data provided.']);
    exit;
}

try {
    // Validate ownership: record must belong to this center
    if ($source === 'form') {
        $stmt = $pdo->prepare("SELECT center_id FROM forms WHERE id = ?");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if (!$record || $record['center_id'] != $center_id) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized: You can only edit records belonging to your center.']);
            exit;
        }

        $update = $pdo->prepare("UPDATE forms SET child_member_id = ?, mother_member_id = ?, father_member_id = ? WHERE id = ? AND center_id = ?");
        $update->execute([$child_smvs_id, $mother_smvs_id, $father_smvs_id, $id, $center_id]);
    } else if ($source === 'manual') {
        $stmt = $pdo->prepare("SELECT center_id FROM global_attendance WHERE id = ?");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if (!$record || $record['center_id'] != $center_id) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized: You can only edit records belonging to your center.']);
            exit;
        }

        $update = $pdo->prepare("UPDATE global_attendance SET child_smvs_id = ?, mother_smvs_id = ?, father_smvs_id = ? WHERE id = ? AND center_id = ?");
        $update->execute([$child_smvs_id, $mother_smvs_id, $father_smvs_id, $id, $center_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid source.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'IDs updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
