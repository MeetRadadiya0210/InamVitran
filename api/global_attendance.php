<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = clean($_GET['action'] ?? '');

// Create table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS global_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        center_id INT NOT NULL,
        volunteer_id INT NOT NULL,
        child_name VARCHAR(100) NOT NULL,
        mother_name VARCHAR(100) NOT NULL,
        father_name VARCHAR(100) NOT NULL,
        child_smvs_id VARCHAR(50),
        mother_smvs_id VARCHAR(50),
        father_smvs_id VARCHAR(50),
        mandal_name VARCHAR(100) NOT NULL,
        form_id INT NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    // Migration: add form_id column if table already existed without it
    try {
        $pdo->exec("ALTER TABLE global_attendance ADD COLUMN form_id INT NULL DEFAULT NULL");
    } catch (PDOException $e2) { /* Column already exists */ }
} catch (PDOException $e) {
    // Ignore error if table exists
}

if ($action === 'create') {
    checkAuth(['center']);
    $center_id = intval_safe($_SESSION['center_id'] ?? $_SESSION['user_id']);

    $child_name    = clean($_POST['child_name']    ?? '');
    $mother_name   = clean($_POST['mother_name']   ?? '');
    $father_name   = clean($_POST['father_name']   ?? '');
    $child_smvs_id = clean($_POST['child_smvs_id'] ?? '');
    $mother_smvs_id= clean($_POST['mother_smvs_id']?? '');
    $father_smvs_id= clean($_POST['father_smvs_id']?? '');
    $mandal_name   = clean($_POST['mandal_name']   ?? '');
    $volunteer_id  = intval_safe($_POST['volunteer_id'] ?? 0);
    $form_id       = !empty($_POST['form_id']) ? intval_safe($_POST['form_id']) : null;
    $ga_id         = !empty($_POST['ga_id'])   ? intval_safe($_POST['ga_id'])   : null;

    if (empty($child_name) || empty($mother_name) || empty($father_name) || empty($mandal_name) || empty($volunteer_id)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        exit;
    }
    
    try {
        if ($ga_id) {
            $stmt = $pdo->prepare("UPDATE global_attendance SET center_id=?, volunteer_id=?, child_name=?, mother_name=?, father_name=?, child_smvs_id=?, mother_smvs_id=?, father_smvs_id=?, mandal_name=? WHERE id=?");
            $stmt->execute([
                $center_id, $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $ga_id
            ]);
            echo json_encode(['success' => true, 'message' => 'Attendance card updated.', 'ga_id' => $ga_id]);
            exit;
        }

        if ($form_id) {
            $check = $pdo->prepare("SELECT id FROM global_attendance WHERE form_id = ?");
            $check->execute([$form_id]);
            $existing = $check->fetchColumn();
            
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE global_attendance SET center_id=?, volunteer_id=?, child_name=?, mother_name=?, father_name=?, child_smvs_id=?, mother_smvs_id=?, father_smvs_id=?, mandal_name=? WHERE form_id=?");
                $stmt->execute([
                    $center_id, $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $form_id
                ]);
                echo json_encode(['success' => true, 'message' => 'Attendance card updated.', 'ga_id' => $existing]);
                exit;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO global_attendance (center_id, volunteer_id, child_name, mother_name, father_name, child_smvs_id, mother_smvs_id, father_smvs_id, mandal_name, form_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $center_id, $volunteer_id, $child_name, $mother_name, $father_name, $child_smvs_id, $mother_smvs_id, $father_smvs_id, $mandal_name, $form_id ?: null
        ]);
        
        $new_ga_id = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'message' => 'Attendance card generated.', 'ga_id' => $new_ga_id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} elseif ($action === 'list') {
    // Both center and volunteer might list
    $role = $_SESSION['role'];
    
    try {
        if ($role === 'center') {
            $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
            $stmt = $pdo->prepare("SELECT * FROM global_attendance WHERE center_id = ? ORDER BY id DESC");
            $stmt->execute([$center_id]);
        } elseif ($role === 'volunteer') {
            $volunteer_id = $_SESSION['user_id'];
            $stmt = $pdo->prepare("SELECT * FROM global_attendance WHERE volunteer_id = ? ORDER BY id DESC");
            $stmt->execute([$volunteer_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized role']);
            exit;
        }
        
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'cards' => $cards]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} elseif ($action === 'edit_ids') {
    // Only center users may edit SMVS IDs
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'center') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized: only center accounts can edit SMVS IDs']);
        exit;
    }

    $id        = intval_safe($_POST['id']           ?? 0);
    $child_id  = clean($_POST['child_smvs_id']  ?? '');
    $mother_id = clean($_POST['mother_smvs_id'] ?? '');
    $father_id = clean($_POST['father_smvs_id'] ?? '');

    if ($id > 0) {
        try {
            // Ensure the record belongs to this center
            $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
            $stmt = $pdo->prepare("UPDATE global_attendance SET child_smvs_id = ?, mother_smvs_id = ?, father_smvs_id = ? WHERE id = ? AND center_id = ?");
            $stmt->execute([$child_id, $mother_id, $father_id, $id, $center_id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
