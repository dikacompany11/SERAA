<?php
// =============================================
// SERA BOOSTER - Database Connection (Fixed)
// =============================================

define('DB_PATH', __DIR__ . '/../database/sera_booster.db');

function getDB() {
    static $db = null;
    if ($db === null) {
        // Buat folder database kalau belum ada
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $db = new SQLite3(DB_PATH);
        $db->busyTimeout(5000);
        $db->exec("PRAGMA journal_mode=WAL");
        $db->exec("PRAGMA foreign_keys=ON");

        initDB($db);
    }
    return $db;
}

function initDB(SQLite3 $db) {
    // Buat semua tabel langsung tanpa baca file .sql
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        token TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT (datetime('now','localtime')),
        expire_date DATETIME NOT NULL,
        duration_days INTEGER NOT NULL DEFAULT 7,
        is_banned INTEGER DEFAULT 0,
        ban_reason TEXT DEFAULT NULL,
        ban_until DATETIME DEFAULT NULL,
        ban_permanent INTEGER DEFAULT 0,
        last_login DATETIME DEFAULT NULL,
        device_id TEXT DEFAULT NULL,
        notes TEXT DEFAULT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        created_at DATETIME DEFAULT (datetime('now','localtime')),
        last_login DATETIME DEFAULT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS app_status (
        id INTEGER PRIMARY KEY,
        status TEXT NOT NULL DEFAULT 'active',
        message TEXT DEFAULT NULL,
        app_version TEXT DEFAULT NULL,
        updated_at DATETIME DEFAULT (datetime('now','localtime'))
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS redeem_codes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        days INTEGER NOT NULL DEFAULT 7,
        max_uses INTEGER NOT NULL DEFAULT 1,
        used_count INTEGER DEFAULT 0,
        status TEXT DEFAULT 'available',
        created_at DATETIME DEFAULT (datetime('now','localtime')),
        expire_at DATETIME DEFAULT NULL,
        created_by TEXT DEFAULT 'admin',
        notes TEXT DEFAULT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS redeem_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL,
        code TEXT NOT NULL,
        days INTEGER NOT NULL,
        redeemed_at DATETIME DEFAULT (datetime('now','localtime')),
        ip TEXT DEFAULT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS login_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL,
        status TEXT NOT NULL,
        ip TEXT DEFAULT NULL,
        device_id TEXT DEFAULT NULL,
        message TEXT DEFAULT NULL,
        logged_at DATETIME DEFAULT (datetime('now','localtime'))
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS ban_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL,
        action TEXT NOT NULL,
        reason TEXT DEFAULT NULL,
        admin TEXT DEFAULT 'SERAMIN',
        logged_at DATETIME DEFAULT (datetime('now','localtime'))
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS warnings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        target TEXT DEFAULT 'all',
        message TEXT NOT NULL,
        level TEXT DEFAULT 'info',
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT (datetime('now','localtime')),
        created_by TEXT DEFAULT 'SERAMIN'
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS admin_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        admin TEXT NOT NULL,
        action TEXT NOT NULL,
        target TEXT DEFAULT NULL,
        details TEXT DEFAULT NULL,
        logged_at DATETIME DEFAULT (datetime('now','localtime')),
        ip TEXT DEFAULT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS error_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        source TEXT DEFAULT NULL,
        message TEXT NOT NULL,
        logged_at DATETIME DEFAULT (datetime('now','localtime'))
    )");

    // Insert default app status
    $db->exec("INSERT OR IGNORE INTO app_status (id, status)
               VALUES (1, 'active')");

    // Cek apakah admin SERAMIN sudah ada
    $check = $db->querySingle(
        "SELECT id FROM admins WHERE username='SERAMIN'"
    );

    if (!$check) {
        // Insert admin baru dengan password di-hash
        $hash = password_hash('MINSERA616', PASSWORD_BCRYPT);
        $stmt = $db->prepare(
            "INSERT INTO admins (username, password) VALUES (:u, :p)"
        );
        $stmt->bindValue(':u', 'SERAMIN', SQLITE3_TEXT);
        $stmt->bindValue(':p', $hash,     SQLITE3_TEXT);
        $stmt->execute();
    } else {
        // Cek apakah password sudah di-hash dengan bcrypt
        $row = $db->querySingle(
            "SELECT password FROM admins WHERE username='SERAMIN'",
            true
        );
        // Kalau password bukan bcrypt hash, update
        if ($row && isset($row['password']) &&
            substr($row['password'], 0, 4) !== '$2y$') {
            $hash = password_hash('MINSERA616', PASSWORD_BCRYPT);
            $stmt = $db->prepare(
                "UPDATE admins SET password=:p WHERE username='SERAMIN'"
            );
            $stmt->bindValue(':p', $hash, SQLITE3_TEXT);
            $stmt->execute();
        }
    }
}