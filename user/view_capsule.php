<?php
// user/view_capsule.php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id      = $_SESSION['user_id'];
$current_date = date("Y-m-d");

if (!isset($_GET['id'])) {
    die("<h1 style='color:white;text-align:center;margin-top:50px'>Error: No capsule selected!</h1>");
}

$capsule_id = (int)$_GET['id'];

// Fetch capsule – allow if owner, shared with user, or public
$stmt_capsule = $pdo->prepare(
    "SELECT c.* FROM capsules c
     LEFT JOIN capsule_shares cs ON c.id = cs.capsule_id AND cs.shared_with_user_id = :uid
     WHERE c.id = :cid
       AND (c.user_id = :uid OR cs.shared_with_user_id = :uid OR c.privacy_level = 'public')
     LIMIT 1"
);
$stmt_capsule->execute([':cid' => $capsule_id, ':uid' => $user_id]);
$capsule = $stmt_capsule->fetch(PDO::FETCH_ASSOC);

if (!$capsule) {
    die("<h1 style='color:white;text-align:center;margin-top:50px'>Error: Vault not found or access denied.</h1>");
}

$is_locked = ($capsule['open_date'] > $current_date);
$files     = [];

if (!$is_locked) {
    $stmt_files = $pdo->prepare("SELECT * FROM capsule_files WHERE capsule_id = :cid");
    $stmt_files->execute([':cid' => $capsule_id]);
    $files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);
}

// Unread notifications count (for badge)
$stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt_notif->execute([':uid' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

// Is current user the owner?
$is_owner = ($capsule['user_id'] == $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($capsule['title']) ?> | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    .hero-banner {
      width: 100%;
      height: 280px;
      background-image:
        linear-gradient(rgba(10,10,10,.55), rgba(10,10,10,.92)),
        url('<?= $capsule['cover_image'] ? htmlspecialchars($capsule['cover_image']) : "../assets/default_vault.jpg" ?>');
      background-size: cover;
      background-position: center;
      border-radius: var(--radius);
      border: 1px solid var(--gold-border);
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      margin-bottom: 28px;
    }
    .hero-banner h1 { color: var(--gold); font-size: 2.6rem; font-family: var(--ff-display); letter-spacing: 2px; text-transform: uppercase; margin-bottom: 8px; text-shadow: 2px 2px 12px rgba(0,0,0,.8); }
    .hero-banner p  { color: #ccc; font-size: 1.1rem; }

    .media-grid  { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; }
    .media-card  { background: var(--bg-secondary); border: 1px solid var(--border-soft); border-radius: var(--radius); overflow: hidden; }
    .media-inner { width: 100%; height: 230px; background: #000; display: flex; justify-content: center; align-items: center; }
    .media-inner img   { width: 100%; height: 100%; object-fit: cover; }
    .media-inner video { width: 100%; height: 100%; object-fit: cover; }
    .media-footer { padding: 14px; text-align: center; border-top: 1px solid var(--border-soft); }

    .locked-box { text-align: center; background: var(--gold-dim); border: 1px solid var(--gold-border); padding: 50px 30px; border-radius: var(--radius); }
    .locked-box .lock-icon { font-size: 4rem; color: var(--gold); margin-bottom: 16px; }
    .locked-box h2  { color: var(--gold); margin-bottom: 10px; }
    .locked-box p   { color: var(--text-muted); font-size: 1rem; }
    .locked-date    { font-family: var(--ff-display); font-size: 2rem; color: var(--gold); font-weight: 700; margin-top: 16px; display: block; }

    /* ── Lightbox ── */
    .media-inner img {
      cursor: zoom-in;
      transition: opacity .2s, transform .2s;
    }
    .media-inner img:hover {
      opacity: .85;
      transform: scale(1.03);
    }

    #lightbox {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(0, 0, 0, .93);
      justify-content: center;
      align-items: center;
      padding: 20px;
    }
    #lightbox.active {
      display: flex;
      animation: lbFadeIn .2s ease;
    }
    @keyframes lbFadeIn {
      from { opacity: 0; }
      to   { opacity: 1; }
    }

    #lightbox img {
      max-width: 92vw;
      max-height: 90vh;
      object-fit: contain;
      border-radius: 6px;
      box-shadow: 0 8px 60px rgba(0, 0, 0, .8);
      animation: lbZoomIn .25s cubic-bezier(.22, .68, 0, 1.2);
      user-select: none;
    }
    @keyframes lbZoomIn {
      from { transform: scale(.88); opacity: 0; }
      to   { transform: scale(1);   opacity: 1; }
    }

    #lightbox-close {
      position: fixed;
      top: 18px;
      right: 22px;
      font-size: 1.4rem;
      color: #fff;
      cursor: pointer;
      background: rgba(255, 255, 255, .12);
      border: none;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .2s;
      z-index: 10000;
    }
    #lightbox-close:hover { background: rgba(255, 255, 255, .28); }

    #lightbox-caption {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      color: rgba(255,255,255,.6);
      font-size: .85rem;
      pointer-events: none;
    }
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
        <a href="dashboard.php"      class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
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
          <div class="user-role">Vault Owner</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ═══ MAIN ═══ -->
  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><?= htmlspecialchars($capsule['title']) ?></div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>

    <div class="page-body">

      <!-- Back link -->
      <a href="javascript:history.back()" class="btn btn-secondary btn-sm" style="margin-bottom:18px;display:inline-flex;align-items:center;gap:6px">
        <i class="fa-solid fa-arrow-left"></i> Back
      </a>

      <!-- Hero Banner -->
      <div class="hero-banner">
        <h1><?= htmlspecialchars($capsule['title']) ?></h1>
        <p>Category: <?= htmlspecialchars($capsule['category']) ?></p>
      </div>

      <?php if ($is_locked): ?>

        <!-- LOCKED STATE -->
        <div class="locked-box">
          <div class="lock-icon"><i class="fa-solid fa-lock"></i></div>
          <h2>This memory is not ready yet.</h2>
          <p>This vault is sealed and cannot be opened until the exact unlock date arrives.</p>
          <span class="locked-date"><?= date("F j, Y", strtotime($capsule['open_date'])) ?></span>
        </div>

      <?php else: ?>

        <!-- Description -->
        <?php if ($capsule['description']): ?>
          <div class="card" style="border-left:4px solid var(--gold);margin-bottom:24px">
            <p style="color:var(--text-secondary);font-size:1.1rem;line-height:1.7;margin:0">
              "<?= nl2br(htmlspecialchars($capsule['description'])) ?>"
            </p>
          </div>
        <?php endif; ?>

        <!-- Actions (owner only) -->
        <?php if ($is_owner): ?>
          <div style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap">
            <button class="btn btn-secondary btn-sm" onclick="openShareModal()"><i class="fa-solid fa-share-nodes"></i> Share Capsule</button>
            <a href="dashboard.php?action=delete&id=<?= $capsule_id ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('Are you sure you want to delete this capsule? This cannot be undone.')">
              <i class="fa-solid fa-trash"></i> Delete
            </a>
          </div>
        <?php endif; ?>

        <!-- Files -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;border-bottom:1px solid var(--border-soft);padding-bottom:12px">
          <h3 style="color:var(--gold);text-transform:uppercase;margin:0;font-size:1rem">
            <i class="fa-solid fa-photo-film"></i> Vault Contents
          </h3>
          <span class="badge badge-gray"><?= count($files) ?> item<?= count($files) != 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($files)): ?>
          <div class="card">
            <div class="empty-state">
              <i class="fa-solid fa-photo-film"></i>
              <h3>No media files</h3>
              <p>No media files were attached to this vault.</p>
            </div>
          </div>
        <?php else: ?>
          <div class="media-grid">
            <?php foreach ($files as $file): ?>
              <div class="media-card">
                <div class="media-inner">
                  <?php if ($file['file_type'] == 'image'): ?>
                    <img
                      src="<?= htmlspecialchars($file['file_path']) ?>"
                      alt="Memory"
                      onclick="openLightbox(this.src)"
                      title="Click to enlarge"
                    >
                  <?php elseif ($file['file_type'] == 'video'): ?>
                    <video controls>
                      <source src="<?= htmlspecialchars($file['file_path']) ?>" type="video/mp4">
                    </video>
                  <?php elseif ($file['file_type'] == 'audio'): ?>
                    <div style="text-align:center;padding:20px;width:100%">
                      <i class="fa-solid fa-music" style="font-size:3rem;color:var(--gold);display:block;margin-bottom:12px"></i>
                      <audio controls style="width:100%">
                        <source src="<?= htmlspecialchars($file['file_path']) ?>">
                      </audio>
                    </div>
                  <?php else: ?>
                    <div style="text-align:center">
                      <i class="fa-solid fa-file-lines" style="font-size:4rem;color:var(--gold)"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="media-footer">
                  <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-download"></i> Download
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      <?php endif; ?>

    </div>
  </div>
</div>

<!-- ═══ LIGHTBOX ═══ -->
<div id="lightbox" onclick="closeLightbox()">
  <button id="lightbox-close" onclick="closeLightbox()" title="Close (Esc)">
    <i class="fa-solid fa-xmark"></i>
  </button>
  <img id="lightbox-img" src="" alt="Full view">
  <div id="lightbox-caption">Click anywhere or press Esc to close</div>
</div>

<?php if ($is_owner && !$is_locked): ?>
<!-- ═══ SHARE MODAL ═══ -->
<div class="modal-overlay" id="modal-share">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Share Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-share')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" action="dashboard.php?action=share&tab=my">
      <div class="modal-body">
        <input type="hidden" name="capsule_id" value="<?= $capsule_id ?>">
        <div class="form-group">
          <label class="form-label">Username or Email of recipient</label>
          <input type="text" class="form-control" name="share_email" placeholder="friend or friend@example.com" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-share')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-share-nodes"></i> Share</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display = 'block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display = 'none'; }
function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow = 'hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow = ''; }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); }));
function openShareModal() { openModal('modal-share'); }

// ── Lightbox ──
function openLightbox(src) {
  const lb = document.getElementById('lightbox');
  document.getElementById('lightbox-img').src = src;
  lb.classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeLightbox() {
  document.getElementById('lightbox').classList.remove('active');
  document.body.style.overflow = '';
}

// Prevent closing when clicking the image itself
document.getElementById('lightbox-img').addEventListener('click', e => e.stopPropagation());

// Close on Escape key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeLightbox();
});
</script>
</body>
</html>