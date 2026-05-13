<?php
// =============================================
// SERA BOOSTER - API Router
// api/index.php  (all endpoints via ?action=)
// Also handles direct file access:
//   api/status.php, api/login.php, etc.
// Made by Andhika Pratama Putra
// =============================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-App-Version');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$body = json_decode(file_get_contents('php://input'), true) ?: [];

// Determine action from URL or body
$action = basename($_SERVER['SCRIPT_NAME'], '.php');
if ($action === 'index') $action = $body['action'] ?? ($_GET['action'] ?? '');

switch ($action) {

    // ===== APP STATUS =====
    case 'status':
        $s = getAppStatus();
        jsonOut(['status' => $s['status'], 'message' => $s['message'], 'version' => $s['app_version']]);

    // ===== LOGIN =====
    case 'login':
    $username = trim($body['username'] ?? '');
    $password = $body['password'] ?? '';
    $deviceId = $body['device_id'] ?? null;

    if (!$username || !$password) {
        logLogin($username ?: 'unknown', 'failed', 'Username/password kosong');
        jsonOut(['success'=>false,'message'=>'Username dan password diperlukan']);
    }

    // Cek app status dulu
    $appSt = getAppStatus();
    if ($appSt['status'] === 'inactive') {
        jsonOut([
            'success'  => false,
            'app_status' => 'inactive',
            'message'  => $appSt['message'] ?: 'APLIKASI SEDANG DINONAKTIFKAN'
        ]);
    }
    if ($appSt['status'] === 'disabled_permanent') {
        jsonOut([
            'success'    => false,
            'app_status' => 'disabled_permanent',
            'message'    => $appSt['message'] ?: 'VERSI APLIKASI INI SUDAH DINONAKTIFKAN, HARAP UPDATE KE VERSI TERBARU'
        ]);
    }

    $user = getUserByUsername($username);
    if (!$user) {
        logLogin($username, 'failed', 'User tidak ditemukan', $deviceId);
        jsonOut(['success'=>false,'message'=>'Username atau password salah']);
    }

    if (!password_verify($password, $user['password'])) {
        logLogin($username, 'failed', 'Password salah', $deviceId);
        jsonOut(['success'=>false,'message'=>'Username atau password salah']);
    }

    if ($user['is_banned']) {
        $msg = $user['ban_permanent']
            ? 'Akun Anda diblokir secara permanen.'
            : 'Akun Anda diblokir sementara.';
        logLogin($username, 'banned', 'Akun diband', $deviceId);
        jsonOut([
            'success'    => false,
            'message'    => $msg,
            'banned'     => true,
            'ban_reason' => $user['ban_reason']
        ]);
    }

    $daysLeft = getDaysLeft($username);
    if ($daysLeft <= 0) {
        logLogin($username, 'expired', 'Akun expired', $deviceId);
        jsonOut([
            'success' => false,
            'message' => 'AKUN SUDAH EXPIRED, HUBUNGI ADMIN',
            'expired' => true
        ]);
    }

    $token = bin2hex(random_bytes(32));
    $db    = getDB();
    $stmt  = $db->prepare(
        "UPDATE users SET token=:t, last_login=datetime('now','localtime'),
         device_id=:d WHERE username=:u"
    );
    $stmt->bindValue(':t', $token,    SQLITE3_TEXT);
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    $stmt->execute();

    logLogin($username, 'success', 'Login berhasil', $deviceId);

    jsonOut([
        'success'          => true,
        'token'            => $token,
        'days_left'        => $daysLeft,
        'user'             => [
            'username'    => $user['username'],
            'expire_date' => $user['expire_date'],
        ],
        'expire_timestamp' => strtotime($user['expire_date'])
    ]);
    
        // Generate token
        $token = bin2hex(random_bytes(32));
        $db = getDB();
        $db->exec("UPDATE users SET token='" . SQLite3::escapeString($token) . "', last_login=datetime('now','localtime'), device_id='" . SQLite3::escapeString($deviceId ?? '') . "' WHERE username='" . SQLite3::escapeString($username) . "'");

        logLogin($username, 'success', 'Login berhasil', $deviceId);

        jsonOut([
            'success'   => true,
            'token'     => $token,
            'days_left' => $daysLeft,
            'user'      => [
                'username'    => $user['username'],
                'expire_date' => $user['expire_date'],
            ],
            'expire_timestamp' => strtotime($user['expire_date'])
        ]);

    // ===== CHECK EXPIRY =====
    case 'check_expiry':
        $username = $body['username'] ?? '';
        if (!$username) jsonOut(['days_left'=>0]);
        $days = getDaysLeft($username);
        $user = getUserByUsername($username);
        jsonOut(['days_left'=>$days, 'expire_date'=>$user['expire_date'] ?? null]);

    // ===== WARNINGS =====
    case 'warnings':
        $username = $body['username'] ?? null;
        $warnings = getActiveWarnings($username);
        jsonOut(['warnings'=>$warnings]);

    // ===== REDEEM =====
    case 'redeem':
        $username = $body['username'] ?? '';
        $code     = strtoupper(trim($body['code'] ?? ''));
        if (!$username || !$code) jsonOut(['success'=>false,'message'=>'Data tidak lengkap']);
        $result = redeemCode($username, $code, getClientIP());
        jsonOut($result);

    // ===== REDEEM HISTORY =====
    case 'redeem_history':
        $username = $body['username'] ?? '';
        if (!$username) jsonOut(['history'=>[]]);
        $db = getDB();
        $stmt = $db->prepare("SELECT code,days,redeemed_at as date FROM redeem_log WHERE username=:u ORDER BY redeemed_at DESC LIMIT 20");
        $stmt->bindValue(':u', $username, SQLITE3_TEXT);
        $res = $stmt->execute();
        $history = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $history[] = $row;
        jsonOut(['history'=>$history]);

    // ===== ADMIN ENDPOINTS (require session) =====
    // These are called from admin dashboard JS

    case 'admin_get_users':
        requireAdmin();
        jsonOut(['users'=>getAllUsers()]);

    case 'admin_create_user':
        requireAdmin();
        $u = trim($body['username'] ?? '');
        $p = $body['password'] ?? '';
        $d = (int)($body['days'] ?? 7);
        $n = $body['notes'] ?? '';
        if (!$u || !$p) jsonOut(['success'=>false,'message'=>'Data tidak lengkap']);
        if (getUserByUsername($u)) jsonOut(['success'=>false,'message'=>'Username sudah digunakan']);
        $ok = createUser($u, $p, $d, $n);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'CREATE_USER', $u, "Durasi: $d hari");
        jsonOut(['success'=>$ok,'message'=>$ok?'Akun berhasil dibuat':'Gagal membuat akun']);

    case 'admin_delete_user':
        requireAdmin();
        $u = $body['username'] ?? '';
        $ok = deleteUser($u);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'DELETE_USER', $u);
        jsonOut(['success'=>$ok]);

    case 'admin_reset_pass':
        requireAdmin();
        $u = $body['username'] ?? '';
        $p = $body['password'] ?? '';
        $ok = resetPassword($u, $p);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'RESET_PASSWORD', $u);
        jsonOut(['success'=>$ok]);

    case 'admin_add_time':
        requireAdmin();
        $u = $body['username'] ?? '';
        $d = (int)($body['days'] ?? 0);
        $ok = addUserTime($u, $d);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'ADD_TIME', $u, "+$d hari");
        jsonOut(['success'=>$ok,'new_days'=>getDaysLeft($u)]);

    case 'admin_reduce_time':
        requireAdmin();
        $u = $body['username'] ?? '';
        $d = (int)($body['days'] ?? 0);
        $ok = reduceUserTime($u, $d);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'REDUCE_TIME', $u, "-$d hari");
        jsonOut(['success'=>$ok,'new_days'=>getDaysLeft($u)]);

    case 'admin_search_user':
        requireAdmin();
        $u = $body['username'] ?? '';
        $user = getUserByUsername($u);
        if (!$user) jsonOut(['found'=>false]);
        $days = getDaysLeft($u);
        jsonOut(['found'=>true,'user'=>['username'=>$user['username'],'expire_date'=>$user['expire_date'],'is_banned'=>$user['is_banned'],'ban_reason'=>$user['ban_reason']],'days_left'=>$days]);

    case 'admin_ban':
        requireAdmin();
        $u = $body['username'] ?? '';
        $reason = $body['reason'] ?? 'Pelanggaran kebijakan';
        $perm = (bool)($body['permanent'] ?? true);
        $hours = (int)($body['hours'] ?? 0);
        $ok = banUser($u, $reason, $perm, $hours);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'BAN_USER', $u, $reason);
        jsonOut(['success'=>$ok]);

    case 'admin_unban':
        requireAdmin();
        $u = $body['username'] ?? '';
        $ok = unbanUser($u);
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'UNBAN_USER', $u);
        jsonOut(['success'=>$ok]);

    case 'admin_get_banned':
        requireAdmin();
        $db = getDB();
        $res = $db->query("SELECT username,ban_reason,ban_permanent,ban_until FROM users WHERE is_banned=1");
        $list = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
        jsonOut(['users'=>$list]);

    case 'admin_ban_log':
        requireAdmin();
        $db = getDB();
        $res = $db->query("SELECT * FROM ban_log ORDER BY logged_at DESC LIMIT 100");
        $list = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
        jsonOut(['logs'=>$list]);

    case 'admin_create_redeem':
        requireAdmin();
        $code     = strtoupper(trim($body['code'] ?? ''));
        $days     = (int)($body['days'] ?? 7);
        $count    = (int)($body['count'] ?? 1);
        $maxUses  = (int)($body['max_uses'] ?? 1);
        $expireAt = $body['expire_at'] ?? null;
        $notes    = $body['notes'] ?? '';
        $created  = [];
        $failed   = 0;
        for ($i = 0; $i < $count; $i++) {
            $c = ($count === 1 && $code) ? $code : generateCode();
            if (createRedeemCode($c, $days, $maxUses, $expireAt, $notes)) {
                $created[] = $c;
            } else {
                $failed++;
            }
        }
        logAdminAction($_SESSION['admin_username'] ?? 'admin', 'CREATE_REDEEM', null, count($created)." kode dibuat");
        jsonOut(['success'=>!empty($created),'codes'=>$created,'failed'=>$failed]);

    case 'admin_get_redeem':
        requireAdmin();
        $db = getDB();
        $res = $db->query("SELECT * FROM redeem_codes ORDER BY created_at DESC");
        $list = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
        // Stats
        $avail   = $db->querySingle("SELECT COUNT(*) FROM redeem_codes WHERE status='available'");
        $used    = $db->querySingle("SELECT COUNT(*) FROM redeem_codes WHERE status='used'");
        $expired = $db->querySingle("SELECT COUNT(*) FROM redeem_codes WHERE expire_at IS NOT NULL AND expire_at < datetime('now','localtime')");
        jsonOut(['codes'=>$list,'stats'=>['available'=>$avail,'used'=>$used,'expired'=>$expired]]);

    case 'admin_delete_redeem':
        requireAdmin();
        $code = $body['code'] ?? '';
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM redeem_codes WHERE code=:c");
        $stmt->bindValue(':c', $code, SQLITE3_TEXT);
        $ok = $stmt->execute() !== false;
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'DELETE_REDEEM', $code);
        jsonOut(['success'=>$ok]);

    case 'admin_check_code':
        requireAdmin();
        $code = strtoupper(trim($body['code'] ?? ''));
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM redeem_codes WHERE code=:c");
        $stmt->bindValue(':c', $code, SQLITE3_TEXT);
        $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
        if (!$row) jsonOut(['found'=>false]);
        jsonOut(['found'=>true,'code'=>$row]);

    case 'admin_set_app_status':
        requireAdmin();
        $status  = $body['status'] ?? 'active';
        $message = $body['message'] ?? null;
        $version = $body['version'] ?? null;
        $ok = setAppStatus($status, $message, $version);
        logAdminAction($_SESSION['admin_username'] ?? 'admin', 'SET_APP_STATUS', null, "status=$status");
        jsonOut(['success'=>$ok,'status'=>$status]);

    case 'admin_get_app_status':
        requireAdmin();
        jsonOut(getAppStatus());

    case 'admin_create_warning':
        requireAdmin();
        $target  = $body['target'] ?? 'all';
        $message = $body['message'] ?? '';
        $level   = $body['level'] ?? 'info';
        $ok = createWarning($target, $message, $level, $_SESSION['admin_username'] ?? 'admin');
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'CREATE_WARNING', $target, $message);
        jsonOut(['success'=>$ok]);

    case 'admin_get_warnings':
        requireAdmin();
        $db = getDB();
        $res = $db->query("SELECT * FROM warnings ORDER BY created_at DESC LIMIT 50");
        $list = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
        jsonOut(['warnings'=>$list]);

    case 'admin_dismiss_warning':
        requireAdmin();
        $id = (int)($body['id'] ?? 0);
        dismissWarning($id);
        jsonOut(['success'=>true]);

    case 'admin_logs':
        requireAdmin();
        $type = $body['type'] ?? 'login';
        $db = getDB();
        $map = ['login'=>'login_log','redeem'=>'redeem_log','ban'=>'ban_log','admin'=>'admin_log','error'=>'error_log'];
        $table = $map[$type] ?? 'login_log';
        $res = $db->query("SELECT * FROM $table ORDER BY " . ($type==='error'?'logged_at':'logged_at') . " DESC LIMIT 200");
        $list = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
        jsonOut(['logs'=>$list]);

    case 'admin_change_creds':
        requireAdmin();
        $targetAdmin = $body['target'] ?? '';
        $oldPass     = $body['old_password'] ?? '';
        $newUser     = $body['new_username'] ?? '';
        $newPass     = $body['new_password'] ?? '';
        if (!verifyAdmin($_SESSION['admin_username'], $oldPass)) {
            jsonOut(['success'=>false,'message'=>'Password lama salah']);
        }
        $db = getDB();
        if ($newUser) {
            $stmt = $db->prepare("UPDATE admins SET username=:u WHERE username=:old");
            $stmt->bindValue(':u', $newUser, SQLITE3_TEXT);
            $stmt->bindValue(':old', $targetAdmin, SQLITE3_TEXT);
            $stmt->execute();
            $_SESSION['admin_username'] = $newUser;
        }
        if ($newPass) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $adm = $newUser ?: $targetAdmin;
            $stmt2 = $db->prepare("UPDATE admins SET password=:p WHERE username=:u");
            $stmt2->bindValue(':p', $hash, SQLITE3_TEXT);
            $stmt2->bindValue(':u', $adm,  SQLITE3_TEXT);
            $stmt2->execute();
        }
        logAdminAction($_SESSION['admin_username'], 'CHANGE_CREDENTIALS', $targetAdmin);
        jsonOut(['success'=>true,'message'=>'Kredensial berhasil diubah']);

    case 'admin_add_admin':
        requireAdmin();
        $u = $body['username'] ?? '';
        $p = $body['password'] ?? '';
        if (!$u || !$p) jsonOut(['success'=>false,'message'=>'Data tidak lengkap']);
        $hash = password_hash($p, PASSWORD_BCRYPT);
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO admins (username,password) VALUES (:u,:p)");
        $stmt->bindValue(':u', $u, SQLITE3_TEXT);
        $stmt->bindValue(':p', $hash, SQLITE3_TEXT);
        $ok = $stmt->execute() !== false;
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'ADD_ADMIN', $u);
        jsonOut(['success'=>$ok,'message'=>$ok?'Admin ditambahkan':'Username sudah ada']);

    case 'admin_delete_admin':
        requireAdmin();
        $u = $body['username'] ?? '';
        if ($u === 'SERAMIN') jsonOut(['success'=>false,'message'=>'Admin utama tidak bisa dihapus']);
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM admins WHERE username=:u");
        $stmt->bindValue(':u', $u, SQLITE3_TEXT);
        $ok = $stmt->execute() !== false;
        if ($ok) logAdminAction($_SESSION['admin_username'] ?? 'admin', 'DELETE_ADMIN', $u);
        jsonOut(['success'=>$ok]);

    case 'admin_backup_db':
        requireAdmin();
        $backupPath = __DIR__ . '/../database/backup_' . date('Ymd_His') . '.db';
        $ok = copy(DB_PATH, $backupPath);
        logAdminAction($_SESSION['admin_username'] ?? 'admin', 'BACKUP_DB');
        jsonOut(['success'=>$ok,'file'=>basename($backupPath)]);

    case 'admin_export_users':
        requireAdmin();
        $csv = exportUsersCSV();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="users_' . date('Ymd') . '.csv"');
        echo $csv;
        exit;

    case 'admin_export_redeem':
        requireAdmin();
        $csv = exportRedeemCSV();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="redeem_' . date('Ymd') . '.csv"');
        echo $csv;
        exit;

    default:
        jsonOut(['error'=>'Unknown action: ' . $action], 404);
}
