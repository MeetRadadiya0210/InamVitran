<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Ignore error if table exists
}

if ($action === 'create') {
    checkAuth(['center']);
    $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
    
    $child_name = $_POST['child_name'] ?? '';
    $mother_name = $_POST['mother_name'] ?? '';
    $father_name = $_POST['father_name'] ?? '';
    $child_smvs_id = $_POST['child_smvs_id'] ?? '';
    $mother_smvs_id = $_POST['mother_smvs_id'] ?? '';
    $father_smvs_id = $_POST['father_smvs_id'] ?? '';
    $mandal_name = $_POST['mandal_name'] ?? '';
    $volunteer_id = $_POST['volunteer_id'] ?? '';
    $form_id = $_POST['form_id'] ?? null;
    
    if (empty($child_name) || empty($mother_name) || empty($father_name) || empty($mandal_name) || empty($volunteer_id)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        exit;
    }
    
    try {
        $ga_id = $_POST['ga_id'] ?? null;
        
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
    
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, (int)($_GET['limit'] ?? 24)); // Default 24 cards per page
    $offset = ($page - 1) * $limit;
    
    try {
        if ($role === 'center') {
            $center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
            
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM global_attendance WHERE center_id = ?");
            $countStmt->execute([$center_id]);
            $total_records = $countStmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT * FROM global_attendance WHERE center_id = ? ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(1, $center_id, PDO::PARAM_INT);
            $stmt->execute();
        } elseif ($role === 'volunteer') {
            $volunteer_id = $_SESSION['user_id'];
            
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM global_attendance WHERE volunteer_id = ?");
            $countStmt->execute([$volunteer_id]);
            $total_records = $countStmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT * FROM global_attendance WHERE volunteer_id = ? ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(1, $volunteer_id, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized role']);
            exit;
        }
        
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_pages = ceil($total_records / $limit);
        
        echo json_encode([
            'success' => true, 
            'cards' => $cards,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $total_pages,
                'total_records' => $total_records,
                'limit' => $limit
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} elseif ($action === 'edit_ids') {
    $id = $_POST['id'] ?? '';
    $child_id = $_POST['child_smvs_id'] ?? '';
    $mother_id = $_POST['mother_smvs_id'] ?? '';
    $father_id = $_POST['father_smvs_id'] ?? '';
    if ($id) {
        try {
            $stmt = $pdo->prepare("UPDATE global_attendance SET child_smvs_id = ?, mother_smvs_id = ?, father_smvs_id = ? WHERE id = ?");
            $stmt->execute([$child_id, $mother_id, $father_id, $id]);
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
