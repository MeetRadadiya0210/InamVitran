<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
checkAuth(['volunteer']);

if ($_SESSION['dept_id'] != 2) {
    header('Location: dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$records = $pdo->prepare("SELECT * FROM distribution_records WHERE volunteer_id = ? ORDER BY distribution_date DESC");
$records->execute([$user_id]);
$records = $records->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Distributions | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Inter', sans-serif;
        }
        .main-content {
            padding: 2.5rem;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        header h1 {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), #4f46e5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
            font-size: 2.2rem;
            letter-spacing: -0.5px;
        }
        .btn-record-new {
            background: linear-gradient(135deg, var(--primary), #4f46e5);
            color: white !important;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            border: none;
            cursor: pointer;
        }
        .btn-record-new:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
            filter: brightness(1.1);
        }
        .table-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-top: 1rem;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .data-table th {
            background: #f8fafc;
            padding: 18px 24px;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 0.85rem;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.75px;
            border-bottom: 2px solid #e2e8f0;
        }
        .data-table td {
            padding: 18px 24px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            font-size: 0.95rem;
            vertical-align: middle;
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .data-table tr:hover {
            background: #f8fafc;
        }
        .date-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
        }
        .receiver-name {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            color: #0f172a;
            font-size: 1rem;
        }
        .mobile-num {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .remarks-text {
            color: #64748b;
            font-size: 0.85rem;
            line-height: 1.4;
            max-width: 350px;
            word-break: break-word;
            display: block;
        }
        .empty-state {
            text-align: center;
            padding: 4rem 2rem !important;
            color: #94a3b8;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
            display: block;
        }
        .empty-state p {
            font-weight: 600;
            font-size: 1.1rem;
            margin: 0;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .main-content {
                padding: 1.5rem 1rem;
            }
            .table-container {
                overflow-x: auto;
            }
            .data-table th, .data-table td {
                padding: 14px 16px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/volunteer_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>My Distribution Logs</h1>
                <a href="record_distribution.php" class="btn-record-new"><i class="fas fa-plus"></i> Record New</a>
            </header>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Receiver Name</th>
                            <th>Mobile</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="4" class="empty-state">
                                <i class="fas fa-history"></i>
                                <p>No distribution records found.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php foreach ($records as $row): ?>
                        <tr>
                            <td>
                                <span class="date-badge">
                                    <i class="far fa-calendar-alt" style="color: #64748b;"></i>
                                    <?php echo date('d M Y', strtotime($row['distribution_date'])); ?>
                                </span>
                            </td>
                            <td><span class="receiver-name"><?php echo htmlspecialchars($row['receiver_name']); ?></span></td>
                            <td>
                                <span class="mobile-num">
                                    <i class="fas fa-phone-alt" style="font-size: 0.8rem; color: #94a3b8;"></i>
                                    <?php echo htmlspecialchars($row['receiver_mobile']); ?>
                                </span>
                            </td>
                            <td><span class="remarks-text"><?php echo htmlspecialchars($row['remarks']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
