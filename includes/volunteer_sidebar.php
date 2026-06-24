<!-- Mobile Header -->
<div class="mobile-header no-print">
    <div class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
</div>

<!-- Overlay for Mobile Sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="sidebar no-print" id="mainSidebar">
    <div class="sidebar-header">
        <i class="fas fa-hands-helping"></i>
        <span>VOLUNTEER PANEL</span>
    </div>
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <?php if (isset($_SESSION['dept_id']) && $_SESSION['dept_id'] == 2): ?>
            <li><a href="record_distribution.php" class="<?php echo $currentPage == 'record_distribution.php' ? 'active' : ''; ?>"><i class="fas fa-truck-loading"></i> Record Distribution</a></li>
            <li><a href="view_distribution.php" class="<?php echo $currentPage == 'view_distribution.php' ? 'active' : ''; ?>"><i class="fas fa-list-alt"></i> View History</a></li>
        <?php else: ?>
            <li><a href="fill_form.php" class="<?php echo $currentPage == 'fill_form.php' ? 'active' : ''; ?>"><i class="fas fa-file-signature"></i> Fill New Form</a></li>
            <li><a href="view_forms.php" class="<?php echo $currentPage == 'view_forms.php' ? 'active' : ''; ?>"><i class="fas fa-list-alt"></i> View Submitted Forms</a></li>
        <?php endif; ?>
        <li class="sidebar-logout"><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
    <div style="text-align: center; font-size: 0.75rem; color: rgba(255,255,255,0.3); margin-top: 1.5rem; letter-spacing: 0.5px; padding-bottom: 10px;">
        &copy; <?php echo date('Y'); ?> SMVS InamVitran.<br>All rights reserved.
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('mainSidebar').classList.toggle('active');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}
</script>
