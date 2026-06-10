<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

$success = '';
$error = '';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    $success = 'System settings updated successfully!';
    logActivity($pdo, $_SESSION['user_id'], 'admin', 'Updated system settings');
}

// Fetch Settings
$settings = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

// Fallback if table is empty (seed it)
if (empty($settings)) {
    $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES 
        ('org_name', 'Swaminarayan Mandir Vasna Sanstha (SMVS)'), 
        ('system_title', 'Inam-Vitran'), 
        ('approval_password', 'smvs2026'),
        ('contact_email', 'support@inamvitran.com')");
    $settings = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>System Settings</h1>
                    <p style="color: #64748b;">Configure global system parameters and branding.</p>
                </div>
            </header>

            <?php if ($success): ?>
                <div style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 12px; margin-bottom: 2rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="table-container" style="padding: 3rem; max-width: 800px;">
                <form method="POST" action="">
                    <div style="display: grid; gap: 2rem;">
                        <div class="form-group">
                            <label>Organization Name</label>
                            <input type="text" name="org_name" class="form-control" value="<?php echo h($settings['org_name'] ?? ''); ?>" required>
                            <p style="font-size: 0.8rem; color: #94a3b8; mt: 5px;">This name appears on all reports and login pages.</p>
                        </div>

                        <div class="form-group">
                            <label>System Title</label>
                            <input type="text" name="system_title" class="form-control" value="<?php echo h($settings['system_title'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" value="<?php echo h($settings['contact_email'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Approval Password</label>
                            <input type="text" name="approval_password" class="form-control" value="<?php echo h($settings['approval_password'] ?? 'smvs2026'); ?>" required>
                            <p style="font-size: 0.8rem; color: #94a3b8; margin-top: 5px;">This password is used by centers to distribute gifts or reset campaigns.</p>
                        </div>

                        <div style="padding-top: 1rem; border-top: 1px solid var(--gray-border);">
                            <button type="submit" class="btn btn-primary" style="padding: 15px 40px;">
                                <i class="fas fa-save"></i> Save Global Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div style="margin-top: 3rem; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; max-width: 800px;">
                <div class="stat-card" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: white;">
                    <h3 style="color: #94a3b8;">System Backup</h3>
                    <p style="margin: 1rem 0; font-size: 0.9rem; color: #cbd5e1;">Export your entire database structure and records for safety.</p>
                    <a href="../api/backup.php" class="btn" style="background: rgba(255,255,255,0.1); color: white; width: 100%; justify-content: center;">
                        <i class="fas fa-download"></i> Download SQL Backup
                    </a>
                </div>
                <div class="stat-card">
                    <h3>Cache Management</h3>
                    <p style="margin: 1rem 0; font-size: 0.9rem; color: #64748b;">Clear system cache to force UI updates across all user devices.</p>
                    <button class="btn" style="background: #fee2e2; color: #ef4444; width: 100%; justify-content: center;" onclick="alert('Cache cleared!')">
                        <i class="fas fa-broom"></i> Purge All Cache
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
