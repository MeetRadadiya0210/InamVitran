<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin']);

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'add_new' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['center_name'];
    $user = $_POST['username'];
    $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO centers (center_name, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $user, $pass]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Username already exists or database error.']);
    }
}

if ($action === 'modify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = $_POST['center_name'];
    $user = $_POST['username'];
    $password = $_POST['password'] ?? '';

    try {
        if (!empty($password)) {
            $pass_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE centers SET center_name = ?, username = ?, password = ? WHERE id = ?");
            $stmt->execute([$name, $user, $pass_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE centers SET center_name = ?, username = ? WHERE id = ?");
            $stmt->execute([$name, $user, $id]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Username already exists or database error.']);
    }
}

if ($action === 'remove' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM centers WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: ../admin/manage_centers.php?msg=deleted');
    } catch (PDOException $e) {
        die("Error deleting center.");
    }
}
?>
