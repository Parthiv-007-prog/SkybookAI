<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo"><span>✈️</span> SkyBook AI</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <ul>
            <li>
                <a href="admin-dashboard.php" class="<?= $current === 'admin-dashboard.php' ? 'active' : '' ?>">
                    <span class="icon">📊</span><span class="label">Dashboard</span>
                </a>
            </li>
        </ul>
        <div class="nav-section">Management</div>
        <ul>
            <li>
                <a href="manage-flights.php" class="<?= $current === 'manage-flights.php' ? 'active' : '' ?>">
                    <span class="icon">✈️</span><span class="label">Flights</span>
                </a>
            </li>
            <li>
                <a href="bookings.php" class="<?= $current === 'bookings.php' ? 'active' : '' ?>">
                    <span class="icon">📋</span><span class="label">Bookings</span>
                </a>
            </li>
            <li>
                <a href="manage-users.php" class="<?= $current === 'manage-users.php' ? 'active' : '' ?>">
                    <span class="icon">👥</span><span class="label">Users</span>
                </a>
            </li>
        </ul>
        <div class="nav-section">Reports</div>
        <ul>
            <li>
                <a href="analytics.php" class="<?= $current === 'analytics.php' ? 'active' : '' ?>">
                    <span class="icon">📈</span><span class="label">Analytics</span>
                </a>
            </li>
        </ul>
        <div class="nav-section">System</div>
        <ul>
            <li>
                <a href="../index.html">
                    <span class="icon">🌐</span><span class="label">View Site</span>
                </a>
            </li>
            <li>
                <a href="admin-logout.php">
                    <span class="icon">🚪</span><span class="label">Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</div>
