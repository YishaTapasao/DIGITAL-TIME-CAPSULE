<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }
require '../includes/db_connect.php';

$success = $error = "";

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] == 'approve') {
        $pdo->prepare("UPDATE users SET status='active' WHERE id=:id")->execute([':id'=>$id]);
        log_activity($pdo, $_SESSION['user_id'], "Approved user account ID: $id");
        $success = "User account approved and is now Active!";
    } elseif ($_GET['action'] == 'reactivate') {
        $pdo->prepare("UPDATE users SET status='active' WHERE id=:id")->execute([':id'=>$id]);
        log_activity($pdo, $_SESSION['user_id'], "Reactivated user account ID: $id");
        $success = "User account has been reactivated!";
    } elseif ($_GET['action'] == 'ban') {
        $pdo->prepare("UPDATE users SET status='deactivated' WHERE id=:id")->execute([':id'=>$id]);
        log_activity($pdo, $_SESSION['user_id'], "Banned user account ID: $id");
        $error = "User account has been banned/deactivated.";
    }
}

$total_users    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending_users  = $pdo->query("SELECT COUNT(*) FROM users WHERE status='pending'")->fetchColumn();
$total_capsules = $pdo->query("SELECT COUNT(*) FROM capsules")->fetchColumn();
$total_files    = $pdo->query("SELECT COUNT(*) FROM capsule_files")->fetchColumn();

$all_users = $pdo->query(
    "SELECT u.*, (SELECT COUNT(*) FROM capsules c WHERE c.user_id=u.id) AS capsule_count
     FROM users u ORDER BY u.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management | Admin</title>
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
        <a href="dashboard.php" class="nav-item active"><i class="fa-solid fa-users"></i> User Management</a>
        <a href="logs.php"      class="nav-item"><i class="fa-solid fa-scroll"></i> Activity Logs</a>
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
      <div class="topbar-title">User Management</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?> 👑</div>
    </header>
    <div class="page-body">

      <?php if ($success): ?><div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger  mb-16"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon si-blue"><i class="fa-solid fa-users"></i></div><div><div class="stat-val"><?= $total_users ?></div><div class="stat-label">Total Users</div></div></div>
        <div class="stat-card"><div class="stat-icon si-orange"><i class="fa-solid fa-clock"></i></div><div><div class="stat-val"><?= $pending_users ?></div><div class="stat-label">Pending Approval</div></div></div>
        <div class="stat-card"><div class="stat-icon si-gold"><i class="fa-solid fa-box-archive"></i></div><div><div class="stat-val"><?= $total_capsules ?></div><div class="stat-label">Capsules</div></div></div>
        <div class="stat-card"><div class="stat-icon si-green"><i class="fa-solid fa-paperclip"></i></div><div><div class="stat-val"><?= $total_files ?></div><div class="stat-label">Files Uploaded</div></div></div>
      </div>

      <div class="card">
        <div class="card-hdr">
          <div class="card-title">User Directory</div>
          <span class="badge badge-gray"><?= count($all_users) ?> accounts</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>User</th><th>Role</th><th>Staff ID</th><th>Capsules</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($all_users as $u):
              $rb = ['admin'=>'badge-red','staff'=>'badge-blue','user'=>'badge-gray'][$u['role']] ?? 'badge-gray';
              $sb = ['active'=>'badge-green','pending'=>'badge-orange','deactivated'=>'badge-red'][$u['status']] ?? 'badge-gray';
            ?>
            <tr>
              <td><div class="fw-600"><?= htmlspecialchars($u['username']) ?></div><div class="text-sm text-muted"><?= htmlspecialchars($u['email']) ?></div></td>
              <td><span class="badge <?= $rb ?>"><?= $u['role'] ?></span></td>
              <td class="text-muted text-sm"><?= $u['staff_id'] ? htmlspecialchars($u['staff_id']) : '—' ?></td>
              <td><?= $u['capsule_count'] ?></td>
              <td><span class="badge <?= $sb ?>"><?= $u['status'] ?></span></td>
              <td class="text-sm text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
              <td>
                <?php if ($u['role'] !== 'admin'): ?>
                  <?php if ($u['status'] == 'pending'): ?>
                    <a href="?action=approve&id=<?= $u['id'] ?>" class="btn btn-success btn-sm">Activate</a>
                  <?php elseif ($u['status'] == 'deactivated'): ?>
                    <a href="?action=reactivate&id=<?= $u['id'] ?>" class="btn btn-success btn-sm">Reactivate</a>
                  <?php else: ?>
                    <a href="?action=ban&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Ban this user?')">Ban</a>
                  <?php endif; ?>
                <?php else: ?><span class="text-muted text-sm">—</span><?php endif; ?>
              </td>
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
