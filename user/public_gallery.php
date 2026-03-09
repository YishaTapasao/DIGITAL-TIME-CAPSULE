<?php
// user/public_gallery.php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id      = $_SESSION['user_id'];
$current_date = date("Y-m-d");
$success = $error = "";

// ── HANDLE REPORT ───────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] == 'report' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $cap_id = (int)($_POST['capsule_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    if ($reason) {
        $pdo->prepare("INSERT INTO reports (capsule_id, reported_by, reason) VALUES (:cid, :uid, :reason)")
            ->execute([':cid' => $cap_id, ':uid' => $user_id, ':reason' => $reason]);
        log_activity($pdo, $user_id, "Submitted a report for Capsule ID: $cap_id");
        $success = "Report submitted. Thank you!";
    }
}

// Unread notifications count (for badge)
$stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt_notif->execute([':uid' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

// Fetch public capsules
$public_capsules = $pdo->query(
    "SELECT c.*, u.username AS owner_name,
            (SELECT COUNT(*) FROM capsule_files cf WHERE cf.capsule_id = c.id) AS file_count
     FROM capsules c
     JOIN users u ON c.user_id = u.id
     WHERE c.privacy_level = 'public'
     ORDER BY c.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

function cd_str($open_date) {
    $diff = strtotime($open_date) - time();
    if ($diff <= 0) return null;
    $d = floor($diff / 86400); $h = floor(($diff % 86400) / 3600); $m = floor(($diff % 3600) / 60);
    return $d > 0 ? "{$d}d {$h}h" : ($h > 0 ? "{$h}h {$m}m" : "{$m}m");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Public Gallery | TimeCapsule</title>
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
        <a href="public_gallery.php" class="nav-item active"><i class="fa-solid fa-globe"></i> Public Gallery</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Account</div>
        <a href="notifications.php" class="nav-item">
          <i class="fa-solid fa-bell"></i> Notifications
          <?php if ($unread_count > 0): ?>
            <span class="badge badge-red" style="margin-left:auto;font-size:9px"><?= $unread_count ?></span>
          <?php endif; ?>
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
      <div class="topbar-title">Public Gallery</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>

    <div class="page-body">

      <?php if ($success): ?><div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger  mb-16"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="page-hdr">
        <div>
          <h2>The Public Gallery</h2>
          <p>Explore memories shared by people all over the world.</p>
        </div>
      </div>

      <?php if (empty($public_capsules)): ?>
        <div class="card">
          <div class="empty-state">
            <i class="fa-solid fa-globe"></i>
            <h3>The gallery is empty</h3>
            <p>Be the first to share a memory with the world!</p>
          </div>
        </div>
      <?php else: ?>
        <div class="capsules-grid">
          <?php foreach ($public_capsules as $cap):
            $open = strtotime($cap['open_date']) <= time();
            $cd   = cd_str($cap['open_date']);
          ?>
          <div class="capsule-card" onclick="openDetail(<?= $cap['id'] ?>)">
            <?php if ($cap['cover_image']): ?>
              <img src="<?= htmlspecialchars($cap['cover_image']) ?>" class="capsule-cover" alt="">
            <?php else: ?>
              <div class="capsule-cover-blank"><i class="fa-solid fa-globe"></i></div>
            <?php endif; ?>
            <div class="capsule-body">
              <div>
                <div class="capsule-title"><?= htmlspecialchars($cap['title']) ?></div>
                <div class="capsule-meta">By <?= htmlspecialchars($cap['owner_name']) ?></div>
              </div>
              <div class="capsule-badges">
                <span class="badge badge-green"><i class="fa-solid fa-globe"></i> Public</span>
                <span class="badge <?= $open ? 'badge-green' : 'badge-gold' ?>">
                  <i class="fa-solid <?= $open ? 'fa-lock-open' : 'fa-lock' ?>"></i> <?= $open ? 'Open' : 'Sealed' ?>
                </span>
              </div>
            </div>
            <div class="capsule-footer">
              <span class="countdown-label <?= !$cd ? 'opened' : '' ?>">
                <i class="fa-solid <?= $cd ? 'fa-clock' : 'fa-lock-open' ?>"></i>
                <?= $cd ? 'Opens in ' . $cd : 'Ready!' ?>
              </span>
              <span><?= date('M j, Y', strtotime($cap['open_date'])) ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<!-- ═══ DETAIL MODAL ═══ -->
<div class="modal-overlay" id="modal-detail">
  <div class="modal" style="max-width:520px">
    <div class="modal-header">
      <div class="modal-title" id="detail-title">Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-detail')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="detail-body"></div>
    <div class="modal-footer" id="detail-footer"></div>
  </div>
</div>

<!-- ═══ REPORT MODAL ═══ -->
<div class="modal-overlay" id="modal-report">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Report Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-report')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" action="public_gallery.php?action=report">
      <div class="modal-body">
        <input type="hidden" name="capsule_id" id="report-id">
        <div class="form-group">
          <label class="form-label">Reason *</label>
          <select class="form-control" name="reason" required>
            <option>Inappropriate content</option>
            <option>Spam</option>
            <option>Copyright violation</option>
            <option>Other</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-report')">Cancel</button>
        <button type="submit" class="btn btn-danger"><i class="fa-solid fa-flag"></i> Submit Report</button>
      </div>
    </form>
  </div>
</div>

<script>
const CAPS = <?= json_encode($public_capsules) ?>;

function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display = 'block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display = 'none'; }
function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow = 'hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow = ''; }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); }));

function openDetail(id) {
    const cap  = CAPS.find(c => c.id == id); if (!cap) return;
    const open = new Date(cap.open_date) <= new Date();
    const diff = new Date(cap.open_date) - new Date();
    const d = Math.floor(diff / 86400000), h = Math.floor((diff % 86400000) / 3600000), m = Math.floor((diff % 3600000) / 60000);
    const cd = diff > 0 ? (d > 0 ? `${d}d ${h}h` : h > 0 ? `${h}h ${m}m` : `${m}m`) : null;

    document.getElementById('detail-title').textContent = cap.title;
    document.getElementById('detail-body').innerHTML = `
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">
            <span class="badge badge-green"><i class="fa-solid fa-globe"></i> Public</span>
            <span class="badge badge-gray"><i class="fa-solid fa-user"></i> By ${cap.owner_name}</span>
            <span class="badge ${open ? 'badge-green' : 'badge-gold'}"><i class="fa-solid ${open ? 'fa-lock-open' : 'fa-lock'}"></i> ${open ? 'Open' : 'Sealed'}</span>
            <span class="badge badge-gray"><i class="fa-solid fa-calendar"></i> ${new Date(cap.open_date).toLocaleDateString('en-US',{year:'numeric',month:'short',day:'numeric'})}</span>
        </div>
        ${cap.description ? `<p style="color:var(--text-secondary);font-size:13.5px;margin-bottom:14px;line-height:1.65">${cap.description}</p>` : ''}
        ${!open ? `<div style="text-align:center;padding:20px;background:var(--gold-dim);border:1px solid var(--gold-border);border-radius:var(--radius);margin-bottom:14px">
            <div style="font-size:28px;color:var(--gold);margin-bottom:6px"><i class="fa-solid fa-lock"></i></div>
            <div style="font-family:var(--ff-display);font-size:24px;color:var(--gold);font-weight:700">${cd}</div>
            <div style="font-size:11.5px;color:var(--text-muted);margin-top:4px">until this capsule opens</div>
        </div>` : ''}
        <div style="font-size:12px;color:var(--text-muted)">Category: <strong style="color:var(--text-secondary)">${cap.category}</strong></div>`;

    const footer = document.getElementById('detail-footer');
    footer.innerHTML = '';
    if (open) footer.innerHTML += `<a href="view_capsule.php?id=${id}" class="btn btn-primary btn-sm"><i class="fa-solid fa-lock-open"></i> View Memories</a>`;
    footer.innerHTML += `<button class="btn btn-danger btn-sm" onclick="openReportModal(${id})"><i class="fa-solid fa-flag"></i> Report</button>`;
    footer.innerHTML += `<button class="btn btn-secondary btn-sm" onclick="closeModal('modal-detail')">Close</button>`;
    openModal('modal-detail');
}

function openReportModal(id) {
    closeModal('modal-detail');
    document.getElementById('report-id').value = id;
    openModal('modal-report');
}
</script>
</body>
</html>