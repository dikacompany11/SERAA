// =============================================
// SERA BOOSTER - Admin Dashboard JS
// Made by Andhika Pratama Putra
// =============================================

var currentSection = 'dashboard';
var currentTimeAction = 'add';
var targetUser = '';

// ===== INIT =====
document.addEventListener('DOMContentLoaded', function() {
  updateClock();
  setInterval(updateClock, 1000);
  loadUsers();
  loadBanned();
  loadBanLog();
  loadRedeemCodes();
  loadRedeemStats();
  loadWarnings();
  loadWarnLog();
  loadAllLogs();
  loadAppStatus();
  initForms();
});

function updateClock() {
  var el = document.getElementById('current-time');
  if (el) el.textContent = new Date().toLocaleString('id-ID');
}

// ===== NAVIGATION =====
function showSection(name) {
  document.querySelectorAll('.section').forEach(function(s) { s.classList.remove('active'); });
  document.querySelectorAll('.nav-item').forEach(function(n) { n.classList.remove('active'); });
  var sec = document.getElementById('section-' + name);
  if (sec) sec.classList.add('active');
  var nav = document.querySelector('.nav-item[onclick*="' + name + '"]');
  if (nav) nav.classList.add('active');
  document.getElementById('page-title').textContent = ({
    dashboard:'Dashboard', users:'Manajemen Akun', ban:'Band Akun',
    redeem:'Redeem Code', appcontrol:'Kontrol Aplikasi', warnings:'Peringatan',
    logs:'Log & Monitoring', settings:'Pengaturan Admin'
  })[name] || name;
  currentSection = name;
}

function toggleSidebar() {
  var sb = document.getElementById('sidebar');
  var mc = document.getElementById('main-content');
  if (sb.style.transform === 'translateX(-100%)') {
    sb.style.transform = '';
    mc.style.marginLeft = '240px';
  } else {
    sb.style.transform = 'translateX(-100%)';
    mc.style.marginLeft = '0';
  }
}

// ===== API CALL =====
function apiCall(action, data, callback) {
  var xhr = new XMLHttpRequest();
  xhr.open('POST', 'api/index.php?action=' + action, true);
  xhr.setRequestHeader('Content-Type', 'application/json');
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      try {
        var resp = JSON.parse(xhr.responseText);
        callback(null, resp);
      } catch(e) {
        callback({ error: 'Parse error: ' + xhr.responseText }, null);
      }
    }
  };
  xhr.onerror = function() { callback({ error: 'Network error' }, null); };
  xhr.send(JSON.stringify(data || {}));
}

// ===== TOAST =====
function toast(msg, type) {
  var t = document.getElementById('admin-toast');
  t.textContent = msg;
  t.className = 'admin-toast show';
  if (type === 'error') t.style.borderColor = 'rgba(230,57,70,0.5)';
  else if (type === 'success') t.style.borderColor = 'rgba(0,230,118,0.5)';
  else t.style.borderColor = 'rgba(255,215,0,0.3)';
  setTimeout(function() { t.classList.remove('show'); }, 3000);
}

function showResult(elId, msg, type) {
  var el = document.getElementById(elId);
  if (!el) return;
  el.textContent = msg;
  el.className = 'result-msg ' + (type || 'info');
  el.style.display = 'block';
  setTimeout(function() { el.style.display = 'none'; }, 5000);
}

// ===== USERS =====
function loadUsers() {
  apiCall('admin_get_users', {}, function(err, data) {
    var tbody = document.getElementById('users-tbody');
    if (err || !data || !data.users) { if(tbody) tbody.innerHTML = '<tr><td colspan="7" class="empty">Gagal memuat</td></tr>'; return; }
    if (data.users.length === 0) { tbody.innerHTML = '<tr><td colspan="7" class="empty">Belum ada akun</td></tr>'; return; }
    var html = '';
    data.users.forEach(function(u, i) {
      var status = u.is_banned ? '<span class="badge badge-red">BANNED</span>' :
                   (u.days_left > 0 ? '<span class="badge badge-green">AKTIF</span>' :
                   '<span class="badge badge-orange">EXPIRED</span>');
      var daysColor = u.days_left > 7 ? '#00e676' : (u.days_left > 0 ? '#ff9800' : '#ff1744');
      html += '<tr>' +
        '<td>' + (i+1) + '</td>' +
        '<td><strong>' + esc(u.username) + '</strong></td>' +
        '<td>' + u.expire_date + '</td>' +
        '<td style="color:' + daysColor + ';font-weight:700;">' + u.days_left + 'd</td>' +
        '<td>' + status + '</td>' +
        '<td>' + (u.last_login || '-') + '</td>' +
        '<td>' +
          '<button class="btn-icon" style="padding:4px 8px;font-size:11px;" onclick="quickBanUser(\'' + esc(u.username) + '\')" title="Ban"><i class="fa fa-ban" style="color:#e63946;"></i></button>' +
          '<button class="btn-icon" style="padding:4px 8px;font-size:11px;margin-left:4px;" onclick="quickDeleteUser(\'' + esc(u.username) + '\')" title="Hapus"><i class="fa fa-trash" style="color:#e63946;"></i></button>' +
        '</td>' +
        '</tr>';
    });
    tbody.innerHTML = html;
  });
}

function filterUserTable(query) {
  var rows = document.querySelectorAll('#users-tbody tr');
  rows.forEach(function(row) {
    row.style.display = row.textContent.toLowerCase().includes(query.toLowerCase()) ? '' : 'none';
  });
}

function searchUser() {
  var username = document.getElementById('search-username').value.trim();
  if (!username) return toast('Masukkan username', 'error');
  apiCall('admin_search_user', { username: username }, function(err, data) {
    if (err || !data || !data.found) {
      document.getElementById('user-found-box').style.display = 'none';
      toast('User tidak ditemukan', 'error'); return;
    }
    targetUser = data.user.username;
    document.getElementById('uib-username').textContent = data.user.username;
    document.getElementById('uib-expire').textContent = data.user.expire_date;
    document.getElementById('uib-days').textContent = data.days_left + ' hari';
    var statusEl = document.getElementById('uib-status');
    if (data.user.is_banned) {
      statusEl.innerHTML = '<span class="badge badge-red">BANNED</span>';
    } else if (data.days_left > 0) {
      statusEl.innerHTML = '<span class="badge badge-green">AKTIF</span>';
    } else {
      statusEl.innerHTML = '<span class="badge badge-orange">EXPIRED</span>';
    }
    document.getElementById('user-found-box').style.display = 'block';
    document.getElementById('time-action-box').style.display = 'none';
    document.getElementById('reset-pass-box').style.display = 'none';
  });
}

function showAddTime() {
  currentTimeAction = 'add';
  document.getElementById('time-action-label').textContent = 'Tambah Hari';
  document.getElementById('time-action-box').style.display = 'block';
  document.getElementById('reset-pass-box').style.display = 'none';
}

function showReduceTime() {
  currentTimeAction = 'reduce';
  document.getElementById('time-action-label').textContent = 'Kurangi Hari';
  document.getElementById('time-action-box').style.display = 'block';
  document.getElementById('reset-pass-box').style.display = 'none';
}

function applyTimeAction() {
  var days = parseInt(document.getElementById('time-days').value);
  if (!days || days < 1) return toast('Masukkan jumlah hari valid', 'error');
  var action = currentTimeAction === 'add' ? 'admin_add_time' : 'admin_reduce_time';
  apiCall(action, { username: targetUser, days: days }, function(err, data) {
    if (err || !data || !data.success) { showResult('user-action-result', 'Gagal mengubah waktu', 'error'); return; }
    showResult('user-action-result', 'Waktu berhasil diubah. Sisa: ' + data.new_days + ' hari', 'success');
    toast('✓ Waktu akun diperbarui');
    document.getElementById('uib-days').textContent = data.new_days + ' hari';
    loadUsers();
  });
}

function showResetPassword() {
  document.getElementById('reset-pass-box').style.display = 'block';
  document.getElementById('time-action-box').style.display = 'none';
}

function applyResetPassword() {
  var newPass = document.getElementById('new-pass-reset').value;
  if (!newPass) return toast('Masukkan password baru', 'error');
  apiCall('admin_reset_pass', { username: targetUser, password: newPass }, function(err, data) {
    if (err || !data || !data.success) { showResult('user-action-result', 'Gagal reset password', 'error'); return; }
    showResult('user-action-result', 'Password berhasil direset', 'success');
    toast('✓ Password berhasil direset');
  });
}

function deleteUserConfirm() { confirmAction('Hapus akun ' + targetUser + '?', function() { quickDeleteUser(targetUser); }); }
function quickDeleteUser(u) {
  apiCall('admin_delete_user', { username: u }, function(err, data) {
    if (data && data.success) { toast('✓ Akun ' + u + ' dihapus'); loadUsers(); }
    else toast('Gagal menghapus akun', 'error');
  });
}
function quickBanUser(u) {
  document.getElementById('ban-username').value = u;
  showSection('ban');
}

function generatePassword() {
  var chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#';
  var pass = '';
  for (var i = 0; i < 12; i++) pass += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('new-password').value = pass;
}

function exportUsers(fmt) {
  window.location.href = 'api/index.php?action=admin_export_users&format=' + fmt;
}
function importUsers() { toast('Fitur import: siapkan file CSV', 'info'); }

// ===== FORM: CREATE USER =====
function initForms() {
  document.getElementById('form-create-user').addEventListener('submit', function(e) {
    e.preventDefault();
    var username = document.getElementById('new-username').value.trim();
    var password = document.getElementById('new-password').value;
    var durSel = document.getElementById('new-duration').value;
    var days = durSel === 'custom' ? parseInt(document.getElementById('custom-duration').value) : parseInt(durSel);
    var notes = document.getElementById('new-notes').value;
    if (!username || !password || !days) { showResult('create-result', 'Lengkapi semua field', 'error'); return; }
    apiCall('admin_create_user', { username: username, password: password, days: days, notes: notes }, function(err, data) {
      if (data && data.success) {
        showResult('create-result', '✓ Akun ' + username + ' berhasil dibuat!', 'success');
        toast('✓ Akun dibuat!');
        document.getElementById('form-create-user').reset();
        loadUsers();
      } else {
        showResult('create-result', '✗ ' + (data ? data.message : 'Gagal'), 'error');
      }
    });
  });

  document.getElementById('new-duration').addEventListener('change', function() {
    document.getElementById('custom-duration-group').style.display = this.value === 'custom' ? 'block' : 'none';
  });

  document.getElementById('redeem-days').addEventListener('change', function() {
    document.getElementById('redeem-custom-group').style.display = this.value === 'custom' ? 'block' : 'none';
  });

  // Ban form
  document.getElementById('form-ban').addEventListener('submit', function(e) {
    e.preventDefault();
    var username = document.getElementById('ban-username').value.trim();
    var type = document.getElementById('ban-type').value;
    var reason = document.getElementById('ban-reason').value;
    var hours = parseInt(document.getElementById('ban-duration').value) || 24;
    if (!username) { showResult('ban-result', 'Masukkan username', 'error'); return; }
    apiCall('admin_ban', { username: username, permanent: type === 'permanent', reason: reason, hours: hours }, function(err, data) {
      if (data && data.success) {
        showResult('ban-result', '✓ Akun ' + username + ' berhasil diband', 'success');
        toast('✓ Akun diband');
        document.getElementById('form-ban').reset();
        loadUsers(); loadBanned(); loadBanLog();
      } else {
        showResult('ban-result', '✗ Gagal memband akun', 'error');
      }
    });
  });

  // Redeem form
  document.getElementById('form-redeem').addEventListener('submit', function(e) {
    e.preventDefault();
    var code = document.getElementById('redeem-code').value.trim().toUpperCase();
    var daysSel = document.getElementById('redeem-days').value;
    var days = daysSel === 'custom' ? parseInt(document.getElementById('redeem-custom-days').value) : parseInt(daysSel);
    var count = parseInt(document.getElementById('redeem-count').value) || 1;
    var maxUses = parseInt(document.getElementById('redeem-max-uses').value) || 1;
    var expireAt = document.getElementById('redeem-expire').value || null;
    var notes = document.getElementById('redeem-notes').value;
    apiCall('admin_create_redeem', { code: code, days: days, count: count, max_uses: maxUses, expire_at: expireAt, notes: notes }, function(err, data) {
      if (data && data.success) {
        var msg = '✓ ' + data.codes.length + ' kode dibuat: ' + data.codes.slice(0,3).join(', ') + (data.codes.length > 3 ? '...' : '');
        showResult('redeem-create-result', msg, 'success');
        toast('✓ Redeem code dibuat!');
        document.getElementById('form-redeem').reset();
        loadRedeemCodes(); loadRedeemStats();
      } else {
        showResult('redeem-create-result', '✗ Gagal membuat kode', 'error');
      }
    });
  });

  // Warning form
  document.getElementById('form-warning').addEventListener('submit', function(e) {
    e.preventDefault();
    var target = document.getElementById('warn-target').value;
    var level = document.getElementById('warn-level').value;
    var message = document.getElementById('warn-msg').value;
    var specific = document.getElementById('warn-specific-user').value;
    var actualTarget = target === 'specific' ? specific : 'all';
    apiCall('admin_create_warning', { target: actualTarget, message: message, level: level }, function(err, data) {
      if (data && data.success) {
        showResult('warn-result', '✓ Peringatan berhasil dikirim', 'success');
        toast('✓ Peringatan dikirim');
        document.getElementById('form-warning').reset();
        loadWarnings(); loadWarnLog();
      } else {
        showResult('warn-result', '✗ Gagal mengirim peringatan', 'error');
      }
    });
  });

  document.getElementById('warn-target').addEventListener('change', function() {
    document.getElementById('warn-specific-group').style.display = this.value === 'specific' ? 'block' : 'none';
  });

  // Settings
  document.getElementById('form-change-creds').addEventListener('submit', function(e) {
    e.preventDefault();
    var target = document.getElementById('change-admin-target').value;
    var oldPass = document.getElementById('old-admin-pass').value;
    var newUser = document.getElementById('new-admin-username').value;
    var newPass = document.getElementById('new-admin-pass').value;
    var confPass = document.getElementById('confirm-admin-pass').value;
    if (newPass && newPass !== confPass) { showResult('creds-result', 'Password baru tidak cocok', 'error'); return; }
    apiCall('admin_change_creds', { target: target, old_password: oldPass, new_username: newUser, new_password: newPass }, function(err, data) {
      if (data && data.success) { showResult('creds-result', '✓ ' + data.message, 'success'); toast('✓ Kredensial diperbarui'); }
      else { showResult('creds-result', '✗ ' + (data ? data.message : 'Gagal'), 'error'); }
    });
  });

  document.getElementById('form-add-admin').addEventListener('submit', function(e) {
    e.preventDefault();
    var u = document.getElementById('add-admin-user').value.trim();
    var p = document.getElementById('add-admin-pass').value;
    apiCall('admin_add_admin', { username: u, password: p }, function(err, data) {
      if (data && data.success) { toast('✓ Admin ' + u + ' ditambahkan'); document.getElementById('form-add-admin').reset(); }
      else toast('✗ ' + (data ? data.message : 'Gagal'), 'error');
    });
  });
}

// ===== BAN =====
function onBanTypeChange() {
  var type = document.getElementById('ban-type').value;
  document.getElementById('ban-duration-group').style.display = type === 'timed' ? 'block' : 'none';
}

function unbanUser() {
  var u = document.getElementById('unban-username').value.trim();
  if (!u) return toast('Masukkan username', 'error');
  apiCall('admin_unban', { username: u }, function(err, data) {
    if (data && data.success) {
      showResult('unban-result', '✓ Akun ' + u + ' berhasil di-unban', 'success');
      toast('✓ Akun di-unban'); loadUsers(); loadBanned();
    } else {
      showResult('unban-result', '✗ Gagal unban', 'error');
    }
  });
}

function loadBanned() {
  apiCall('admin_get_banned', {}, function(err, data) {
    var tbody = document.getElementById('banned-tbody');
    if (!data || !data.users || data.users.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="empty">Tidak ada akun diband</td></tr>'; return;
    }
    var html = '';
    data.users.forEach(function(u) {
      html += '<tr><td>' + esc(u.username) + '</td><td>' + esc(u.ban_reason || '-') + '</td>' +
        '<td><span class="badge badge-red">' + (u.ban_permanent ? 'PERMANENT' : 'TIMED') + '</span></td>' +
        '<td><button class="btn-icon" style="padding:4px 8px;font-size:11px;" onclick="document.getElementById(\'unban-username\').value=\'' + esc(u.username) + '\';unbanUser()"><i class="fa fa-unlock" style="color:#00e676;"></i></button></td></tr>';
    });
    tbody.innerHTML = html;
  });
}

function loadBanLog() {
  apiCall('admin_ban_log', {}, function(err, data) {
    var tbody = document.getElementById('ban-log-tbody');
    if (!data || !data.logs) return;
    if (data.logs.length === 0) { tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada log</td></tr>'; return; }
    var html = '';
    data.logs.forEach(function(l) {
      html += '<tr><td>' + esc(l.username) + '</td><td>' + l.action + '</td><td>' +
        esc(l.reason || '-') + '</td><td>' + l.admin + '</td><td>' + l.logged_at + '</td></tr>';
    });
    tbody.innerHTML = html;
  });
}

// ===== REDEEM =====
function generateRedeemCode() {
  var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  var code = 'SERA-';
  for (var i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
  code += '-';
  for (var i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
  code += '-';
  for (var i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('redeem-code').value = code;
}

function loadRedeemCodes() {
  apiCall('admin_get_redeem', {}, function(err, data) {
    var tbody = document.getElementById('redeem-tbody');
    if (!data || !data.codes) return;
    if (data.codes.length === 0) { tbody.innerHTML = '<tr><td colspan="7" class="empty">Belum ada kode</td></tr>'; return; }
    var html = '';
    data.codes.forEach(function(c) {
      var statusBadge = c.status === 'available' ? '<span class="badge badge-green">Tersedia</span>' :
                        c.status === 'used' ? '<span class="badge badge-gray">Terpakai</span>' :
                        '<span class="badge badge-orange">Expired</span>';
      html += '<tr>' +
        '<td><code style="font-family:monospace;color:#FFD700;">' + esc(c.code) + '</code></td>' +
        '<td>' + c.days + 'd</td>' +
        '<td>' + c.used_count + '</td>' +
        '<td>' + c.max_uses + '</td>' +
        '<td>' + statusBadge + '</td>' +
        '<td>' + (c.expire_at || '-') + '</td>' +
        '<td><button class="btn-icon" style="padding:4px 8px;font-size:11px;" onclick="deleteRedeemCode(\'' + esc(c.code) + '\')"><i class="fa fa-trash" style="color:#e63946;"></i></button></td></tr>';
    });
    tbody.innerHTML = html;
    if (data.stats) {
      document.getElementById('ib-avail').textContent = data.stats.available;
      document.getElementById('ib-used').textContent = data.stats.used;
      document.getElementById('ib-expired').textContent = data.stats.expired;
    }
  });
}

function loadRedeemStats() { loadRedeemCodes(); }

function deleteRedeemCode(code) {
  apiCall('admin_delete_redeem', { code: code }, function(err, data) {
    if (data && data.success) { toast('✓ Kode dihapus'); loadRedeemCodes(); }
    else toast('✗ Gagal menghapus kode', 'error');
  });
}

function checkCode() {
  var code = document.getElementById('check-code-input').value.trim().toUpperCase();
  if (!code) return toast('Masukkan kode', 'error');
  apiCall('admin_check_code', { code: code }, function(err, data) {
    var el = document.getElementById('check-code-result');
    if (!data || !data.found) {
      el.textContent = '✗ Kode tidak ditemukan';
      el.className = 'result-msg error'; el.style.display = 'block'; return;
    }
    var c = data.code;
    el.innerHTML = '✓ Kode: <strong>' + c.code + '</strong> | Hari: ' + c.days + ' | Status: ' + c.status + ' | Terpakai: ' + c.used_count + '/' + c.max_uses;
    el.className = 'result-msg success'; el.style.display = 'block';
  });
}

function exportRedeem(fmt) {
  window.location.href = 'api/index.php?action=admin_export_redeem&format=' + fmt;
}

// ===== APP CONTROL =====
function loadAppStatus() {
  apiCall('admin_get_app_status', {}, function(err, data) {
    if (!data) return;
    var icon = document.getElementById('asd-icon');
    var text = document.getElementById('asd-text');
    var sub  = document.getElementById('asd-sub');
    var badge = document.querySelector('.app-status-badge');
    if (data.status === 'active') {
      icon.innerHTML = '<i class="fa fa-circle-check" style="color:#00e676;"></i>';
      text.textContent = 'AKTIF'; text.style.color = '#00e676';
      sub.textContent = 'Aplikasi berjalan normal';
      if (badge) badge.className = 'app-status-badge status-active';
      if (badge) badge.innerHTML = '<i class="fa fa-circle"></i> App: ACTIVE';
    } else if (data.status === 'inactive') {
      icon.innerHTML = '<i class="fa fa-pause-circle" style="color:#ff9800;"></i>';
      text.textContent = 'NONAKTIF'; text.style.color = '#ff9800';
      sub.textContent = data.message || 'Aplikasi dinonaktifkan sementara';
      if (badge) badge.className = 'app-status-badge status-inactive';
      if (badge) badge.innerHTML = '<i class="fa fa-circle"></i> App: INACTIVE';
    } else {
      icon.innerHTML = '<i class="fa fa-ban" style="color:#e63946;"></i>';
      text.textContent = 'DINONAKTIFKAN PERMANEN'; text.style.color = '#e63946';
      sub.textContent = data.message || 'Versi ' + (data.app_version || '-') + ' dinonaktifkan';
      if (badge) badge.className = 'app-status-badge status-inactive';
      if (badge) badge.innerHTML = '<i class="fa fa-circle"></i> App: DISABLED';
    }
  });
}

function setAppStatus(status) {
  var data = { status: status };
  if (status === 'inactive') {
    data.message = document.getElementById('inactive-msg').value || 'APLIKASI SEDANG DINONAKTIFKAN';
  } else if (status === 'disabled_permanent') {
    data.message = document.getElementById('permanent-msg').value || 'VERSI APLIKASI INI SUDAH DINONAKTIFKAN, HARAP UPDATE KE VERSI TERBARU';
    data.version = document.getElementById('disabled-version').value || '1.0.0';
  }
  apiCall('admin_set_app_status', data, function(err, resp) {
    if (resp && resp.success) {
      toast('✓ Status aplikasi diubah ke: ' + status);
      loadAppStatus();
      document.getElementById('inactive-form-card').style.display = 'none';
      document.getElementById('permanent-form-card').style.display = 'none';
    } else {
      toast('✗ Gagal mengubah status', 'error');
    }
  });
}

function showInactiveForm() {
  document.getElementById('inactive-form-card').style.display = 'block';
  document.getElementById('permanent-form-card').style.display = 'none';
}
function showPermanentForm() {
  document.getElementById('permanent-form-card').style.display = 'block';
  document.getElementById('inactive-form-card').style.display = 'none';
}

function scheduleStatus(type) {
  var dt = document.getElementById('sched-' + type).value;
  if (!dt) return toast('Pilih waktu terlebih dahulu', 'error');
  toast('Schedule ' + type + ' ditetapkan: ' + dt);
}

// ===== WARNINGS =====
function loadWarnings() {
  apiCall('admin_get_warnings', {}, function(err, data) {
    var el = document.getElementById('warnings-list');
    if (!data || !data.warnings || data.warnings.length === 0) {
      el.innerHTML = '<p class="empty">Tidak ada peringatan aktif</p>'; return;
    }
    var html = '';
    data.warnings.filter(function(w){return w.is_active;}).forEach(function(w) {
      html += '<div class="warn-item ' + w.level + '">' +
        '<div><div class="warn-msg">' + esc(w.message) + '</div>' +
        '<div class="warn-meta">Target: ' + w.target + ' | Level: ' + w.level + ' | ' + w.created_at + '</div></div>' +
        '<button class="btn-icon" style="padding:4px 8px;" onclick="dismissWarning(' + w.id + ')"><i class="fa fa-times"></i></button>' +
        '</div>';
    });
    el.innerHTML = html || '<p class="empty">Tidak ada peringatan aktif</p>';
  });
}

function dismissWarning(id) {
  apiCall('admin_dismiss_warning', { id: id }, function(err, data) {
    if (data && data.success) { loadWarnings(); loadWarnLog(); toast('✓ Peringatan ditutup'); }
  });
}

function loadWarnLog() {
  apiCall('admin_get_warnings', {}, function(err, data) {
    var tbody = document.getElementById('warn-log-tbody');
    if (!data || !data.warnings) return;
    if (data.warnings.length === 0) { tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada peringatan</td></tr>'; return; }
    var html = '';
    data.warnings.forEach(function(w) {
      var lvlBadge = w.level === 'danger' ? 'badge-red' : (w.level === 'warning' ? 'badge-orange' : 'badge-gold');
      html += '<tr><td>' + esc(w.target) + '</td><td><span class="badge ' + lvlBadge + '">' + w.level + '</span></td>' +
        '<td>' + esc(w.message) + '</td>' +
        '<td><span class="badge ' + (w.is_active ? 'badge-green' : 'badge-gray') + '">' + (w.is_active ? 'Aktif' : 'Nonaktif') + '</span></td>' +
        '<td>' + w.created_at + '</td></tr>';
    });
    tbody.innerHTML = html;
  });
}

// ===== LOGS =====
function showLogTab(name) {
  document.querySelectorAll('.log-tab').forEach(function(t) { t.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
  document.getElementById('log-tab-' + name).classList.add('active');
  event.target.classList.add('active');
  loadLog(name.replace('-log', '').replace('-tab', '').replace('-', '_'));
}

function loadAllLogs() {
  loadLog('login'); loadLog('redeem'); loadLog('ban'); loadLog('admin'); loadLog('error');
}

function loadLog(type) {
  var map = { login:'log-login-tbody', redeem:'log-redeem-tbody', ban:'log-ban-tbody', admin:'log-admin-tbody', error:'log-error-tbody' };
  var colMap = { login:6, redeem:5, ban:5, admin:6, error:3 };
  apiCall('admin_logs', { type: type }, function(err, data) {
    var tbody = document.getElementById(map[type]);
    if (!tbody) return;
    if (!data || !data.logs || data.logs.length === 0) {
      tbody.innerHTML = '<tr><td colspan="' + colMap[type] + '" class="empty">Belum ada log</td></tr>'; return;
    }
    var html = '';
    data.logs.forEach(function(l) {
      if (type === 'login') {
        var sc = l.status === 'success' ? 'badge-green' : 'badge-red';
        html += '<tr><td>' + esc(l.username) + '</td><td><span class="badge ' + sc + '">' + l.status + '</span></td>' +
          '<td>' + (l.ip||'-') + '</td><td>' + (l.device_id||'-') + '</td><td>' + (l.message||'-') + '</td><td>' + l.logged_at + '</td></tr>';
      } else if (type === 'redeem') {
        html += '<tr><td>' + esc(l.username) + '</td><td><code style="color:#FFD700;">' + l.code + '</code></td>' +
          '<td>+' + l.days + 'd</td><td>' + (l.ip||'-') + '</td><td>' + l.redeemed_at + '</td></tr>';
      } else if (type === 'ban') {
        html += '<tr><td>' + esc(l.username) + '</td><td>' + l.action + '</td><td>' + esc(l.reason||'-') + '</td><td>' + l.admin + '</td><td>' + l.logged_at + '</td></tr>';
      } else if (type === 'admin') {
        html += '<tr><td>' + l.admin + '</td><td>' + l.action + '</td><td>' + esc(l.target||'-') + '</td><td>' + esc(l.details||'-') + '</td><td>' + (l.ip||'-') + '</td><td>' + l.logged_at + '</td></tr>';
      } else if (type === 'error') {
        html += '<tr><td>' + esc(l.source||'-') + '</td><td>' + esc(l.message) + '</td><td>' + l.logged_at + '</td></tr>';
      }
    });
    tbody.innerHTML = html;
  });
}

// ===== SETTINGS =====
function deleteAdmin() {
  var u = document.getElementById('del-admin-user').value.trim();
  if (!u) return toast('Masukkan username admin', 'error');
  apiCall('admin_delete_admin', { username: u }, function(err, data) {
    if (data && data.success) { toast('✓ Admin ' + u + ' dihapus'); document.getElementById('del-admin-user').value = ''; }
    else toast('✗ ' + (data ? data.message : 'Gagal'), 'error');
  });
}

function backupDB() {
  apiCall('admin_backup_db', {}, function(err, data) {
    if (data && data.success) toast('✓ Database di-backup: ' + data.file);
    else toast('✗ Gagal backup', 'error');
  });
}

function restoreDB() { toast('Pilih file backup .db untuk restore', 'info'); }

function resetDB() {
  confirmAction('RESET DATABASE? Semua data pengguna akan dihapus!', function() {
    toast('⚠ Fitur reset DB memerlukan konfirmasi tambahan', 'error');
  });
}

// ===== CONFIRM MODAL =====
var confirmCallback = null;
function confirmAction(msg, cb) {
  document.getElementById('confirm-body').textContent = msg;
  document.getElementById('confirm-modal').style.display = 'flex';
  confirmCallback = cb;
  document.getElementById('confirm-ok-btn').onclick = function() {
    closeConfirm(); if (confirmCallback) confirmCallback();
  };
}
function closeConfirm() { document.getElementById('confirm-modal').style.display = 'none'; }

// ===== UTILS =====
function esc(str) {
  if (str == null) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
