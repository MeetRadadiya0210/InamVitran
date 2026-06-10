<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center', 'admin']);

// Ensure columns exist in volunteers table
try {
    $pdo->exec("ALTER TABLE volunteers ADD COLUMN mandal_name VARCHAR(255) NULL");
} catch (PDOException $e) { /* ignore */ }

try {
    $pdo->exec("ALTER TABLE volunteers ADD COLUMN std_range VARCHAR(50) DEFAULT 'all'");
} catch (PDOException $e) { /* ignore */ }

header('Content-Type: application/json');

$action = clean($_GET['action'] ?? '');

if ($action === 'add_new' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $center_id = intval_safe($_POST['center_id'] ?? ($_SESSION['role'] == 'center' ? $_SESSION['user_id'] : 0));
    if (!$center_id) die(json_encode(['success' => false, 'message' => 'Center ID required']));

    $dept_id     = intval_safe($_POST['dept_id'] ?? 1);
    $name        = clean($_POST['full_name'] ?? '');
    $user        = clean($_POST['username'] ?? '');
    $raw_pass    = $_POST['password'] ?? '';
    $phone       = clean($_POST['phone'] ?? '');
    $mandal_name = clean($_POST['mandal_name'] ?? '');
    $std_range   = clean($_POST['std_range'] ?? 'all');

    if (empty($name) || empty($user) || empty($raw_pass)) {
        echo json_encode(['success' => false, 'message' => 'Name, username and password are required.']);
        exit;
    }

    $pass = password_hash($raw_pass, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO volunteers (center_id, dept_id, full_name, username, password, phone, mandal_name, std_range) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$center_id, $dept_id, $name, $user, $pass, $phone, $mandal_name, $std_range]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Username already exists.']);
    }
}

if ($action === 'modify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = intval_safe($_POST['id'] ?? 0);
    $name        = clean($_POST['full_name'] ?? '');
    $user        = clean($_POST['username'] ?? '');
    $phone       = clean($_POST['phone'] ?? '');
    $status      = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
    $password    = $_POST['password'] ?? '';
    $mandal_name = clean($_POST['mandal_name'] ?? '');
    $std_range   = clean($_POST['std_range'] ?? 'all');

    if (!$id || empty($name) || empty($user)) {
        echo json_encode(['success' => false, 'message' => 'Invalid input.']);
        exit;
    }

    try {
        if (!empty($password)) {
            $pass_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE volunteers SET full_name=?, username=?, password=?, phone=?, status=?, mandal_name=?, std_range=? WHERE id=?");
            $stmt->execute([$name, $user, $pass_hash, $phone, $status, $mandal_name, $std_range, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE volunteers SET full_name=?, username=?, phone=?, status=?, mandal_name=?, std_range=? WHERE id=?");
            $stmt->execute([$name, $user, $phone, $status, $mandal_name, $std_range, $id]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Username already exists.']);
    }
}

if ($action === 'remove' && isset($_GET['id'])) {
    $id   = intval_safe($_GET['id'] ?? 0);
    $from = clean($_GET['from'] ?? 'center');
    $dept = intval_safe($_GET['dept'] ?? 1);
    try {
        // Alter tables to ensure referencing columns are nullable
        $pdo->exec("ALTER TABLE forms MODIFY COLUMN volunteer_id INT NULL");
        $pdo->exec("ALTER TABLE forms MODIFY COLUMN distributed_by INT NULL");
        $pdo->exec("ALTER TABLE distribution_records MODIFY COLUMN volunteer_id INT NULL");

        $pdo->beginTransaction();

        // Safely set references in forms to NULL so that foreign key constraint does not block the deletion
        $stmt_forms_vol = $pdo->prepare("UPDATE forms SET volunteer_id = NULL WHERE volunteer_id = ?");
        $stmt_forms_vol->execute([$id]);

        $stmt_forms_dist = $pdo->prepare("UPDATE forms SET distributed_by = NULL WHERE distributed_by = ?");
        $stmt_forms_dist->execute([$id]);

        // Safely set references in distribution_records to NULL
        $stmt_dist_rec = $pdo->prepare("UPDATE distribution_records SET volunteer_id = NULL WHERE volunteer_id = ?");
        $stmt_dist_rec->execute([$id]);

        // Now safely delete the volunteer
        $stmt = $pdo->prepare("DELETE FROM volunteers WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();

        if ($from == 'admin') {
            header("Location: ../admin/manage_volunteers.php?msg=deleted");
        } else {
            $redirect = ($dept == '1') ? 'form_filling_volunteers.php' : 'distributed_volunteers.php';
            header("Location: ../center/$redirect?msg=deleted");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Error deleting volunteer: " . $e->getMessage());
    }
}
?>
