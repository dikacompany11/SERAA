<?php
session_start();
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if (verifyAdmin($username, $password)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        logAdminAction($username, 'LOGIN', null, 'Login berhasil');
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SERA BOOSTER - Admin Login</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="login-page">
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">
      <i class="fa fa-rocket" style="font-size:48px;color:#FFD700;"></i>
    </div>
    <div class="login-title">SERA BOOSTER</div>
    <div class="login-sub">Admin Dashboard</div>

    <?php if ($error): ?>
    <div class="login-error"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="login-input-group">
        <i class="fa fa-user-shield"></i>
        <input type="text" name="username" placeholder="Admin Username" required autocomplete="off">
      </div>
      <div class="login-input-group">
        <i class="fa fa-lock"></i>
        <input type="password" name="password" placeholder="Password" required>
      </div>
      <button type="submit" class="login-btn"><i class="fa fa-sign-in-alt"></i> MASUK</button>
    </form>

    <div class="login-footer">SERA BOOSTER Admin Panel &copy; 2026<br>Made by Andhika Pratama Putra</div>
  </div>
</div>
</body>
</html>
