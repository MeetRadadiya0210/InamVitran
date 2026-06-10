<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

checkAuth(['admin']);

header('Content-Type: application/json');

try {
    // Fetch global attendance records joined with volunteers table to get volunteer_name
    // Combine approved forms from 'forms' table and manually added records from 'global_attendance'
    $stmt = $pdo->query("
        SELECT f.id as record_id, 'form' as source, f.mandal_name, v.full_name as volunteer_name, f.applicant_name as child_name, f.mother_name, f.father_name, f.child_member_id as child_smvs_id, f.mother_member_id as mother_smvs_id, f.father_member_id as father_smvs_id, f.status
        FROM forms f
        LEFT JOIN volunteers v ON f.volunteer_id = v.id
        WHERE f.status = 'approved'
        UNION
        SELECT ga.id as record_id, 'manual' as source, ga.mandal_name, v.full_name as volunteer_name, ga.child_name, ga.mother_name, ga.father_name, ga.child_smvs_id, ga.mother_smvs_id, ga.father_smvs_id, ga.status
        FROM global_attendance ga
        LEFT JOIN volunteers v ON ga.volunteer_id = v.id
        ORDER BY record_id DESC
    ");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert 'record_id' back to 'id' for JSON output
    $formatted_records = [];
    foreach ($records as $record) {
        $record['id'] = $record['record_id'];
        $formatted_records[] = $record;
    }
    
    echo json_encode(['success' => true, 'records' => $formatted_records]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
