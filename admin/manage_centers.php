<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['admin']);

// Fetch all centers
$centers = $pdo->query("SELECT * FROM centers ORDER BY center_name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Centers | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <div>
                    <h1>Manage Centers</h1>
                    <p style="color: #64748b;">Add and manage SMVS centers globally.</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <i class="fas fa-plus"></i> Add New Center
                </button>
            </header>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Center Name</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($centers as $c): ?>
                        <tr>
                            <td><strong><?php echo h($c['center_name']); ?></strong></td>
                            <td style="color: #64748b; font-family: monospace;"><?php echo h($c['username']); ?></td>
                            <td><span class="badge badge-success">Active</span></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn" style="background: #e2e8f0; padding: 6px 12px; font-size: 0.8rem;" onclick='editCenter(<?php echo json_encode($c); ?>)'>Edit</button>
                                    <a href="../api/centers.php?action=remove&id=<?php echo $c['id']; ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;" onclick="return confirm('Delete this center and all its data?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h2 style="font-family: 'Outfit'; margin-bottom: 2rem;">Add New Center</h2>
            <form id="addCenterForm">
                <div class="form-group">
                    <label>Center Name</label>
                    <input type="text" name="center_name" class="form-control" placeholder="e.g. Nikol" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Login username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Login password" required>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 2;">Create Center</button>
                    <button type="button" class="btn" style="flex: 1; background: #f1f5f9;" onclick="closeModal('addModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2 style="font-family: 'Outfit'; margin-bottom: 2rem;">Edit Center</h2>
            <form id="editCenterForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Center Name</label>
                    <input type="text" name="center_name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password (Leave blank to keep same)</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter new password">
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 2;">Update Center</button>
                    <button type="button" class="btn" style="flex: 1; background: #f1f5f9;" onclick="closeModal('editModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function editCenter(center) {
            document.getElementById('edit_id').value = center.id;
            document.getElementById('edit_name').value = center.center_name;
            document.getElementById('edit_username').value = center.username;
            openModal('editModal');
        }

        document.getElementById('addCenterForm').onsubmit = async (e) => {
            e.preventDefault();
            const res = await fetch('../api/centers.php?action=add_new', { method: 'POST', body: new FormData(e.target) });
            const data = await res.json();
            if (data.success) location.reload(); else alert(data.message);
        };

        document.getElementById('editCenterForm').onsubmit = async (e) => {
            e.preventDefault();
            const res = await fetch('../api/centers.php?action=modify', { method: 'POST', body: new FormData(e.target) });
            const data = await res.json();
            if (data.success) location.reload(); else alert(data.message);
        };
    </script>
</body>
</html>
