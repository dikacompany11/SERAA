<?php
// =============================================
// SERA BOOSTER - Helper Functions
// includes/functions.php
// =============================================

function jsonOut($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getClientIP() {
    foreach (['HTTP_CLIENT_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) return $_SERVER[$key];
    }
    return '0.0.0.0';
}

// ===== AUTH =====
function verifyAdmin($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT password FROM admins WHERE username=:u");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    $res = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if (!$res) return false;
    if (password_verify($password, $res['password'])) {
        $db->exec("UPDATE admins SET last_login=datetime('now','localtime') WHERE username=" . SQLite3::escapeString($username));
        return true;
    }
    return false;
}

function requireAdmin() {
    session_start();
    if (!isset($_SESSION['admin_logged_in'])) jsonOut(['error' => 'Unauthorized'], 401);
}

// ===== USERS =====
function createUser($username, $password, $days, $notes = '') {
    $db = getDB();
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $expire = date('Y-m-d H:i:s', strtotime("+{$days} days"));
    $stmt = $db->prepare("INSERT INTO users (username,password,expire_date,duration_days,notes) VALUES (:u,:p,:e,:d,:n)");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    $stmt->bindValue(':p', $hash,     SQLITE3_TEXT);
    $stmt->bindValue(':e', $expire,   SQLITE3_TEXT);
    $stmt->bindValue(':d', $days,     SQLITE3_INTEGER);
    $stmt->bindValue(':n', $notes,    SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function getUserByUsername($username) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username=:u");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    return $stmt->execute()->fetchArray(SQLITE3_ASSOC);
}

function getAllUsers() {
    $db = getDB();
    $res = $db->query("SELECT id,username,expire_date,duration_days,is_banned,ban_reason,last_login,notes,
        CAST((julianday(expire_date) - julianday('now')) AS INTEGER) as days_left
        FROM users ORDER BY created_at DESC");
    $users = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) $users[] = $row;
    return $users;
}

function deleteUser($username) {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM users WHERE username=:u");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function resetPassword($username, $newPass) {
    $db = getDB();
    $hash = password_hash($newPass, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE users SET password=:p WHERE username=:u");
    $stmt->bindValue(':p', $hash,     SQLITE3_TEXT);
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function addUserTime($username, $days) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET expire_date=datetime(expire_date,'+' || :d || ' days') WHERE username=:u");
    $stmt->bindValue(':d', $days,     SQLITE3_TEXT);
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function reduceUserTime($username, $days) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET expire_date=datetime(expire_date,'-' || :d || ' days') WHERE username=:u");
    $stmt->bindValue(':d', $days,     SQLITE3_TEXT);
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function getDaysLeft($username) {
    $db = getDB();
    $stmt = $db->prepare("SELECT CAST((julianday(expire_date) - julianday('now')) AS INTEGER) as dl FROM users WHERE username=:u");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    return $row ? (int)$row['dl'] : -1;
}

// ===== BAN =====
function banUser($username, $reason, $permanent, $hours = 0) {
    $db = getDB();
    $banUntil = null;
    if (!$permanent && $hours > 0) {
        $banUntil = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));
    }
    $stmt = $db->prepare("UPDATE users SET is_banned=1, ban_reason=:r, ban_permanent=:perm, ban_until=:bu WHERE username=:u");
    $stmt->bindValue(':r',    $reason,    SQLITE3_TEXT);
    $stmt->bindValue(':perm', $permanent ? 1 : 0, SQLITE3_INTEGER);
    $stmt->bindValue(':bu',   $banUntil,  SQLITE3_TEXT);
    $stmt->bindValue(':u',    $username,  SQLITE3_TEXT);
    $ok = $stmt->execute() !== false;
    if ($ok) {
        $db->exec("INSERT INTO ban_log (username,action,reason) VALUES ('" .
            SQLite3::escapeString($username) . "','BANNED','" .
            SQLite3::escapeString($reason) . "')");
    }
    return $ok;
}

function unbanUser($username) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET is_banned=0, ban_reason=NULL, ban_permanent=0, ban_until=NULL WHERE username=:u");
    $stmt->bindValue(':u', $username, SQLITE3_TEXT);
    $ok = $stmt->execute() !== false;
    if ($ok) {
        $db->exec("INSERT INTO ban_log (username,action,reason) VALUES ('" .
            SQLite3::escapeString($username) . "','UNBANNED','Admin action')");
    }
    return $ok;
}

// ===== REDEEM =====
function generateCode($length = 12) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = 'SERA-';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars)-1)];
        if ($i === 3 || $i === 7) $code .= '-';
    }
    return $code;
}

function createRedeemCode($code, $days, $maxUses, $expireAt = null, $notes = '') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO redeem_codes (code,days,max_uses,expire_at,notes) VALUES (:c,:d,:m,:e,:n)");
    $stmt->bindValue(':c', $code,    SQLITE3_TEXT);
    $stmt->bindValue(':d', $days,    SQLITE3_INTEGER);
    $stmt->bindValue(':m', $maxUses, SQLITE3_INTEGER);
    $stmt->bindValue(':e', $expireAt, SQLITE3_TEXT);
    $stmt->bindValue(':n', $notes,   SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function redeemCode($username, $code, $ip = null) {
    $db = getDB();

    // Check code
    $stmt = $db->prepare("SELECT * FROM redeem_codes WHERE code=:c");
    $stmt->bindValue(':c', $code, SQLITE3_TEXT);
    $rc = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if (!$rc) return ['success'=>false,'message'=>'Kode tidak ditemukan','reason'=>'invalid'];
    if ($rc['status'] === 'used' || $rc['used_count'] >= $rc['max_uses']) return ['success'=>false,'message'=>'Kode sudah terpakai','reason'=>'used'];
    if ($rc['expire_at'] && strtotime($rc['expire_at']) < time()) return ['success'=>false,'message'=>'Kode sudah expired','reason'=>'expired'];

    // Check user
    $user = getUserByUsername($username);
    if (!$user) return ['success'=>false,'message'=>'User tidak ditemukan','reason'=>'invalid'];

    // Apply
    addUserTime($username, $rc['days']);
    $newDays = getDaysLeft($username);

    // Update redeem code usage
    $newUsed = $rc['used_count'] + 1;
    $newStatus = $newUsed >= $rc['max_uses'] ? 'used' : 'available';
    $db->exec("UPDATE redeem_codes SET used_count=$newUsed, status='$newStatus' WHERE code='" . SQLite3::escapeString($code) . "'");

    // Log
    $stmt2 = $db->prepare("INSERT INTO redeem_log (username,code,days,ip) VALUES (:u,:c,:d,:ip)");
    $stmt2->bindValue(':u', $username, SQLITE3_TEXT);
    $stmt2->bindValue(':c', $code,     SQLITE3_TEXT);
    $stmt2->bindValue(':d', $rc['days'], SQLITE3_INTEGER);
    $stmt2->bindValue(':ip', $ip,      SQLITE3_TEXT);
    $stmt2->execute();

    return ['success'=>true,'days'=>$rc['days'],'new_days'=>$newDays,'message'=>'Redeem berhasil'];
}

// ===== APP STATUS =====
function getAppStatus() {
    $db = getDB();
    return $db->querySingle("SELECT * FROM app_status WHERE id=1", true);
}

function setAppStatus($status, $message = null, $version = null) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE app_status SET status=:s, message=:m, app_version=:v, updated_at=datetime('now','localtime') WHERE id=1");
    $stmt->bindValue(':s', $status,  SQLITE3_TEXT);
    $stmt->bindValue(':m', $message, SQLITE3_TEXT);
    $stmt->bindValue(':v', $version, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

// ===== WARNINGS =====
function createWarning($target, $message, $level, $createdBy) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO warnings (target,message,level,created_by) VALUES (:t,:m,:l,:cb)");
    $stmt->bindValue(':t',  $target,    SQLITE3_TEXT);
    $stmt->bindValue(':m',  $message,   SQLITE3_TEXT);
    $stmt->bindValue(':l',  $level,     SQLITE3_TEXT);
    $stmt->bindValue(':cb', $createdBy, SQLITE3_TEXT);
    return $stmt->execute() !== false;
}

function getActiveWarnings($username = null) {
    $db = getDB();
    if ($username) {
        $u = SQLite3::escapeString($username);
        $res = $db->query("SELECT * FROM warnings WHERE is_active=1 AND (target='all' OR target='$u') ORDER BY created_at DESC");
    } else {
        $res = $db->query("SELECT * FROM warnings WHERE is_active=1 ORDER BY created_at DESC");
    }
    $list = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $row;
    return $list;
}

function dismissWarning($id) {
    $db = getDB();
    return $db->exec("UPDATE warnings SET is_active=0 WHERE id=" . (int)$id);
}

// ===== LOGGING =====
function logLogin($username, $status, $message = null, $deviceId = null) {
    $db = getDB();
    $ip = getClientIP();
    $stmt = $db->prepare("INSERT INTO login_log (username,status,ip,device_id,message) VALUES (:u,:s,:ip,:d,:m)");
    $stmt->bindValue(':u',  $username, SQLITE3_TEXT);
    $stmt->bindValue(':s',  $status,   SQLITE3_TEXT);
    $stmt->bindValue(':ip', $ip,       SQLITE3_TEXT);
    $stmt->bindValue(':d',  $deviceId, SQLITE3_TEXT);
    $stmt->bindValue(':m',  $message,  SQLITE3_TEXT);
    $stmt->execute();
}

function logAdminAction($admin, $action, $target = null, $details = null) {
    $db = getDB();
    $ip = getClientIP();
    $stmt = $db->prepare("INSERT INTO admin_log (admin,action,target,details,ip) VALUES (:a,:ac,:t,:d,:ip)");
    $stmt->bindValue(':a',  $admin,   SQLITE3_TEXT);
    $stmt->bindValue(':ac', $action,  SQLITE3_TEXT);
    $stmt->bindValue(':t',  $target,  SQLITE3_TEXT);
    $stmt->bindValue(':d',  $details, SQLITE3_TEXT);
    $stmt->bindValue(':ip', $ip,      SQLITE3_TEXT);
    $stmt->execute();
}

function logError($source, $message) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO error_log (source,message) VALUES (:s,:m)");
    $stmt->bindValue(':s', $source,  SQLITE3_TEXT);
    $stmt->bindValue(':m', $message, SQLITE3_TEXT);
    $stmt->execute();
}

// ===== EXPORT =====
function exportUsersCSV() {
    $users = getAllUsers();
    $csv = "ID,Username,Expire Date,Durasi Hari,Status,Sisa Hari,Login Terakhir\n";
    foreach ($users as $u) {
        $status = $u['is_banned'] ? 'BANNED' : ($u['days_left'] > 0 ? 'AKTIF' : 'EXPIRED');
        $csv .= implode(',', [
            $u['id'],
            $u['username'],
            $u['expire_date'],
            $u['duration_days'],
            $status,
            $u['days_left'],
            $u['last_login'] ?? '-'
        ]) . "\n";
    }
    return $csv;
}

function exportRedeemCSV() {
    $db = getDB();
    $res = $db->query("SELECT * FROM redeem_codes ORDER BY created_at DESC");
    $csv = "ID,Kode,Hari,Max Pakai,Terpakai,Status,Expire,Dibuat\n";
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $csv .= implode(',', [
            $row['id'], $row['code'], $row['days'],
            $row['max_uses'], $row['used_count'], $row['status'],
            $row['expire_at'] ?? '-', $row['created_at']
        ]) . "\n";
    }
    return $csv;
}
