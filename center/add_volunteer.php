<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $dept_id = $_POST['dept_id'];
    $phone = $_POST['phone'];

    try {
        $stmt = $pdo->prepare("INSERT INTO volunteers (center_id, dept_id, full_name, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$center_id, $dept_id, $full_name, $username, $password, $phone]);
        header("Location: manage_volunteers.php?msg=added");
        exit;
    } catch (PDOException $e) {
        $msg = "Error: Username already exists or database error.";
    }
}

// Fetch departments
$depts = $pdo->query("SELECT * FROM departments")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Volunteer | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>
        <div class="main-content">
            <header>
                <h1>Add New Volunteer</h1>
                <a href="manage_volunteers.php" class="btn" style="background: #e2e8f0;">Back to List</a>
            </header>

            <div class="table-container" style="max-width: 600px; padding: 2rem;">
                <?php if($msg): ?><div style="color:red; margin-bottom:1rem;"><?php echo $msg; ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="dept_id" class="form-control" required>
                            <?php foreach($depts as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo h($d['dept_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Create Volunteer Account</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
