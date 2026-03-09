<?php
// user/notifications.php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];

// ── MARK ONE AS READ ────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] == 'read' && isset($_GET['id'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid")
        ->execute([':id' => (int)$_GET['id'], ':uid' => $user_id]);
    header("Location: notifications.php");
    exit();
}

// Fetch all notifications (newest first)
$stmt_fetch = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC");
$stmt_fetch->execute([':uid' => $user_id]);
$all_notifications = $stmt_fetch->fetchAll(PDO::FETCH_ASSOC);

$unread_count = count(array_filter($all_notifications, fn($n) => !$n['is_read']));

// Mark all as read now that the user is viewing the page
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid")
    ->execute([':uid' => $user_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="app-layout">
  <div id="overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99" onclick="closeSidebar()"></div>

  <!-- ═══ SIDEBAR ═══ -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-mark"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="logo-text">TimeCapsule</div><div class="logo-sub">Memory Vault</div></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Vault</div>
        <a href="dashboard.php"      class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="create_capsule.php" class="nav-item"><i class="fa-solid fa-plus-circle"></i> Create Capsule</a>
        <a href="shared_vaults.php"  class="nav-item"><i class="fa-solid fa-share-nodes"></i> Shared With Me</a>
        <a href="public_gallery.php" class="nav-item"><i class="fa-solid fa-globe"></i> Public Gallery</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Account</div>
        <a href="notifications.php" class="nav-item active">
          <i class="fa-solid fa-bell"></i> Notifications
        </a>
        <a href="account_settings.php" class="nav-item"><i class="fa-solid fa-gear"></i> Account Settings</a>
        <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div>
          <div class="user-role">Vault Owner</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ═══ MAIN ═══ -->
  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title">Notifications</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>

    <div class="page-body">

      <div class="page-hdr">
        <div>
          <h2>Your Notifications</h2>
          <p>Updates, alerts, and shared vaults.</p>
        </div>
      </div>

      <div class="card">
        <?php if (empty($all_notifications)): ?>
          <div class="empty-state">
            <i class="fa-solid fa-bell-slash"></i>
            <h3>No notifications</h3>
            <p>You have no new notifications.</p>
          </div>
        <?php else: ?>
          <?php foreach ($all_notifications as $notif): ?>
            <div class="<?= !$notif['is_read'] ? 'notif-unread' : '' ?>"
                 style="display:flex;align-items:flex-start;gap:12px;padding:14px 2px;border-bottom:1px solid var(--border-soft)">
              <div style="width:30px;height:30px;background:var(--gold-dim);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:11px;flex-shrink:0;margin-top:2px">
                <i class="fa-solid fa-bell"></i>
              </div>
              <div style="flex:1">
                <div style="font-size:13px;<?= !$notif['is_read'] ? 'font-weight:600' : '' ?>">
                  <?= htmlspecialchars($notif['message']) ?>
                </div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:3px">
                  <?= date('M j, Y · h:i A', strtotime($notif['created_at'])) ?>
                  <?php if (!$notif['is_read']): ?>
                    <span style="color:var(--gold);margin-left:8px">★ NEW</span>
                  <?php endif; ?>
                </div>
              </div>
              <?php if (!$notif['is_read']): ?>
                <span class="badge badge-gold" style="flex-shrink:0">New</span>
              <?php else: ?>
                <span class="badge badge-gray" style="flex-shrink:0">Read</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display = 'block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display = 'none'; }
</script>
</body>
</html>