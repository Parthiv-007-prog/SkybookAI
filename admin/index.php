<?php
require_once '../includes/functions.php';

if (isAdminLoggedIn()) { redirect(APP_URL . '/admin/admin-dashboard.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    global $db;
    $admin = $db->fetchOne("SELECT * FROM admins WHERE email = ? AND is_active = 1", 's', [$email]);
    if ($admin && verifyPassword($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        $db->execute("UPDATE admins SET last_login=NOW() WHERE id=?", 'i', [$admin['id']]);
        redirect(APP_URL . '/admin/admin-dashboard.php');
    } else {
        $error = 'Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — SkyBook AI</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { background:linear-gradient(135deg,#001f3f,#003080); min-height:100vh; display:flex; align-items:center; justify-content:center; }
        .admin-login { background:#fff; border-radius:20px; padding:3rem; width:100%; max-width:420px; box-shadow:0 20px 60px rgba(0,0,0,.4); }
        .admin-login h2 { text-align:center; color:#001f3f; font-size:1.8rem; margin-bottom:.5rem; }
        .admin-login .sub { text-align:center; color:#888; margin-bottom:2rem; font-size:.9rem; }
        .form-group { margin-bottom:1.2rem; }
        .form-group label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.9rem; }
        .form-group input { width:100%; padding:.9rem; border:2px solid #e0e0e0; border-radius:10px; font-size:1rem; transition:all .3s; }
        .form-group input:focus { border-color:#001f3f; outline:none; }
        .btn-admin-login { width:100%; padding:1rem; background:linear-gradient(135deg,#001f3f,#003080); color:#fff; border:none; border-radius:25px; font-size:1.1rem; font-weight:700; cursor:pointer; transition:all .3s; }
        .btn-admin-login:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,31,63,.4); }
        .error-box { background:#fff0f0; border-left:4px solid #dc3545; padding:1rem; border-radius:8px; margin-bottom:1.5rem; color:#721c24; font-size:.9rem; }
        .back-link { text-align:center; margin-top:1.5rem; }
        .back-link a { color:#0066ff; font-size:.9rem; }
    </style>
</head>
<body>
<div class="admin-login">
    <h2>🔐 Admin Portal</h2>
    <p class="sub">SkyBook AI Administration</p>
    <?php if ($error): ?>
    <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>📧 Admin Email</label>
            <input type="email" name="email" placeholder="admin@skybook.ai" required autofocus>
        </div>
        <div class="form-group">
            <label>🔒 Password</label>
            <input type="password" name="password" placeholder="Admin password" required>
        </div>
        <button type="submit" class="btn-admin-login">🚀 Sign In to Admin</button>
    </form>
    <p class="back-link"><a href="../index.html">← Back to SkyBook AI</a></p>
</div>
</body>
</html>
