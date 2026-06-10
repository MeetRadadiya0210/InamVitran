<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

checkAuth(['center']);
header('Content-Type: application/json');

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];

try {
    $pdo->exec("ALTER TABLE global_attendance ADD COLUMN form_id INT NULL DEFAULT NULL");
} catch (Exception $e) {}

try {
    $stmt = $pdo->prepare("
        SELECT * FROM forms 
        WHERE center_id = ? AND status = 'approved' 
        AND id NOT IN (SELECT form_id FROM global_attendance WHERE form_id IS NOT NULL)
    ");
    $stmt->execute([$center_id]);
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    foreach ($forms as $form) {
        $insert = $pdo->prepare("INSERT INTO global_attendance (center_id, volunteer_id, child_name, mother_name, father_name, child_smvs_id, mother_smvs_id, father_smvs_id, mandal_name, form_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([
            $form['center_id'],
            $form['volunteer_id'],
            $form['applicant_name'],
            $form['mother_name'],
            $form['father_name'],
            $form['child_member_id'],
            $form['mother_member_id'],
            $form['father_member_id'],
            $form['mandal_name'],
            $form['id']
        ]);
        $count++;
    }

    echo json_encode(['success' => true, 'synced' => $count]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
