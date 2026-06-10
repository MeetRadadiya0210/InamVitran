<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['center', 'admin']);

$center_id = $_GET['center_id'] ?? $_SESSION['center_id'] ?? null;
if (!$center_id && $_SESSION['role'] !== 'admin') {
    $center_id = $_SESSION['user_id'];
}

$mandal_filter = $_GET['mandal_name'] ?? '';
$is_admin = ($_SESSION['role'] === 'admin');

$params = [];

$formWhere = "f.status = 'approved' AND f.is_archived = 0";
$gaWhere   = "ga.is_archived = 0";

if (!$is_admin && $center_id) {
    $formWhere .= " AND f.center_id = ?";
    $gaWhere   .= " AND ga.center_id = ?";
    $params[] = $center_id;
    $params[] = $center_id;
} elseif ($is_admin && !empty($_GET['center_id'])) {
    $formWhere .= " AND f.center_id = ?";
    $gaWhere   .= " AND ga.center_id = ?";
    $params[] = $_GET['center_id'];
    $params[] = $_GET['center_id'];
}

if (!empty($mandal_filter)) {
    $formWhere .= " AND f.mandal_name = ?";
    $gaWhere   .= " AND ga.mandal_name = ?";
    $params[] = $mandal_filter;
    $params[] = $mandal_filter;
}

$query = "
    SELECT
        f.id               AS record_id,
        'form'             AS source,
        f.mandal_name,
        v.full_name        AS volunteer_name,
        c.center_name,
        f.applicant_name   AS child_name,
        f.mother_name,
        f.father_name,
        f.child_member_id  AS child_smvs_id,
        f.mother_member_id AS mother_smvs_id,
        f.father_member_id AS father_smvs_id,
        f.created_at
    FROM forms f
    LEFT JOIN volunteers v ON f.volunteer_id = v.id
    LEFT JOIN centers c ON f.center_id = c.id
    WHERE $formWhere

    UNION ALL

    SELECT
        ga.id              AS record_id,
        'manual'           AS source,
        ga.mandal_name,
        v.full_name        AS volunteer_name,
        c.center_name,
        ga.child_name,
        ga.mother_name,
        ga.father_name,
        ga.child_smvs_id,
        ga.mother_smvs_id,
        ga.father_smvs_id,
        ga.created_at
    FROM global_attendance ga
    LEFT JOIN volunteers v ON ga.volunteer_id = v.id
    LEFT JOIN centers c ON ga.center_id = c.id
    WHERE $gaWhere

    ORDER BY mandal_name ASC, created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Group by mandal
$grouped = [];
foreach ($records as $row) {
    $mandal = $row['mandal_name'] ?: 'Unknown Mandal';
    $grouped[$mandal][] = $row;
}

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Global_Attendance_Export_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM

$totalCols = $is_admin ? 10 : 9;
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
        .text { mso-number-format: "\@"; }
        th {
            background-color: #f59e0b;
            color: #ffffff;
            font-weight: bold;
            height: 35px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 13px;
        }
        td {
            height: 30px;
            vertical-align: middle;
            font-family: 'Segoe UI', sans-serif;
            font-size: 12px;
        }
        .mandal-title {
            background-color: #1e40af;
            color: #ffffff;
            font-weight: bold;
            font-size: 14px;
            font-family: 'Segoe UI', sans-serif;
            height: 38px;
            text-align: left;
            padding-left: 10px;
        }
        .mandal-spacer {
            height: 12px;
        }
    </style>
</head>
<body>
    <table border="1">
        <?php foreach ($grouped as $mandal => $rows): ?>
            <!-- Mandal Title Row -->
            <tr>
                <td colspan="<?php echo $totalCols; ?>" class="mandal-title">
                    &#9670; Mandal: <?php echo htmlspecialchars($mandal); ?> &nbsp;(<?php echo count($rows); ?> records)
                </td>
            </tr>
            <!-- Column Headers -->
            <tr>
                <th width="40">#</th>
                <?php if ($is_admin): ?><th width="150">Center</th><?php endif; ?>
                <th width="150">Volunteer Name</th>
                <th width="200">Child Name</th>
                <th width="200">Mother Name</th>
                <th width="200">Father Name</th>
                <th width="130">Child SMVS ID</th>
                <th width="130">Mother SMVS ID</th>
                <th width="130">Father SMVS ID</th>
                <th width="180">Created At</th>
            </tr>
            <!-- Data Rows -->
            <?php $sr = 1; foreach ($rows as $row): ?>
            <tr>
                <td><?php echo $sr++; ?></td>
                <?php if ($is_admin): ?><td><?php echo htmlspecialchars($row['center_name'] ?? ''); ?></td><?php endif; ?>
                <td><?php echo htmlspecialchars($row['volunteer_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['child_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['mother_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['father_name'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($row['child_smvs_id'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($row['mother_smvs_id'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($row['father_smvs_id'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></td>
            </tr>
            <?php endforeach; ?>
            <!-- Spacer row between mandals -->
            <tr><td colspan="<?php echo $totalCols; ?>" class="mandal-spacer"></td></tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
