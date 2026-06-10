<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['admin']);

// Analytics data
$centerWork = $pdo->query("SELECT c.center_name, (SELECT COUNT(*) FROM forms WHERE center_id = c.id) as form_count, (SELECT COUNT(*) FROM distribution_records WHERE center_id = c.id) as dist_count FROM centers c")->fetchAll();

$deptWork = $pdo->query("SELECT d.dept_name, (CASE WHEN d.id = 1 THEN (SELECT COUNT(*) FROM forms) ELSE (SELECT COUNT(*) FROM distribution_records) END) as total FROM departments d")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>System Reports</h1>
            </header>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 3rem;">
                <div class="table-container" style="padding: 1.5rem;">
                    <h3>Performance by Center</h3>
                    <table style="margin-top: 1rem;">
                        <thead>
                            <tr>
                                <th>Center</th>
                                <th>Forms</th>
                                <th>Distributions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($centerWork as $row): ?>
                            <tr>
                                <td><?php echo $row['center_name']; ?></td>
                                <td><?php echo $row['form_count']; ?></td>
                                <td><?php echo $row['dist_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-container" style="padding: 1.5rem;">
                    <h3>Overall Department Activity</h3>
                    <table style="margin-top: 1rem;">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Total Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deptWork as $row): ?>
                            <tr>
                                <td><?php echo $row['dept_name']; ?></td>
                                <td><?php echo $row['total']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
