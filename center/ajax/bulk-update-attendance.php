<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['center']);

header('Content-Type: application/json');

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['records']) || !is_array($data['records'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data format.']);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmtForm = $pdo->prepare("UPDATE forms SET child_member_id=?, mother_member_id=?, father_member_id=? WHERE id=? AND center_id=?");
        $stmtManual = $pdo->prepare("UPDATE global_attendance SET child_smvs_id=?, mother_smvs_id=?, father_smvs_id=? WHERE id=? AND center_id=?");
        
        foreach ($data['records'] as $record) {
            $id = $record['id'];
            $source = $record['source'];
            $child_id = $record['child_id'];
            $mother_id = $record['mother_id'];
            $father_id = $record['father_id'];
            
            if ($source === 'form') {
                $stmtForm->execute([$child_id, $mother_id, $father_id, $id, $center_id]);
            } else {
                $stmtManual->execute([$child_id, $mother_id, $father_id, $id, $center_id]);
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
