<!-- Mobile Header -->
<div class="mobile-header no-print">
    <div class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
</div>

<!-- Overlay for Mobile Sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="mainSidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            <span>ADMIN PANEL</span>
        </div>
    </div>
    
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
    <ul class="sidebar-menu">
        <li class="menu-label">Main Console</li>
        <li><a href="dashboard.php" class="<?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="manage_centers.php" class="<?php echo $currentPage == 'manage_centers.php' ? 'active' : ''; ?>"><i class="fas fa-place-of-worship"></i> Manage Centers</a></li>
        <li><a href="manage_volunteers.php" class="<?php echo $currentPage == 'manage_volunteers.php' ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> Manage Volunteers</a></li>
        
        <li class="menu-label">Global Reports</li>
        <li><a href="form_filling_reports.php" class="<?php echo $currentPage == 'form_filling_reports.php' ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> All FF Reports</a></li>
        <li><a href="distribution_reports.php" class="<?php echo $currentPage == 'distribution_reports.php' ? 'active' : ''; ?>"><i class="fas fa-truck-loading"></i> All Dist. Reports</a></li>
        <li><a href="global-attendance.php" class="<?php echo $currentPage == 'global-attendance.php' ? 'active' : ''; ?>"><i class="fas fa-globe"></i> Global Attendance</a></li>

        <li class="menu-label">History & Archives</li>
        <li><a href="campaign_history.php" class="<?php echo $currentPage == 'campaign_history.php' ? 'active' : ''; ?>"><i class="fas fa-archive"></i> Campaign History</a></li>
        
        <li class="menu-label">System</li>
        <li><a href="settings.php" class="<?php echo $currentPage == 'settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> System Settings</a></li>
        
        <li class="sidebar-logout">
            <a href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
    <div style="text-align: center; font-size: 0.75rem; color: rgba(255,255,255,0.3); margin-top: 1.5rem; letter-spacing: 0.5px; padding-bottom: 10px;">
        &copy; <?php echo date('Y'); ?> SMVS InamVitran.<br>All rights reserved.
    </div>
</aside>

<script>
function toggleSidebar() {
    document.getElementById('mainSidebar').classList.toggle('active');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}
</script>
