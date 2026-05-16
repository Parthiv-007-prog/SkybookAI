<?php
require_once 'includes/functions.php';

if (isLoggedIn()) { redirect(APP_URL . '/dashboard.php'); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        global $db;
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ?", 's', [$email]);
        if ($user && verifyPassword($password, $user['password'])) {
            if ($user['is_blocked']) {
                $error = 'Your account has been suspended. Contact support.';
            } else {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email']= $user['email'];
                $redirect = $_GET['redirect'] ?? (APP_URL . '/dashboard.php');
                flashMessage('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect($redirect);
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:linear-gradient(135deg,#001f3f 0%,#003080 50%,#0066ff 100%); min-height:100vh; display:flex; flex-direction:column; }
        .login-wrap { flex:1; display:flex; align-items:center; justify-content:center; padding:2rem; }
        .login-box { background:#fff; border-radius:20px; padding:3rem; width:100%; max-width:440px; box-shadow:0 20px 60px rgba(0,0,0,.3); }
        .login-box h2 { text-align:center; color:#001f3f; font-size:2rem; margin-bottom:.5rem; }
        .login-box .sub { text-align:center; color:#666; margin-bottom:2rem; }
        .form-group { margin-bottom:1.2rem; }
        .form-group label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.9rem; }
        .form-group input { width:100%; padding:.9rem 1rem; border:2px solid #e0e0e0; border-radius:10px; font-size:1rem; transition:all .3s; }
        .form-group input:focus { border-color:#0066ff; outline:none; box-shadow:0 0 0 3px rgba(0,102,255,.1); }
        .btn-login { width:100%; padding:1rem; background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; border:none; border-radius:25px; font-size:1.1rem; font-weight:700; cursor:pointer; transition:all .3s; }
        .btn-login:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,102,255,.4); }
        .forgot { text-align:right; margin-top:-.5rem; margin-bottom:1rem; }
        .forgot a { color:#0066ff; font-size:.9rem; }
        .register-link { text-align:center; margin-top:1.5rem; color:#666; }
        .register-link a { color:#0066ff; font-weight:600; }
        .error-box { background:#fff0f0; border-left:4px solid #dc3545; padding:1rem; border-radius:8px; margin-bottom:1.5rem; color:#721c24; font-size:.95rem; }
        .divider { text-align:center; color:#aaa; margin:1.5rem 0; position:relative; }
        .divider::before, .divider::after { content:''; position:absolute; top:50%; width:40%; height:1px; background:#e0e0e0; }
        .divider::before { left:0; } .divider::after { right:0; }
        .admin-link { text-align:center; margin-top:1rem; }
        .admin-link a { color:#6f42c1; font-size:.9rem; font-weight:600; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="index.html">Home</a></li>
            <li><a href="register.php">Register</a></li>
        </ul>
    </div>
</nav>

<div class="login-wrap">
    <div class="login-box">
        <h2>✈️ Welcome Back</h2>
        <p class="sub">Sign in to your SkyBook AI account</p>

        <?php if ($error): ?>
        <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php displayFlash(); ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>📧 Email Address</label>
                <input type="email" name="email" placeholder="john@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>🔒 Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>
            <div class="forgot"><a href="#">Forgot Password?</a></div>
            <button type="submit" class="btn-login">🚀 Sign In</button>
        </form>

        <div class="divider">or</div>
        <p class="register-link">Don't have an account? <a href="register.php">Create one free</a></p>
        <p class="admin-link"><a href="admin/index.php">🔐 Admin Login</a></p>
    </div>
</div>

<script src="js/script.js"></script>
</body>
</html>
