<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }
require '../includes/db_connect.php';

$logs = $pdo->query(
    "SELECT a.action, a.created_at, u.username, u.role
     FROM activity_logs a JOIN users u ON a.user_id = u.id
     ORDER BY a.created_at DESC LIMIT 100"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activity Logs | Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="app-layout">
  <div id="overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99" onclick="closeSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-mark"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="logo-text">TimeCapsule</div><div class="logo-sub">Admin Panel</div></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Administration</div>
        <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-users"></i> User Management</a>
        <a href="logs.php"      class="nav-item active"><i class="fa-solid fa-scroll"></i> Activity Logs</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Account</div>
        <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
        <div><div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div><div class="user-role">Administrator 👑</div></div>
      </div>
    </div>
  </aside>

  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title">Activity Logs</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?> 👑</div>
    </header>
    <div class="page-body">
      <div class="page-hdr">
        <div><h2>System Activity Logs</h2><p>Last 100 actions across all users</p></div>
        <span class="badge badge-gray"><?= count($logs) ?> entries</span>
      </div>
      <div class="card">
        <div class="scroll-box">
          <table>
            <thead><tr><th>Date &amp; Time</th><th>User</th><th>Role</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="4"><div class="empty-state"><i class="fa-solid fa-scroll"></i><h3>No activity yet</h3></div></td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $log):
              $rb = ['admin'=>'badge-red','staff'=>'badge-blue','user'=>'badge-gray'][$log['role']] ?? 'badge-gray';
            ?>
            <tr>
              <td class="text-sm text-muted" style="white-space:nowrap"><?= date("M j, Y — h:i A", strtotime($log['created_at'])) ?></td>
              <td class="fw-600 text-gold"><?= htmlspecialchars($log['username']) ?></td>
              <td><span class="badge <?= $rb ?>"><?= $log['role'] ?></span></td>
              <td><?= htmlspecialchars($log['action']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display='block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display='none';  }
</script>
</body>
</html>
