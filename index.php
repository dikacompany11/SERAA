<?php
// =============================================
// SERA BOOSTER - Admin Dashboard
// index.php - Main entry point
// Made by Andhika Pratama Putra
// =============================================
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
require_once 'includes/db.php';
require_once 'includes/functions.php';

$db = getDB();

// Stats
$totalUsers   = $db->querySingle("SELECT COUNT(*) FROM users");
$activeUsers  = $db->querySingle("SELECT COUNT(*) FROM users WHERE is_banned=0 AND expire_date > datetime('now','localtime')");
$expiredUsers = $db->querySingle("SELECT COUNT(*) FROM users WHERE is_banned=0 AND expire_date <= datetime('now','localtime')");
$bannedUsers  = $db->querySingle("SELECT COUNT(*) FROM users WHERE is_banned=1");
$appStatus    = $db->querySingle("SELECT status FROM app_status WHERE id=1", false);
$redeemTotal  = $db->querySingle("SELECT COUNT(*) FROM redeem_codes");
$redeemAvail  = $db->querySingle("SELECT COUNT(*) FROM redeem_codes WHERE status='available'");

// Recent logs
$recentLogins = [];
$res = $db->query("SELECT * FROM login_log ORDER BY logged_at DESC LIMIT 10");
while ($row = $res->fetchArray(SQLITE3_ASSOC)) $recentLogins[] = $row;

$recentActivity = [];
$res2 = $db->query("SELECT * FROM admin_log ORDER BY logged_at DESC LIMIT 10");
while ($row = $res2->fetchArray(SQLITE3_ASSOC)) $recentActivity[] = $row;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SERA BOOSTER - Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="sidebar-logo">
      <i class="fa fa-rocket" style="color:#e63946;font-size:24px;"></i>
      <span>SERA BOOSTER</span>
    </div>
    <div class="sidebar-sub">Admin Panel</div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">UTAMA</div>
    <a href="#" class="nav-item active" onclick="showSection('dashboard')">
      <i class="fa fa-gauge"></i> Dashboard
    </a>

    <div class="nav-section">MANAJEMEN</div>
    <a href="#" class="nav-item" onclick="showSection('users')">
      <i class="fa fa-users"></i> Manajemen Akun
    </a>
    <a href="#" class="nav-item" onclick="showSection('ban')">
      <i class="fa fa-ban"></i> Band Akun
    </a>
    <a href="#" class="nav-item" onclick="showSection('redeem')">
      <i class="fa fa-gift"></i> Redeem Code
    </a>

    <div class="nav-section">KONTROL</div>
    <a href="#" class="nav-item" onclick="showSection('appcontrol')">
      <i class="fa fa-power-off"></i> Kontrol Aplikasi
    </a>
    <a href="#" class="nav-item" onclick="showSection('warnings')">
      <i class="fa fa-bell"></i> Peringatan
    </a>

    <div class="nav-section">LOG</div>
    <a href="#" class="nav-item" onclick="showSection('logs')">
      <i class="fa fa-file-lines"></i> Log & Monitoring
    </a>

    <div class="nav-section">PENGATURAN</div>
    <a href="#" class="nav-item" onclick="showSection('settings')">
      <i class="fa fa-gear"></i> Pengaturan Admin
    </a>

    <div style="margin-top:auto;padding:16px;">
      <a href="logout.php" class="btn-logout-sidebar">
        <i class="fa fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </nav>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="main-content">

  <!-- TOP BAR -->
  <div class="admin-topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>
      <span class="page-title" id="page-title">Dashboard</span>
    </div>
    <div class="topbar-right">
      <div class="app-status-badge <?= $appStatus === 'active' ? 'status-active' : 'status-inactive' ?>">
        <i class="fa fa-circle"></i>
        App: <?= strtoupper($appStatus) ?>
      </div>
      <div class="admin-badge">
        <i class="fa fa-user-shield"></i>
        <?= htmlspecialchars($_SESSION['admin_username']) ?>
      </div>
      <a href="logout.php" class="topbar-logout"><i class="fa fa-sign-out-alt"></i></a>
    </div>
  </div>

  <!-- SECTIONS -->

  <!-- ===== DASHBOARD ===== -->
  <div class="section active" id="section-dashboard">
    <div class="section-header">
      <h2><i class="fa fa-gauge"></i> Dashboard Utama</h2>
      <span class="section-time" id="current-time"></span>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fa fa-users"></i></div>
        <div class="stat-info">
          <div class="stat-num"><?= $totalUsers ?></div>
          <div class="stat-label">Total Pengguna</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fa fa-user-check"></i></div>
        <div class="stat-info">
          <div class="stat-num"><?= $activeUsers ?></div>
          <div class="stat-label">Pengguna Aktif</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fa fa-user-clock"></i></div>
        <div class="stat-info">
          <div class="stat-num"><?= $expiredUsers ?></div>
          <div class="stat-label">Pengguna Expired</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red"><i class="fa fa-user-slash"></i></div>
        <div class="stat-info">
          <div class="stat-num"><?= $bannedUsers ?></div>
          <div class="stat-label">Pengguna Diband</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon gold"><i class="fa fa-ticket"></i></div>
        <div class="stat-info">
          <div class="stat-num"><?= $redeemAvail ?>/<?= $redeemTotal ?></div>
          <div class="stat-label">Redeem Tersedia</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon <?= $appStatus === 'active' ? 'green' : 'red' ?>">
          <i class="fa fa-power-off"></i>
        </div>
        <div class="stat-info">
          <div class="stat-num"><?= strtoupper($appStatus) ?></div>
          <div class="stat-label">Status Aplikasi</div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-bolt"></i> Quick Actions</div>
      <div class="quick-actions">
        <button class="qa-btn" onclick="showSection('users')"><i class="fa fa-user-plus"></i> Tambah User</button>
        <button class="qa-btn" onclick="showSection('redeem')"><i class="fa fa-gift"></i> Buat Redeem</button>
        <button class="qa-btn qa-danger" onclick="showSection('appcontrol')"><i class="fa fa-power-off"></i> Kontrol App</button>
        <button class="qa-btn" onclick="showSection('logs')"><i class="fa fa-file-lines"></i> Lihat Log</button>
      </div>
    </div>

    <!-- Recent Login Log -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-clock-rotate-left"></i> Login Terbaru</div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Username</th><th>Status</th><th>IP</th><th>Waktu</th></tr></thead>
          <tbody>
            <?php foreach ($recentLogins as $log): ?>
            <tr>
              <td><?= htmlspecialchars($log['username']) ?></td>
              <td><span class="badge <?= $log['status']==='success'?'badge-green':'badge-red' ?>"><?= $log['status'] ?></span></td>
              <td><?= htmlspecialchars($log['ip'] ?? '-') ?></td>
              <td><?= $log['logged_at'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recentLogins)): ?>
            <tr><td colspan="4" class="empty">Belum ada log login</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Admin Activity -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-history"></i> Aktivitas Admin</div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Admin</th><th>Aksi</th><th>Target</th><th>Waktu</th></tr></thead>
          <tbody>
            <?php foreach ($recentActivity as $log): ?>
            <tr>
              <td><?= htmlspecialchars($log['admin']) ?></td>
              <td><?= htmlspecialchars($log['action']) ?></td>
              <td><?= htmlspecialchars($log['target'] ?? '-') ?></td>
              <td><?= $log['logged_at'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recentActivity)): ?>
            <tr><td colspan="4" class="empty">Belum ada aktivitas</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== MANAJEMEN AKUN ===== -->
  <div class="section" id="section-users">
    <div class="section-header"><h2><i class="fa fa-users"></i> Manajemen Akun</h2></div>

    <div class="two-col">
      <!-- Generate Account -->
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-user-plus"></i> Generate Akun Baru</div>
        <form id="form-create-user">
          <div class="form-group">
            <label>Username</label>
            <input type="text" id="new-username" placeholder="Masukkan username" required>
          </div>
          <div class="form-group">
            <label>Password</label>
            <div class="input-with-btn">
              <input type="text" id="new-password" placeholder="Masukkan password" required>
              <button type="button" class="btn-icon" onclick="generatePassword()"><i class="fa fa-dice"></i></button>
            </div>
          </div>
          <div class="form-group">
            <label>Durasi Akun</label>
            <select id="new-duration">
              <option value="1">1 Hari</option>
              <option value="3">3 Hari</option>
              <option value="7" selected>7 Hari</option>
              <option value="15">15 Hari</option>
              <option value="30">30 Hari</option>
              <option value="custom">Custom...</option>
            </select>
          </div>
          <div class="form-group" id="custom-duration-group" style="display:none;">
            <label>Hari Custom</label>
            <input type="number" id="custom-duration" placeholder="Jumlah hari" min="1">
          </div>
          <div class="form-group">
            <label>Catatan (opsional)</label>
            <input type="text" id="new-notes" placeholder="Catatan untuk akun ini">
          </div>
          <button type="submit" class="btn-gold"><i class="fa fa-plus"></i> Buat Akun</button>
        </form>
        <div id="create-result" class="result-msg" style="display:none;"></div>
      </div>

      <!-- Modify Account -->
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-user-pen"></i> Kelola Akun</div>
        <div class="form-group">
          <label>Cari Username</label>
          <div class="input-with-btn">
            <input type="text" id="search-username" placeholder="Username target">
            <button class="btn-icon" onclick="searchUser()"><i class="fa fa-search"></i></button>
          </div>
        </div>
        <div id="user-found-box" style="display:none;">
          <div class="user-info-box">
            <div class="uib-row"><span>Username:</span><strong id="uib-username">-</strong></div>
            <div class="uib-row"><span>Status:</span><span id="uib-status">-</span></div>
            <div class="uib-row"><span>Expire:</span><span id="uib-expire">-</span></div>
            <div class="uib-row"><span>Sisa Hari:</span><span id="uib-days">-</span></div>
          </div>
          <div class="action-grid">
            <button class="btn-action" onclick="showAddTime()"><i class="fa fa-calendar-plus"></i> Tambah Waktu</button>
            <button class="btn-action btn-warn" onclick="showReduceTime()"><i class="fa fa-calendar-minus"></i> Kurangi Waktu</button>
            <button class="btn-action" onclick="showResetPassword()"><i class="fa fa-key"></i> Reset Password</button>
            <button class="btn-action btn-danger" onclick="deleteUserConfirm()"><i class="fa fa-trash"></i> Hapus Akun</button>
          </div>
          <div id="time-action-box" style="display:none;">
            <div class="form-group" style="margin-top:12px;">
              <label id="time-action-label">Jumlah Hari</label>
              <div class="input-with-btn">
                <input type="number" id="time-days" placeholder="Jumlah hari" min="1" value="7">
                <button class="btn-icon btn-gold" onclick="applyTimeAction()"><i class="fa fa-check"></i></button>
              </div>
            </div>
          </div>
          <div id="reset-pass-box" style="display:none;">
            <div class="form-group" style="margin-top:12px;">
              <label>Password Baru</label>
              <div class="input-with-btn">
                <input type="text" id="new-pass-reset" placeholder="Password baru">
                <button class="btn-icon btn-gold" onclick="applyResetPassword()"><i class="fa fa-check"></i></button>
              </div>
            </div>
          </div>
          <div id="user-action-result" class="result-msg" style="display:none;margin-top:8px;"></div>
        </div>
      </div>
    </div>

    <!-- User Table -->
    <div class="admin-card">
      <div class="card-head">
        <span><i class="fa fa-table"></i> Semua Akun</span>
        <div class="card-actions">
          <button class="btn-sm" onclick="exportUsers('csv')"><i class="fa fa-file-csv"></i> Export CSV</button>
          <button class="btn-sm" onclick="exportUsers('excel')"><i class="fa fa-file-excel"></i> Export Excel</button>
          <button class="btn-sm btn-gold" onclick="importUsers()"><i class="fa fa-upload"></i> Import</button>
          <button class="btn-sm" onclick="loadUsers()"><i class="fa fa-refresh"></i></button>
        </div>
      </div>
      <div class="table-search">
        <input type="text" id="user-table-search" placeholder="Cari user..." oninput="filterUserTable(this.value)">
      </div>
      <div class="table-wrap">
        <table class="admin-table" id="users-table">
          <thead>
            <tr>
              <th>#</th><th>Username</th><th>Expire</th><th>Sisa</th>
              <th>Status</th><th>Login Terakhir</th><th>Aksi</th>
            </tr>
          </thead>
          <tbody id="users-tbody">
            <tr><td colspan="7" class="empty">Memuat...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== BAND AKUN ===== -->
  <div class="section" id="section-ban">
    <div class="section-header"><h2><i class="fa fa-ban"></i> Band Akun</h2></div>

    <div class="two-col">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-gavel"></i> Band Pengguna</div>
        <form id="form-ban">
          <div class="form-group">
            <label>Username</label>
            <input type="text" id="ban-username" placeholder="Username yang akan diband" required>
          </div>
          <div class="form-group">
            <label>Tipe Band</label>
            <select id="ban-type" onchange="onBanTypeChange()">
              <option value="permanent">Permanent</option>
              <option value="timed">Dengan Waktu</option>
            </select>
          </div>
          <div class="form-group" id="ban-duration-group" style="display:none;">
            <label>Durasi Band (jam)</label>
            <input type="number" id="ban-duration" placeholder="Durasi dalam jam" min="1" value="24">
          </div>
          <div class="form-group">
            <label>Alasan Band</label>
            <textarea id="ban-reason" placeholder="Alasan pemblokiran..." rows="3"></textarea>
          </div>
          <button type="submit" class="btn-danger-full"><i class="fa fa-ban"></i> Band Akun</button>
        </form>
        <div id="ban-result" class="result-msg" style="display:none;"></div>
      </div>

      <div class="admin-card">
        <div class="card-head"><i class="fa fa-unlock"></i> Unband Akun</div>
        <div class="form-group">
          <label>Username</label>
          <input type="text" id="unban-username" placeholder="Username yang akan diunband">
        </div>
        <button class="btn-green" onclick="unbanUser()"><i class="fa fa-unlock"></i> Unband Akun</button>
        <div id="unban-result" class="result-msg" style="display:none;margin-top:8px;"></div>

        <div style="margin-top:20px;">
          <div class="card-head" style="padding:0 0 10px 0;"><i class="fa fa-list"></i> Akun Diband</div>
          <div class="table-wrap">
            <table class="admin-table" id="banned-table">
              <thead><tr><th>Username</th><th>Alasan</th><th>Tipe</th><th>Aksi</th></tr></thead>
              <tbody id="banned-tbody"><tr><td colspan="4" class="empty">Memuat...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Ban History -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-history"></i> Riwayat Band</div>
      <div class="table-wrap">
        <table class="admin-table" id="ban-log-table">
          <thead><tr><th>Username</th><th>Aksi</th><th>Alasan</th><th>Admin</th><th>Waktu</th></tr></thead>
          <tbody id="ban-log-tbody"><tr><td colspan="5" class="empty">Memuat...</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== REDEEM CODE ===== -->
  <div class="section" id="section-redeem">
    <div class="section-header"><h2><i class="fa fa-gift"></i> Redeem Code</h2></div>

    <div class="two-col">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-plus-circle"></i> Buat Redeem Code</div>
        <form id="form-redeem">
          <div class="form-group">
            <label>Kode (kosong = random)</label>
            <div class="input-with-btn">
              <input type="text" id="redeem-code" placeholder="Contoh: SERA-ABCD1234" style="text-transform:uppercase;">
              <button type="button" class="btn-icon" onclick="generateRedeemCode()"><i class="fa fa-dice"></i></button>
            </div>
          </div>
          <div class="form-group">
            <label>Durasi (hari)</label>
            <select id="redeem-days">
              <option value="1">1 Hari</option>
              <option value="3">3 Hari</option>
              <option value="7" selected>7 Hari</option>
              <option value="15">15 Hari</option>
              <option value="30">30 Hari</option>
              <option value="custom">Custom...</option>
            </select>
          </div>
          <div class="form-group" id="redeem-custom-group" style="display:none;">
            <label>Hari Custom</label>
            <input type="number" id="redeem-custom-days" placeholder="Jumlah hari" min="1">
          </div>
          <div class="form-group">
            <label>Jumlah Kode (generate massal)</label>
            <input type="number" id="redeem-count" value="1" min="1" max="100">
          </div>
          <div class="form-group">
            <label>Max Penggunaan Per Kode</label>
            <input type="number" id="redeem-max-uses" value="1" min="1">
          </div>
          <div class="form-group">
            <label>Berlaku Hingga (opsional)</label>
            <input type="datetime-local" id="redeem-expire">
          </div>
          <div class="form-group">
            <label>Catatan</label>
            <input type="text" id="redeem-notes" placeholder="Catatan kode">
          </div>
          <button type="submit" class="btn-gold"><i class="fa fa-plus"></i> Buat Kode</button>
        </form>
        <div id="redeem-create-result" class="result-msg" style="display:none;"></div>
      </div>

      <div class="admin-card">
        <div class="card-head"><i class="fa fa-info-circle"></i> Info Redeem</div>
        <div class="info-boxes">
          <div class="info-box green">
            <div class="ib-num" id="ib-avail">-</div>
            <div class="ib-label">Tersedia</div>
          </div>
          <div class="info-box red">
            <div class="ib-num" id="ib-used">-</div>
            <div class="ib-label">Terpakai</div>
          </div>
          <div class="info-box orange">
            <div class="ib-num" id="ib-expired">-</div>
            <div class="ib-label">Expired</div>
          </div>
        </div>
        <div style="margin-top:16px;">
          <div class="form-group">
            <label>Cek Kode</label>
            <div class="input-with-btn">
              <input type="text" id="check-code-input" placeholder="Masukkan kode">
              <button class="btn-icon" onclick="checkCode()"><i class="fa fa-search"></i></button>
            </div>
          </div>
          <div id="check-code-result" class="result-msg" style="display:none;"></div>
        </div>
      </div>
    </div>

    <!-- Redeem Table -->
    <div class="admin-card">
      <div class="card-head">
        <span><i class="fa fa-table"></i> Daftar Redeem Code</span>
        <div class="card-actions">
          <button class="btn-sm" onclick="exportRedeem('csv')"><i class="fa fa-file-csv"></i> Export CSV</button>
          <button class="btn-sm" onclick="loadRedeemCodes()"><i class="fa fa-refresh"></i></button>
        </div>
      </div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Kode</th><th>Hari</th><th>Pakai</th><th>Max</th><th>Status</th><th>Expire</th><th>Aksi</th></tr></thead>
          <tbody id="redeem-tbody"><tr><td colspan="7" class="empty">Memuat...</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== KONTROL APLIKASI ===== -->
  <div class="section" id="section-appcontrol">
    <div class="section-header"><h2><i class="fa fa-power-off"></i> Kontrol Aplikasi</h2></div>

    <div class="two-col">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-toggle-on"></i> Status Aplikasi Sekarang</div>
        <div class="app-status-display" id="app-status-display">
          <div class="asd-icon" id="asd-icon"><i class="fa fa-circle-check"></i></div>
          <div class="asd-text" id="asd-text">AKTIF</div>
          <div class="asd-sub" id="asd-sub">Aplikasi berjalan normal</div>
        </div>
        <div class="status-controls">
          <button class="btn-green" onclick="setAppStatus('active')">
            <i class="fa fa-play"></i> Aktifkan
          </button>
          <button class="btn-warn" onclick="showInactiveForm()">
            <i class="fa fa-pause"></i> Nonaktifkan
          </button>
          <button class="btn-danger-full" onclick="showPermanentForm()">
            <i class="fa fa-ban"></i> Nonaktifkan Permanen
          </button>
        </div>
      </div>

      <div class="admin-card" id="inactive-form-card" style="display:none;">
        <div class="card-head"><i class="fa fa-pause"></i> Nonaktifkan Sementara</div>
        <div class="form-group">
          <label>Pesan untuk Pengguna</label>
          <textarea id="inactive-msg" rows="3" placeholder="Pesan yang ditampilkan ke user saat nonaktif...">APLIKASI SEDANG DINONAKTIFKAN</textarea>
        </div>
        <div class="form-group">
          <label>Schedule Aktifkan Kembali (opsional)</label>
          <input type="datetime-local" id="schedule-active">
        </div>
        <button class="btn-warn" onclick="setAppStatus('inactive')">
          <i class="fa fa-pause"></i> Terapkan Nonaktif
        </button>
      </div>

      <div class="admin-card" id="permanent-form-card" style="display:none;">
        <div class="card-head" style="color:#ff1744;"><i class="fa fa-ban"></i> Nonaktifkan Permanen</div>
        <div class="warning-box">
          <i class="fa fa-exclamation-triangle"></i>
          Pengguna akan melihat pesan "Versi ini sudah tidak aktif, harap update"
        </div>
        <div class="form-group">
          <label>Versi yang Dinonaktifkan</label>
          <input type="text" id="disabled-version" value="1.0.0" placeholder="Contoh: 1.0.0">
        </div>
        <div class="form-group">
          <label>Pesan Permanen</label>
          <textarea id="permanent-msg" rows="3">VERSI APLIKASI INI SUDAH DINONAKTIFKAN, HARAP UPDATE KE VERSI TERBARU</textarea>
        </div>
        <button class="btn-danger-full" onclick="setAppStatus('disabled_permanent')">
          <i class="fa fa-ban"></i> Nonaktifkan Permanen
        </button>
      </div>
    </div>

    <!-- Schedule -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-calendar-check"></i> Schedule Status</div>
      <div class="two-col">
        <div>
          <div class="form-group"><label>Schedule Nonaktif</label><input type="datetime-local" id="sched-inactive"></div>
          <button class="btn-warn" onclick="scheduleStatus('inactive')"><i class="fa fa-clock"></i> Set Schedule Nonaktif</button>
        </div>
        <div>
          <div class="form-group"><label>Schedule Aktif Kembali</label><input type="datetime-local" id="sched-active"></div>
          <button class="btn-green" onclick="scheduleStatus('active')"><i class="fa fa-clock"></i> Set Schedule Aktif</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== PERINGATAN ===== -->
  <div class="section" id="section-warnings">
    <div class="section-header"><h2><i class="fa fa-bell"></i> Peringatan</h2></div>

    <div class="two-col">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-plus"></i> Buat Peringatan</div>
        <form id="form-warning">
          <div class="form-group">
            <label>Target</label>
            <select id="warn-target">
              <option value="all">Semua Pengguna</option>
              <option value="specific">Pengguna Tertentu</option>
            </select>
          </div>
          <div class="form-group" id="warn-specific-group" style="display:none;">
            <label>Username Target</label>
            <input type="text" id="warn-specific-user" placeholder="Username">
          </div>
          <div class="form-group">
            <label>Level</label>
            <select id="warn-level">
              <option value="info">Info</option>
              <option value="warning">Warning</option>
              <option value="danger">Danger</option>
            </select>
          </div>
          <div class="form-group">
            <label>Pesan</label>
            <textarea id="warn-msg" rows="3" placeholder="Isi pesan peringatan..." required></textarea>
          </div>
          <button type="submit" class="btn-gold"><i class="fa fa-bell"></i> Kirim Peringatan</button>
        </form>
        <div id="warn-result" class="result-msg" style="display:none;"></div>
      </div>

      <div class="admin-card">
        <div class="card-head"><i class="fa fa-list"></i> Peringatan Aktif</div>
        <div id="warnings-list"><p class="empty">Memuat...</p></div>
      </div>
    </div>

    <!-- Warning History -->
    <div class="admin-card">
      <div class="card-head"><i class="fa fa-history"></i> Riwayat Peringatan</div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Target</th><th>Level</th><th>Pesan</th><th>Status</th><th>Waktu</th></tr></thead>
          <tbody id="warn-log-tbody"><tr><td colspan="5" class="empty">Memuat...</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== LOG ===== -->
  <div class="section" id="section-logs">
    <div class="section-header"><h2><i class="fa fa-file-lines"></i> Log & Monitoring</h2></div>

    <div class="tab-bar">
      <button class="tab-btn active" onclick="showLogTab('login-log')">Login Log</button>
      <button class="tab-btn" onclick="showLogTab('redeem-log')">Redeem Log</button>
      <button class="tab-btn" onclick="showLogTab('ban-log-tab')">Band Log</button>
      <button class="tab-btn" onclick="showLogTab('admin-log')">Admin Log</button>
      <button class="tab-btn" onclick="showLogTab('error-log')">Error Log</button>
    </div>

    <div class="log-tab active" id="log-tab-login-log">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-sign-in-alt"></i> Login Log</div>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Username</th><th>Status</th><th>IP</th><th>Device</th><th>Pesan</th><th>Waktu</th></tr></thead>
        <tbody id="log-login-tbody"><tr><td colspan="6" class="empty">Memuat...</td></tr></tbody></table></div>
      </div>
    </div>
    <div class="log-tab" id="log-tab-redeem-log">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-gift"></i> Redeem Log</div>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Username</th><th>Kode</th><th>Hari</th><th>IP</th><th>Waktu</th></tr></thead>
        <tbody id="log-redeem-tbody"><tr><td colspan="5" class="empty">Memuat...</td></tr></tbody></table></div>
      </div>
    </div>
    <div class="log-tab" id="log-tab-ban-log-tab">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-ban"></i> Band Log</div>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Username</th><th>Aksi</th><th>Alasan</th><th>Admin</th><th>Waktu</th></tr></thead>
        <tbody id="log-ban-tbody"><tr><td colspan="5" class="empty">Memuat...</td></tr></tbody></table></div>
      </div>
    </div>
    <div class="log-tab" id="log-tab-admin-log">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-user-shield"></i> Admin Log</div>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Admin</th><th>Aksi</th><th>Target</th><th>Detail</th><th>IP</th><th>Waktu</th></tr></thead>
        <tbody id="log-admin-tbody"><tr><td colspan="6" class="empty">Memuat...</td></tr></tbody></table></div>
      </div>
    </div>
    <div class="log-tab" id="log-tab-error-log">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-circle-exclamation"></i> Error Log</div>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Sumber</th><th>Pesan</th><th>Waktu</th></tr></thead>
        <tbody id="log-error-tbody"><tr><td colspan="3" class="empty">Memuat...</td></tr></tbody></table></div>
      </div>
    </div>
  </div>

  <!-- ===== SETTINGS ===== -->
  <div class="section" id="section-settings">
    <div class="section-header"><h2><i class="fa fa-gear"></i> Pengaturan Admin</h2></div>

    <div class="two-col">
      <div class="admin-card">
        <div class="card-head"><i class="fa fa-key"></i> Ubah Kredensial Admin</div>
        <form id="form-change-creds">
          <div class="form-group">
            <label>Admin Target</label>
            <select id="change-admin-target">
              <option value="<?= htmlspecialchars($_SESSION['admin_username']) ?>">
                <?= htmlspecialchars($_SESSION['admin_username']) ?> (Anda)
              </option>
            </select>
          </div>
          <div class="form-group">
            <label>Username Baru</label>
            <input type="text" id="new-admin-username" placeholder="Username baru (kosong = tidak ubah)">
          </div>
          <div class="form-group">
            <label>Password Lama</label>
            <input type="password" id="old-admin-pass" placeholder="Password saat ini" required>
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input type="password" id="new-admin-pass" placeholder="Password baru (kosong = tidak ubah)">
          </div>
          <div class="form-group">
            <label>Konfirmasi Password Baru</label>
            <input type="password" id="confirm-admin-pass" placeholder="Ulangi password baru">
          </div>
          <button type="submit" class="btn-gold"><i class="fa fa-save"></i> Simpan Perubahan</button>
        </form>
        <div id="creds-result" class="result-msg" style="display:none;"></div>
      </div>

      <div class="admin-card">
        <div class="card-head"><i class="fa fa-user-shield"></i> Manajemen Admin</div>
        <form id="form-add-admin" style="margin-bottom:16px;">
          <div class="form-group">
            <label>Tambah Admin Baru</label>
            <input type="text" id="add-admin-user" placeholder="Username admin baru">
          </div>
          <div class="form-group">
            <input type="password" id="add-admin-pass" placeholder="Password">
          </div>
          <button type="submit" class="btn-gold"><i class="fa fa-user-plus"></i> Tambah Admin</button>
        </form>
        <div class="admin-card" style="padding:12px;background:rgba(255,215,0,0.05);border-color:rgba(255,215,0,0.2);">
          <div class="form-group"><label>Hapus Admin</label>
            <div class="input-with-btn">
              <input type="text" id="del-admin-user" placeholder="Username admin">
              <button class="btn-icon btn-danger" onclick="deleteAdmin()"><i class="fa fa-trash"></i></button>
            </div>
          </div>
        </div>

        <div style="margin-top:20px;">
          <div class="card-head" style="padding:0 0 12px 0;"><i class="fa fa-database"></i> Database</div>
          <div class="db-actions">
            <button class="btn-action" onclick="backupDB()"><i class="fa fa-download"></i> Backup DB</button>
            <button class="btn-action" onclick="restoreDB()"><i class="fa fa-upload"></i> Restore DB</button>
            <button class="btn-danger-full" onclick="resetDB()"><i class="fa fa-rotate-right"></i> Reset DB</button>
          </div>
        </div>
        <div id="settings-result" class="result-msg" style="display:none;margin-top:8px;"></div>
      </div>
    </div>
  </div>

</div><!-- end main-content -->

<!-- TOAST -->
<div id="admin-toast" class="admin-toast"></div>

<!-- CONFIRM MODAL -->
<div id="confirm-modal" class="modal-overlay" style="display:none;">
  <div class="modal-box">
    <div class="modal-head" id="confirm-title">Konfirmasi</div>
    <div class="modal-body" id="confirm-body"></div>
    <div class="modal-foot">
      <button class="btn-action" onclick="closeConfirm()">Batal</button>
      <button class="btn-danger-full" id="confirm-ok-btn">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<script src="assets/js/admin.js"></script>
</body>
</html>
