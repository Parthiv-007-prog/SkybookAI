<?php
require_once '../includes/functions.php';
requireAdminLogin();

$db = $GLOBALS['db'];

// Block/Unblock
if (isset($_GET['block'])) {
    $id = (int)$_GET['block'];
    $db->execute("UPDATE users SET is_blocked=1 WHERE id=?", 'i', [$id]);
    flashMessage('success','User blocked.'); redirect(APP_URL.'/admin/manage-users.php');
}
if (isset($_GET['unblock'])) {
    $id = (int)$_GET['unblock'];
    $db->execute("UPDATE users SET is_blocked=0 WHERE id=?", 'i', [$id]);
    flashMessage('success','User unblocked.'); redirect(APP_URL.'/admin/manage-users.php');
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->execute("DELETE FROM users WHERE id=?", 'i', [$id]);
    flashMessage('success','User deleted.'); redirect(APP_URL.'/admin/manage-users.php');
}

$search = sanitize($_GET['search'] ?? '');
if ($search) {
    $users = $db->fetchAll("SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC", 'ss', ["%$search%","%$search%"]);
} else {
    $users = $db->fetchAll("SELECT * FROM users ORDER BY created_at DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — SkyBook AI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
        body { background:#f0f4ff; margin:0; }
        .search-bar { display:flex; gap:1rem; margin-bottom:1.5rem; }
        .search-bar input { flex:1; padding:.8rem 1rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.95rem; }
        .search-bar input:focus { border-color:#0066ff; outline:none; }
        .search-bar button { background:#0066ff; color:#fff; border:none; padding:.8rem 1.5rem; border-radius:8px; font-weight:600; cursor:pointer; }
        .btn-block   { background:#ffc107; color:#333; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .btn-unblock { background:#28a745; color:#fff; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .btn-del     { background:#dc3545; color:#fff; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .avatar { width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#0066ff,#00d4ff); display:inline-flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:.9rem; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:1rem;">
                <button id="sidebarToggle" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">☰</button>
                <span class="page-title">👥 Manage Users</span>
            </div>
            <span style="color:#666;font-size:.9rem;"><?= count($users) ?> users total</span>
        </div>

        <div class="dashboard-content">
            <?php displayFlash(); ?>

            <form method="GET" class="search-bar">
                <input type="text" name="search" placeholder="🔍 Search by name or email..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Search</button>
                <?php if ($search): ?><a href="manage-users.php" style="padding:.8rem 1rem;background:#6c757d;color:#fff;border-radius:8px;font-weight:600;">Clear</a><?php endif; ?>
            </form>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Gender</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.8rem;">
                                    <div class="avatar"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                                    <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                            <td><?= ucfirst($u['gender'] ?? '—') ?></td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['is_blocked']): ?>
                                <span class="badge badge-danger">Blocked</span>
                                <?php else: ?>
                                <span class="badge badge-success">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['is_blocked']): ?>
                                <a href="?unblock=<?= $u['id'] ?>"><button class="btn-unblock">✓ Unblock</button></a>
                                <?php else: ?>
                                <a href="?block=<?= $u['id'] ?>"><button class="btn-block">⊘ Block</button></a>
                                <?php endif; ?>
                                <a href="?delete=<?= $u['id'] ?>" onclick="return confirm('Delete this user and all their data?')">
                                    <button class="btn-del">🗑️</button>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                        <tr><td colspan="7" style="text-align:center;color:#aaa;padding:2rem;">No users found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="../js/script.js"></script>
</body>
</html>
