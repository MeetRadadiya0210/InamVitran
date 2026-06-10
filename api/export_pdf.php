<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin', 'center']);

$center_id = $_SESSION['center_id'] ?? $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch data
$center_id_filter = $_GET['center_id'] ?? null;
$mandal_filter = $_GET['mandal_name'] ?? '';
$standard_filter = $_GET['standard'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT f.*, c.center_name, v.full_name as volunteer_name 
          FROM forms f 
          LEFT JOIN centers c ON f.center_id = c.id 
          LEFT JOIN volunteers v ON f.volunteer_id = v.id 
          WHERE f.is_archived = 0";
$params = [];

if ($role == 'center') {
    $query .= " AND f.center_id = ?";
    $params[] = $center_id;
} else {
    if ($center_id_filter) {
        $query .= " AND f.center_id = ?";
        $params[] = $center_id_filter;
    }
}

if (!empty($mandal_filter)) {
    $query .= " AND f.mandal_name = ?";
    $params[] = $mandal_filter;
}

if (!empty($standard_filter)) {
    $query .= " AND f.standard = ?";
    $params[] = $standard_filter;
}

if ($status_filter === 'approved') {
    $query .= " AND f.status = 'approved'";
} elseif ($status_filter === 'pending') {
    $query .= " AND f.status = 'pending'";
} elseif ($status_filter === 'rejected') {
    $query .= " AND (f.status = 'rejected' OR (f.status = 'pending' AND f.resubmit_count > 0))";
}

$query .= " ORDER BY f.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PDF Export | Inam Vitran</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #4f46e5; font-size: 24px; }
        .header p { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 11px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f3f4f6; font-weight: bold; }
        tr:nth-child(even) { background-color: #fafafa; }
        .no-print { margin-bottom: 20px; text-align: right; }
        .btn { padding: 10px 20px; background: #4f46e5; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            table { font-size: 9px; } /* Smaller font for PDF to fit more columns */
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()" class="btn">Print / Save as PDF</button>
        <a href="../center/preview_export.php" class="btn" style="background: #666;">Back to Preview</a>
    </div>

    <div class="header">
        <h1>SMVS Inam Vitran - Applications Report</h1>
        <p>Center: <?php echo h($data[0]['center_name'] ?? 'All Centers'); ?> | Date: <?php echo date('d M Y'); ?></p>
        <?php if(!empty($mandal_filter) || !empty($standard_filter) || !empty($status_filter)): ?>
            <p style="font-size: 12px; color: #475569; font-weight: 600; margin-top: 5px;">
                Filters Applied: 
                <?php 
                $applied = [];
                if(!empty($mandal_filter)) $applied[] = "Mandal: " . h($mandal_filter);
                if(!empty($standard_filter)) $applied[] = "Standard: " . h($standard_filter);
                if(!empty($status_filter)) $applied[] = "Status: " . ucfirst(h($status_filter));
                echo implode(" | ", $applied);
                ?>
            </p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Applicant</th>
                <th>Father</th>
                <th>Father Mobile</th>
                <th>Mother Mobile</th>
                <th>DOB</th>
                <th>Standard</th>
                <th>School</th>
                <th>Mandal</th>
                <th>Area</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($data as $row): ?>
            <tr>
                <td><strong><?php echo (count(explode(' ', trim($row['applicant_name']))) >= 3) ? h($row['applicant_name']) : h($row['applicant_name'] . ' ' . ($row['father_name'] ?? '')); ?></strong></td>
                <td><?php echo h($row['father_name']); ?></td>
                <td><?php echo h($row['mobile']); ?></td>
                <td><?php echo h($row['mother_mobile'] ?? 'N/A'); ?></td>
                <td><?php echo h($row['dob']); ?></td>
                <td><?php echo h($row['standard']); ?></td>
                <td><?php echo h($row['school_name']); ?></td>
                <td><?php echo h($row['mandal_name']); ?></td>
                <td><?php echo h($row['contact_area']); ?></td>
                <td><?php echo date('d/m/y', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
