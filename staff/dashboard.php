<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') { header("Location: ../login.php"); exit(); }
require '../includes/db_connect.php';

$success = $error = "";
$tab     = $_GET['tab'] ?? 'reports';

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] == 'resolve') {
        $pdo->prepare("UPDATE reports SET status='resolved' WHERE id=:id")->execute([':id'=>$id]);
        log_activity($pdo, $_SESSION['user_id'], "Resolved User Report ID $id.");
        $success = "Report marked as resolved.";
    } elseif ($_GET['action'] == 'remove_capsule') {
        $r = $pdo->prepare("SELECT capsule_id FROM reports WHERE id=:id");
        $r->execute([':id'=>$id]);
        $row = $r->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $pdo->prepare("DELETE FROM capsules WHERE id=:id")->execute([':id'=>$row['capsule_id']]);
            $pdo->prepare("UPDATE reports SET status='resolved' WHERE id=:id")->execute([':id'=>$id]);
            log_activity($pdo, $_SESSION['user_id'], "Removed Capsule ID {$row['capsule_id']} from the Public Gallery.");
            $success = "Capsule removed and report resolved.";
        }
    }
}

$pending_count  = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn();
$total_reports  = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$public_capsules= $pdo->query("SELECT COUNT(*) FROM capsules WHERE privacy_level='public'")->fetchColumn();

$all_reports = $pdo->query(
    "SELECT r.*, u.username AS reporter_name, c.title AS capsule_title
     FROM reports r
     JOIN users u    ON u.id = r.reported_by
     JOIN capsules c ON c.id = r.capsule_id
     ORDER BY r.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$public_caps = $pdo->query(
    "SELECT c.*, u.username FROM capsules c JOIN users u ON u.id=c.user_id
     WHERE c.privacy_level='public' ORDER BY c.created_at DESC LIMIT 30"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Panel | Digital Time Capsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="app-layout">
  <div id="overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99" onclick="closeSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-mark"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="logo-text">TimeCapsule</div><div class="logo-sub">Staff Panel</div></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Moderation</div>
        <a href="?tab=reports" class="nav-item <?= $tab=='reports'?'active':'' ?>">
          <i class="fa-solid fa-flag"></i> User Reports
          <?php if ($pending_count > 0): ?><span class="badge badge-red" style="margin-left:auto;font-size:9px"><?= $pending_count ?></span><?php endif; ?>
        </a>
        <a href="?tab=gallery" class="nav-item <?= $tab=='gallery'?'active':'' ?>"><i class="fa-solid fa-globe"></i> Public Gallery</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Account</div>
        <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
        <div><div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div><div class="user-role">Moderator 🛡️</div></div>
      </div>
    </div>
  </aside>

  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title">Staff Panel</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?> 🛡️</div>
    </header>
    <div class="page-body">

      <?php if ($success): ?><div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger  mb-16"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon si-red"><i class="fa-solid fa-flag"></i></div><div><div class="stat-val"><?= $pending_count ?></div><div class="stat-label">Pending Reports</div></div></div>
        <div class="stat-card"><div class="stat-icon si-blue"><i class="fa-solid fa-list-check"></i></div><div><div class="stat-val"><?= $total_reports ?></div><div class="stat-label">Total Reports</div></div></div>
        <div class="stat-card"><div class="stat-icon si-gold"><i class="fa-solid fa-globe"></i></div><div><div class="stat-val"><?= $public_capsules ?></div><div class="stat-label">Public Capsules</div></div></div>
      </div>

      <div class="tab-bar">
        <a href="?tab=reports" class="tab-btn <?= $tab=='reports'?'active':'' ?>"><i class="fa-solid fa-flag"></i> User Reports</a>
        <a href="?tab=gallery" class="tab-btn <?= $tab=='gallery'?'active':'' ?>"><i class="fa-solid fa-globe"></i> Public Gallery</a>
      </div>

      <?php if ($tab == 'reports'): ?>
      <div class="card">
        <div class="card-hdr"><div class="card-title">User Reports</div><span class="badge badge-gray"><?= count($all_reports) ?> total</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Capsule</th><th>Reported By</th><th>Reason</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($all_reports)): ?>
              <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-flag"></i><h3>No reports yet</h3><p>Everything looks clean!</p></div></td></tr>
            <?php endif; ?>
            <?php foreach ($all_reports as $r): ?>
            <tr>
              <td class="text-muted text-sm">#<?= $r['id'] ?></td>
              <td class="fw-600"><?= htmlspecialchars($r['capsule_title']) ?></td>
              <td><?= htmlspecialchars($r['reporter_name']) ?></td>
              <td><?= htmlspecialchars($r['reason']) ?></td>
              <td><span class="badge <?= $r['status']=='pending'?'badge-orange':'badge-green' ?>"><?= $r['status'] ?></span></td>
              <td class="text-sm text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
              <td>
                <?php if ($r['status']=='pending'): ?>
                <div class="d-flex gap-8">
                  <a href="?tab=reports&action=resolve&id=<?= $r['id'] ?>" class="btn btn-success btn-sm">Resolve</a>
                  <a href="?tab=reports&action=remove_capsule&id=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this capsule?')">Remove</a>
                </div>
                <?php else: ?><span class="text-sm text-muted">Done</span><?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php elseif ($tab == 'gallery'): ?>
      <div class="card">
        <div class="card-hdr"><div class="card-title">Public Capsules</div><span class="badge badge-gray"><?= count($public_caps) ?> visible</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Title</th><th>Owner</th><th>Category</th><th>Unlock Date</th></tr></thead>
            <tbody>
            <?php if (empty($public_caps)): ?>
              <tr><td colspan="4"><div class="empty-state"><i class="fa-solid fa-globe"></i><h3>No public capsules</h3></div></td></tr>
            <?php endif; ?>
            <?php foreach ($public_caps as $cap):
              $open = strtotime($cap['open_date']) <= time();
            ?>
            <tr>
              <td><div class="fw-600"><?= htmlspecialchars($cap['title']) ?></div><div class="text-sm text-muted"><?= htmlspecialchars(substr($cap['description']??'',0,60)) ?></div></td>
              <td class="text-muted"><?= htmlspecialchars($cap['username']) ?></td>
              <td><?= htmlspecialchars($cap['category']) ?></td>
              <td><span class="badge <?= $open?'badge-green':'badge-gold' ?>"><i class="fa-solid <?= $open?'fa-lock-open':'fa-lock' ?>"></i> <?= date('M j, Y', strtotime($cap['open_date'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>
<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display='block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display='none';  }
</script>
</body>
</html>
