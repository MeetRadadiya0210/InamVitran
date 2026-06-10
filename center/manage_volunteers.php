<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'];
$msg = '';

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM volunteers WHERE id = ? AND center_id = ?");
    $stmt->execute([$_GET['delete'], $center_id]);
    header("Location: manage_volunteers.php?msg=deleted");
    exit;
}

$stmt = $pdo->prepare("SELECT v.*, d.dept_name FROM volunteers v JOIN departments d ON v.dept_id = d.id WHERE v.center_id = ?");
$stmt->execute([$center_id]);
$volunteers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Volunteers | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>
        <div class="main-content">
            <header>
                <h1>Manage Volunteers</h1>
                <a href="add_volunteer.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Volunteer</a>
            </header>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Phone</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($volunteers as $v): ?>
                        <tr>
                            <td><strong><?php echo h($v['full_name']); ?></strong></td>
                            <td><?php echo h($v['username']); ?></td>
                            <td><?php echo h($v['dept_name']); ?></td>
                            <td><?php echo h($v['phone']); ?></td>
                            <td>
                                <a href="?delete=<?php echo $v['id']; ?>" class="btn" style="background: #fee2e2; color: #b91c1c;" onclick="return confirm('Are you sure?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
