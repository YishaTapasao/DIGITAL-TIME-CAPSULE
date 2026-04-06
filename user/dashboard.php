<?php
// user/dashboard.php

session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id      = $_SESSION['user_id'];
$current_date = date("Y-m-d");
$success = $error = "";

// ?filter=all|sealed|opened|files  — driven by clicking stat cards
$filter = $_GET['filter'] ?? 'all';

// ?success=sealed|edited  ?error=edit_expired  — from create_capsule redirects
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'sealed') $success = "Your Time Capsule has been sealed! 🔒 You can edit it for the next 24 hours.";
    if ($_GET['success'] == 'edited') $success = "Capsule updated successfully!";
}
if (isset($_GET['error']) && $_GET['error'] == 'edit_expired') {
    $error = "The 24-hour edit window has expired. This capsule is now permanently sealed until its unlock date.";
}

// ── HANDLE REPORT SUBMIT ────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_report'])) {
    $capsule_id = (int)$_POST['capsule_id'];
    $reason     = trim($_POST['reason']);
    try {
        $pdo->prepare(
            "INSERT INTO reports (capsule_id, reported_by, reason, status) VALUES (:cid, :uid, :reason, 'pending')"
        )->execute([':cid' => $capsule_id, ':uid' => $user_id, ':reason' => $reason]);
        log_activity($pdo, $user_id, "Submitted a support request for Capsule ID: $capsule_id");
        $success = "Support request sent! A staff member will review your capsule shortly.";
    } catch (PDOException $e) {
        $error = "Error submitting report: " . $e->getMessage();
    }
}

// ── HANDLE DELETE ───────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $del_id = (int)$_GET['id'];
    $chk = $pdo->prepare("SELECT id FROM capsules WHERE id = :id AND user_id = :uid");
    $chk->execute([':id' => $del_id, ':uid' => $user_id]);
    if ($chk->rowCount() > 0) {
        $pdo->prepare("DELETE FROM capsules WHERE id = :id")->execute([':id' => $del_id]);
        log_activity($pdo, $user_id, "Deleted Time Capsule ID: $del_id");
    }
    header("Location: dashboard.php");
    exit();
}

// ── FETCH DATA ──────────────────────────────────────────────

$stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt_notif->execute([':uid' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

$stmt_caps = $pdo->prepare(
    "SELECT c.*, COUNT(cf.id) AS file_count
     FROM capsules c
     LEFT JOIN capsule_files cf ON c.id = cf.capsule_id
     WHERE c.user_id = :uid
     GROUP BY c.id
     ORDER BY c.open_date ASC"
);
$stmt_caps->execute([':uid' => $user_id]);
$capsules = $stmt_caps->fetchAll(PDO::FETCH_ASSOC);

$stmt_storage = $pdo->prepare(
    "SELECT SUM(cf.file_size) AS total_bytes
     FROM capsule_files cf
     JOIN capsules c ON cf.capsule_id = c.id
     WHERE c.user_id = :uid"
);
$stmt_storage->execute([':uid' => $user_id]);
$storage_result = $stmt_storage->fetch(PDO::FETCH_ASSOC);

$total_mb    = ($storage_result['total_bytes'] > 0) ? round($storage_result['total_bytes'] / 1048576, 2) : 0;
$max_mb      = 500;
$storage_pct = min(($total_mb / $max_mb) * 100, 100);

// Stats
$total_caps   = count($capsules);
$opened_caps  = count(array_filter($capsules, fn($c) => strtotime($c['open_date']) <= time()));
$sealed_caps  = $total_caps - $opened_caps;
$total_files  = array_sum(array_column($capsules, 'file_count'));
$private_caps = count(array_filter($capsules, fn($c) => $c['privacy_level'] === 'private'));
$public_caps  = count(array_filter($capsules, fn($c) => $c['privacy_level'] === 'public'));

// Next unlocking capsule
$next_capsule = null;
foreach ($capsules as $c) {
    if ($c['open_date'] > $current_date) { $next_capsule = $c; break; }
}

// Apply filter for the capsule grid
$display_capsules = $capsules;
$section_title    = "Your Time Capsules";
if ($filter == 'sealed') {
    $display_capsules = array_filter($capsules, fn($c) => strtotime($c['open_date']) > time());
    $section_title    = "Sealed Capsules";
} elseif ($filter == 'opened') {
    $display_capsules = array_filter($capsules, fn($c) => strtotime($c['open_date']) <= time());
    $section_title    = "Opened Capsules";
} elseif ($filter == 'files') {
    $display_capsules = array_filter($capsules, fn($c) => $c['file_count'] > 0);
    $section_title    = "Capsules with Files";
} elseif ($filter == 'private') {
    $display_capsules = array_filter($capsules, fn($c) => $c['privacy_level'] === 'private');
    $section_title    = "Private Capsules";
} elseif ($filter == 'public') {
    $display_capsules = array_filter($capsules, fn($c) => $c['privacy_level'] === 'public');
    $section_title    = "Public Capsules";
}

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
  <title>Dashboard | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>

    /* ── Clickable stat cards ── */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 8px;
      margin-bottom: 20px;
    }
    a.stat-card {
      text-decoration: none;
      cursor: pointer;
      padding: 10px 10px;
      gap: 8px;
      transition: transform .15s, border-color .15s, box-shadow .15s;
    }
    a.stat-card:hover {
      transform: translateY(-3px);
      border-color: var(--gold-border);
      box-shadow: 0 6px 20px rgba(212,175,55,.18);
    }
    a.stat-card.active-filter {
      border-color: var(--gold) !important;
      background: var(--gold-dim) !important;
      box-shadow: 0 0 0 2px rgba(212,175,55,.25);
    }
    a.stat-card.active-filter .stat-val { color: var(--gold); }
    a.stat-card .stat-icon { width: 30px; height: 30px; font-size: 12px; flex-shrink: 0; }
    a.stat-card .stat-val  { font-size: 20px; line-height: 1.1; }
    a.stat-card .stat-label { font-size: 10px; white-space: nowrap; }

    /* ── Pulsing edit badge on capsule card ── */
    .edit-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 10px;
      font-weight: 700;
      color: var(--gold);
      background: var(--gold-dim);
      border: 1px solid var(--gold-border);
      border-radius: 10px;
      padding: 2px 7px;
      text-transform: uppercase;
      letter-spacing: .3px;
      white-space: nowrap;
      animation: badge-pulse 2s ease-in-out infinite;
    }
    @keyframes badge-pulse {
      0%, 100% { opacity: 1; }
      50%       { opacity: .55; }
    }

    /* ── Gold edit button ── */
    .btn-edit {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 11px;
      background: var(--gold);
      color: #000;
      font-size: 12px;
      font-weight: 700;
      border: none;
      border-radius: 6px;
      text-decoration: none;
      cursor: pointer;
      transition: opacity .15s, transform .1s;
    }
    .btn-edit:hover  { opacity: .85; transform: translateY(-1px); }
    .btn-edit:active { transform: translateY(0); }

    /* ── Active filter clear link ── */
    .filter-clear {
      font-size: 11.5px;
      color: var(--gold);
      text-decoration: none;
      margin-left: 8px;
      opacity: .8;
    }
    .filter-clear:hover { opacity: 1; }

  </style>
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
        <a href="dashboard.php"      class="nav-item active"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="create_capsule.php" class="nav-item"><i class="fa-solid fa-plus-circle"></i> Create Capsule</a>
        <a href="shared_vaults.php"  class="nav-item"><i class="fa-solid fa-share-nodes"></i> Shared With Me</a>
        <a href="public_gallery.php" class="nav-item"><i class="fa-solid fa-globe"></i> Public Gallery</a>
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
          <div class="user-role">Capsule Owner</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ═══ MAIN ═══ -->
  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title">Dashboard</div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>

    <div class="page-body">

      <?php if ($success): ?><div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger  mb-16"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

      <!-- Welcome + Storage -->
      <div class="page-hdr">
        <div>
          <h2>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?> 👋</h2>
          <p>Your legacy is securely stored.</p>
        </div>
        <div style="text-align:right">
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:5px"><?= $total_mb ?> MB / <?= $max_mb ?> MB used</div>
          <div style="width:200px;height:8px;background:var(--border-soft);border-radius:4px;overflow:hidden">
            <div style="width:<?= $storage_pct ?>%;height:100%;background:var(--gold);border-radius:4px;transition:1s ease"></div>
          </div>
        </div>
      </div>

      <!-- ── STAT CARDS (clickable → filter grid) ── -->
      <div class="stats-grid">

        <a href="dashboard.php?filter=all" class="stat-card <?= $filter=='all' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-gold"><i class="fa-solid fa-box-archive"></i></div>
          <div><div class="stat-val"><?= $total_caps ?></div><div class="stat-label">All Capsules</div></div>
        </a>

        <a href="dashboard.php?filter=sealed" class="stat-card <?= $filter=='sealed' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-orange"><i class="fa-solid fa-lock"></i></div>
          <div><div class="stat-val"><?= $sealed_caps ?></div><div class="stat-label">Sealed</div></div>
        </a>

        <a href="dashboard.php?filter=opened" class="stat-card <?= $filter=='opened' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-green"><i class="fa-solid fa-lock-open"></i></div>
          <div><div class="stat-val"><?= $opened_caps ?></div><div class="stat-label">Opened</div></div>
        </a>

        <a href="dashboard.php?filter=files" class="stat-card <?= $filter=='files' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-blue"><i class="fa-solid fa-paperclip"></i></div>
          <div><div class="stat-val"><?= $total_files ?></div><div class="stat-label">Total Files</div></div>
        </a>

        <a href="dashboard.php?filter=private" class="stat-card <?= $filter=='private' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-gray"><i class="fa-solid fa-eye-slash"></i></div>
          <div><div class="stat-val"><?= $private_caps ?></div><div class="stat-label">Private</div></div>
        </a>

        <a href="dashboard.php?filter=public" class="stat-card <?= $filter=='public' ? 'active-filter' : '' ?>">
          <div class="stat-icon si-green"><i class="fa-solid fa-globe"></i></div>
          <div><div class="stat-val"><?= $public_caps ?></div><div class="stat-label">Public</div></div>
        </a>

      </div>

      <!-- Next Unlocking Banner -->
      <?php if ($next_capsule): ?>
        <div class="card" style="border-color:var(--gold-border);background:var(--gold-dim);margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
          <div>
            <div style="font-size:11px;color:var(--gold);text-transform:uppercase;font-weight:700;letter-spacing:.5px;margin-bottom:4px">Next Capsule Unlocks</div>
            <div style="font-size:18px;font-weight:700;color:var(--text-primary)"><?= htmlspecialchars($next_capsule['title']) ?></div>
          </div>
          <div style="font-family:var(--ff-display);font-size:26px;color:var(--gold);font-weight:700">
            <?= date("F j, Y", strtotime($next_capsule['open_date'])) ?> 🔒
          </div>
        </div>
      <?php else: ?>
        <div class="card" style="text-align:center;margin-bottom:24px">
          <p style="color:var(--text-muted);margin-bottom:10px">No upcoming capsules. Start sealing memories!</p>
          <a href="create_capsule.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Create New Capsule</a>
        </div>
      <?php endif; ?>

      <!-- ── CAPSULE GRID HEADER ── -->
      <div class="page-hdr" style="margin-bottom:16px">
        <div>
          <h3 style="color:var(--text-primary);margin:0;display:inline"><?= $section_title ?></h3>
          <?php if ($filter != 'all'): ?>
            <a href="dashboard.php" class="filter-clear"><i class="fa-solid fa-xmark"></i> Clear filter</a>
          <?php endif; ?>
        </div>
        <a href="create_capsule.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Capsule</a>
      </div>

      <!-- ── CAPSULE GRID ── -->
      <?php if (empty($display_capsules)): ?>
        <div class="card">
          <div class="empty-state">
            <i class="fa-solid fa-box-open"></i>
            <h3>
              <?php
                if ($filter == 'sealed')       echo 'No sealed capsules';
                elseif ($filter == 'opened')   echo 'No opened capsules yet';
                elseif ($filter == 'files')    echo 'No capsules with files';
                elseif ($filter == 'private')  echo 'No private capsules';
                elseif ($filter == 'public')   echo 'No public capsules';
                else echo 'Your vault is empty';
              ?>
            </h3>
            <p>
              <?php if ($filter == 'all'): ?>
                Click "+ New Capsule" to seal your first memory.
                <br><a href="create_capsule.php" class="btn btn-primary" style="margin-top:10px;display:inline-block">Create Your First Capsule</a>
              <?php else: ?>
                <a href="dashboard.php" class="filter-clear" style="font-size:13px">View all capsules</a>
              <?php endif; ?>
            </p>
          </div>
        </div>

      <?php else: ?>
        <div class="capsules-grid">
          <?php foreach ($display_capsules as $cap):
            $open          = strtotime($cap['open_date']) <= time();
            $cd            = cd_str($cap['open_date']);

            // 24-hour edit window check
            $can_edit      = !empty($cap['created_at']) && (time() < strtotime($cap['created_at']) + 86400);
            $edit_secs     = $can_edit ? max(0, strtotime($cap['created_at']) + 86400 - time()) : 0;
            $edit_hrs      = floor($edit_secs / 3600);
            $edit_mins     = floor(($edit_secs % 3600) / 60);

            [$pb, $pi, $pl] = [
              'public'  => ['badge-green', 'fa-globe',  'Public'],
              'shared'  => ['badge-blue',  'fa-users',  'Shared'],
              'private' => ['badge-gray',  'fa-lock',   'Private'],
            ][$cap['privacy_level']] ?? ['badge-gray', 'fa-lock', 'Private'];
          ?>
          <div class="capsule-card">

            <?php if ($cap['cover_image']): ?>
              <img src="<?= htmlspecialchars($cap['cover_image']) ?>" class="capsule-cover" alt="">
            <?php else: ?>
              <div class="capsule-cover-blank"><i class="fa-solid fa-box-archive"></i></div>
            <?php endif; ?>

            <div class="capsule-body">
              <div>
                <!-- Title row with pulsing edit badge -->
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:6px;margin-bottom:3px">
                  <div class="capsule-title"><?= htmlspecialchars($cap['title']) ?></div>
                  <?php if ($can_edit): ?>
                    <span class="edit-badge" title="Edit window: <?= $edit_hrs ?>h <?= $edit_mins ?>m left">
                      <i class="fa-solid fa-pen" style="font-size:8px"></i>
                      <?= $edit_hrs ?>h <?= $edit_mins ?>m
                    </span>
                  <?php endif; ?>
                </div>
                <div class="capsule-meta"><?= htmlspecialchars($cap['category']) ?> · <?= $cap['file_count'] ?> file<?= $cap['file_count'] != 1 ? 's' : '' ?></div>
              </div>
              <div class="capsule-badges">
                <span class="badge <?= $pb ?>"><i class="fa-solid <?= $pi ?>"></i> <?= $pl ?></span>
                <span class="badge <?= $open ? 'badge-green' : 'badge-gold' ?>">
                  <i class="fa-solid <?= $open ? 'fa-lock-open' : 'fa-lock' ?>"></i> <?= $open ? 'Opened' : 'Sealed' ?>
                </span>
              </div>
            </div>

            <div class="capsule-footer">
              <span class="countdown-label <?= !$cd ? 'opened' : '' ?>">
                <i class="fa-solid <?= $cd ? 'fa-clock' : 'fa-lock-open' ?>"></i>
                <?= $cd ? 'Opens in ' . $cd : 'Ready!' ?>
              </span>

              <div style="display:flex;gap:6px;align-items:center">

                <?php if ($open): ?>
                  <a href="view_capsule.php?id=<?= $cap['id'] ?>" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-lock-open"></i> Open
                  </a>
                <?php else: ?>
                  <button class="btn btn-secondary btn-sm" disabled style="opacity:.4;cursor:not-allowed">
                    <i class="fa-solid fa-lock"></i> Sealed
                  </button>
                <?php endif; ?>

                <?php if ($can_edit): ?>
                  <!-- Gold edit button — visible only within 24hr window -->
                  <a href="create_capsule.php?edit=<?= $cap['id'] ?>"
                     class="btn-edit"
                     title="Edit this capsule (<?= $edit_hrs ?>h <?= $edit_mins ?>m remaining)">
                    <i class="fa-solid fa-pen"></i> Edit
                  </a>
                <?php endif; ?>

                <!-- Report / help button -->
                <button class="btn btn-danger btn-sm"
                        onclick="openReportModal(<?= $cap['id'] ?>, '<?= htmlspecialchars(addslashes($cap['title'])) ?>')"
                        title="Request staff help">
                  <i class="fa-solid fa-flag"></i>
                </button>

              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<!-- ═══ REPORT MODAL ═══ -->
<div class="modal-overlay" id="modal-report">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Request Staff Help</div>
      <button class="modal-close" onclick="closeModal('modal-report')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" action="dashboard.php">
      <div class="modal-body">
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px">
          Having an issue with: <strong id="modal-cap-title" style="color:var(--text-primary)"></strong>
        </p>
        <input type="hidden" name="capsule_id" id="modal-cap-id">
        <div class="form-group">
          <label class="form-label">Describe the problem</label>
          <textarea class="form-control" name="reason" rows="4" placeholder="e.g. My video won't play..." required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-report')">Cancel</button>
        <button type="submit" name="submit_report" class="btn btn-danger"><i class="fa-solid fa-flag"></i> Submit Report</button>
      </div>
    </form>
  </div>
</div>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display = 'block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display = 'none'; }
function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow = 'hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow = ''; }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); }));

function openReportModal(id, title) {
    document.getElementById('modal-cap-id').value          = id;
    document.getElementById('modal-cap-title').textContent = title;
    openModal('modal-report');
}
</script>
</body>
</html>