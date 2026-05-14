<?php
// =============================================
// SERA BOOSTER - Config (EDIT FILE INI SAJA)
// Made by Andhika Pratama Putra
// =============================================

// ================================================
//  MODE: 'local' atau 'hosting'
//  - 'local'   = pakai XAMPP, ganti IP_ADDRESS
//  - 'hosting' = upload ke hosting, ganti DOMAIN
// ================================================
define('MODE', 'hosting');

// IP PC kamu (cek via ipconfig di CMD)
// Contoh: '192.168.1.5', '192.168.0.100'
define('LOCAL_IP', '192.168.1.4');

// Domain hosting kamu (tanpa slash di akhir)
// Contoh: 'https://admin.serabooster.com'
define('HOSTING_DOMAIN', 'https://seraa-production.up.railway.app');

// Subfolder (kalau ada, contoh: '/sera-booster/api')
// Kalau langsung di root hosting, isi: '/api'
define('LOCAL_SUBFOLDER', '/sera-booster/admin-dashboard/api');
define('HOSTING_SUBFOLDER', '/api');

// ================================================
// Jangan edit di bawah ini
// ================================================
if (MODE === 'hosting') {
    define('API_BASE_URL', HOSTING_DOMAIN . HOSTING_SUBFOLDER);
    define('SITE_URL',     HOSTING_DOMAIN);
} else {
    define('API_BASE_URL', 'http://' . LOCAL_IP . LOCAL_SUBFOLDER);
    define('SITE_URL',     'http://' . LOCAL_IP . '/sera-booster/admin-dashboard');
}

define('APP_VERSION', '1.0.0');
define('DB_PATH',     __DIR__ . '/../database/sera_booster.db');

// CORS origins yang diizinkan (tambah domain hosting kamu)
define('ALLOWED_ORIGINS', [
    'http://' . LOCAL_IP,
    'http://localhost',
    'http://127.0.0.1',
    'http://192.168.1.2',
    'https://seraa-production.up.railway.app',
    HOSTING_DOMAIN,
    'file://', // untuk WebView Android
    null,      // Android native HTTP
]);
