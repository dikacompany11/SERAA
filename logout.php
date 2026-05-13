<?php
// =============================================
// SERA BOOSTER - Admin Logout
// logout.php
// =============================================
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['admin_username'])) {
    logAdminAction($_SESSION['admin_username'], 'LOGOUT', null, 'Logout berhasil');
}
session_destroy();
header('Location: login.php');
exit;
