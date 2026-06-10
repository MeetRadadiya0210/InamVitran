<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['center']);

$center_id = $_SESSION['center_id'];

// Summary stats
$formCount = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE center_id = ?");
$formCount->execute([$center_id]);
$total_forms = $formCount->fetchColumn();

$distCount = $pdo->prepare("SELECT COUNT(*) FROM distribution_records WHERE center_id = ?");
$distCount->execute([$center_id]);
$total_dist = $distCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Center</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/center_sidebar.php'; ?>
        <div class="main-content">
            <header>
                <h1>Center Reports & Analytics</h1>
                <a href="../api/export_forms.php" class="btn btn-primary"><i class="fas fa-file-excel"></i> Full Data Export</a>
            </header>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Applications</h3>
                    <div class="value"><?php echo $total_forms; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Distributions</h3>
                    <div class="value"><?php echo $total_dist; ?></div>
                </div>
            </div>

            <div class="table-container" style="padding: 2rem; margin-top: 2rem;">
                <h3>Performance Overview</h3>
                <p style="color: var(--secondary); margin-top: 10px;">Summary of volunteer activity in your center.</p>
                <table class="data-table" style="margin-top: 2rem;">
                    <thead>
                        <tr>
                            <th>Volunteer Name</th>
                            <th>Forms Submitted</th>
                            <th>Distributions recorded</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $volStats = $pdo->prepare("SELECT v.full_name, 
                            (SELECT COUNT(*) FROM forms WHERE volunteer_id = v.id) as form_count,
                            (SELECT COUNT(*) FROM distribution_records WHERE volunteer_id = v.id) as dist_count
                            FROM volunteers v WHERE v.center_id = ?");
                        $volStats->execute([$center_id]);
                        while($row = $volStats->fetch()): ?>
                        <tr>
                            <td><strong><?php echo h($row['full_name']); ?></strong></td>
                            <td><?php echo h($row['form_count']); ?></td>
                            <td><?php echo h($row['dist_count']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
