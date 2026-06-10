<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin']);

$volunteers = $pdo->query("SELECT v.*, c.center_name, d.dept_name FROM volunteers v JOIN centers c ON v.center_id = c.id JOIN departments d ON v.dept_id = d.id ORDER BY v.created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Volunteers | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>All System Volunteers</h1>
            </header>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Center</th>
                            <th>Department</th>
                            <th>Phone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($volunteers as $vol): ?>
                        <tr>
                            <td><strong><?php echo $vol['full_name']; ?></strong></td>
                            <td><?php echo $vol['username']; ?></td>
                            <td><?php echo $vol['center_name']; ?></td>
                            <td>
                                <span style="background: <?php echo $vol['dept_id'] == 1 ? '#eff6ff' : '#ecfdf5'; ?>; color: <?php echo $vol['dept_id'] == 1 ? '#1e40af' : '#065f46'; ?>; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem;">
                                    <?php echo $vol['dept_name']; ?>
                                </span>
                            </td>
                            <td><?php echo $vol['phone']; ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; background: <?php echo $vol['status'] == 'active' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $vol['status'] == 'active' ? '#166534' : '#991b1b'; ?>;">
                                    <?php echo ucfirst($vol['status']); ?>
                                </span>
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
