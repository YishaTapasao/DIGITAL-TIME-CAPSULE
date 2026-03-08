<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') { header("Location: ../login.php"); exit(); }
require '../includes/db_connect.php';

$uid     = $_SESSION['user_id'];
$success = $error = "";
$action  = $_GET['action'] ?? '';
$tab     = $_GET['tab']    ?? 'my';

// ── CREATE ─────────────────────────────────────────────────
if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $category = $_POST['category'] ?? 'Other';
    $open_date= $_POST['open_date'] ?? '';
    $privacy  = $_POST['privacy_level'] ?? 'private';

    if (!$title || !$open_date) {
        $error = "Title and unlock date are required."; $tab = 'create';
    } elseif (strtotime($open_date) <= time()) {
        $error = "Unlock date must be in the future."; $tab = 'create';
    } else {
        $share_link = 'vault_' . uniqid('', true);
        $cover_path = null;

        if (!empty($_FILES['cover_image']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                $dir = '../assets/uploads/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $fname = 'cover_' . uniqid('',true) . '.' . $ext;
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $dir.$fname))
                    $cover_path = '../assets/uploads/' . $fname;
            }
        }

        $pdo->prepare(
            "INSERT INTO capsules (user_id,title,description,category,open_date,privacy_level,cover_image,share_link)
             VALUES (:uid,:title,:desc,:cat,:date,:priv,:cover,:share)"
        )->execute([
            ':uid'=>$uid, ':title'=>$title, ':desc'=>$desc, ':cat'=>$category,
            ':date'=>$open_date, ':priv'=>$privacy, ':cover'=>$cover_path, ':share'=>$share_link
        ]);
        $cap_id = $pdo->lastInsertId();

        if (!empty($_FILES['capsule_files']['name'][0])) {
            $allowed = ['jpg','jpeg','png','gif','webp','mp4','mov','mp3','wav','pdf','doc','docx','txt'];
            $dir = '../assets/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            foreach ($_FILES['capsule_files']['tmp_name'] as $i => $tmp) {
                if (!$tmp) continue;
                $ext = strtolower(pathinfo($_FILES['capsule_files']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) continue;
                $size  = $_FILES['capsule_files']['size'][$i];
                $mime  = mime_content_type($tmp);
                $ftype = str_starts_with($mime,'image/') ? 'image' : (str_starts_with($mime,'video/') ? 'video' : (str_starts_with($mime,'audio/') ? 'audio' : 'document'));
                $fname = 'cap_'.$cap_id.'_'.uniqid('',true).'.'.$ext;
                if (move_uploaded_file($tmp, $dir.$fname))
                    $pdo->prepare("INSERT INTO capsule_files (capsule_id,file_path,file_type,file_size) VALUES (:cid,:path,:type,:size)")
                        ->execute([':cid'=>$cap_id, ':path'=>'../assets/uploads/'.$fname, ':type'=>$ftype, ':size'=>$size]);
            }
        }
        log_activity($pdo, $uid, "Sealed a new Time Capsule: $title");
        $success = "Time Capsule sealed successfully!"; $tab = 'my';
    }
}

// ── DELETE ─────────────────────────────────────────────────
if ($action == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $chk = $pdo->prepare("SELECT id FROM capsules WHERE id=:id AND user_id=:uid");
    $chk->execute([':id'=>$id, ':uid'=>$uid]);
    if ($chk->rowCount() > 0) {
        $pdo->prepare("DELETE FROM capsules WHERE id=:id")->execute([':id'=>$id]);
        log_activity($pdo, $uid, "Deleted Time Capsule ID: $id");
        $success = "Capsule deleted.";
    }
    $tab = 'my';
}

// ── SHARE ──────────────────────────────────────────────────
if ($action == 'share' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $cap_id     = (int)($_POST['capsule_id'] ?? 0);
    $share_with = trim($_POST['share_email'] ?? '');
    $tgt = $pdo->prepare("SELECT id, username FROM users WHERE email=:e OR username=:e");
    $tgt->execute([':e'=>$share_with]);
    $tgt_user = $tgt->fetch(PDO::FETCH_ASSOC);

    if (!$tgt_user)                  { $error = "No user found with that username or email."; }
    elseif ($tgt_user['id'] == $uid) { $error = "You cannot share with yourself."; }
    else {
        $ex = $pdo->prepare("SELECT id FROM capsule_shares WHERE capsule_id=:cid AND shared_with_user_id=:uid");
        $ex->execute([':cid'=>$cap_id, ':uid'=>$tgt_user['id']]);
        if ($ex->rowCount() > 0) { $error = "Already shared with that user."; }
        else {
            $pdo->prepare("INSERT INTO capsule_shares (capsule_id,shared_with_user_id) VALUES (:cid,:uid)")
                ->execute([':cid'=>$cap_id, ':uid'=>$tgt_user['id']]);
            $title_row = $pdo->prepare("SELECT title FROM capsules WHERE id=:id");
            $title_row->execute([':id'=>$cap_id]);
            $ctitle = $title_row->fetchColumn();
            $pdo->prepare("INSERT INTO notifications (user_id,message) VALUES (:uid,:msg)")
                ->execute([':uid'=>$tgt_user['id'], ':msg'=>$_SESSION['username']." shared a Time Capsule with you: '$ctitle'"]);
            $success = "Capsule shared with ".htmlspecialchars($tgt_user['username'])."!";
        }
    }
    $tab = 'my';
}

// ── REPORT ─────────────────────────────────────────────────
if ($action == 'report' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $cap_id = (int)($_POST['capsule_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    if ($reason) {
        $pdo->prepare("INSERT INTO reports (capsule_id,reported_by,reason) VALUES (:cid,:uid,:reason)")
            ->execute([':cid'=>$cap_id, ':uid'=>$uid, ':reason'=>$reason]);
        log_activity($pdo, $uid, "Submitted a report for Capsule ID: $cap_id");
        $success = "Report submitted.";
    }
    $tab = 'public';
}

// ── MARK NOTIF READ ─────────────────────────────────────────
if ($action == 'read_notif' && isset($_GET['id'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=:id AND user_id=:uid")
        ->execute([':id'=>(int)$_GET['id'], ':uid'=>$uid]);
    header("Location: dashboard.php?tab=notifs"); exit();
}

// ── FETCH DATA ─────────────────────────────────────────────
$my_caps = $pdo->prepare(
    "SELECT c.*, (SELECT COUNT(*) FROM capsule_files cf WHERE cf.capsule_id=c.id) AS file_count
     FROM capsules c WHERE c.user_id=:uid ORDER BY c.created_at DESC"
);
$my_caps->execute([':uid'=>$uid]);
$my_capsules = $my_caps->fetchAll(PDO::FETCH_ASSOC);

$shared_q = $pdo->prepare(
    "SELECT c.*, u.username AS owner_name,
            (SELECT COUNT(*) FROM capsule_files cf WHERE cf.capsule_id=c.id) AS file_count
     FROM capsules c
     JOIN capsule_shares cs ON cs.capsule_id=c.id
     JOIN users u ON u.id=c.user_id
     WHERE cs.shared_with_user_id=:uid ORDER BY c.created_at DESC"
);
$shared_q->execute([':uid'=>$uid]);
$shared_capsules = $shared_q->fetchAll(PDO::FETCH_ASSOC);

$public_capsules = $pdo->query(
    "SELECT c.*, u.username AS owner_name FROM capsules c JOIN users u ON u.id=c.user_id
     WHERE c.privacy_level='public' ORDER BY c.created_at DESC LIMIT 20"
)->fetchAll(PDO::FETCH_ASSOC);

$notif_q = $pdo->prepare("SELECT * FROM notifications WHERE user_id=:uid ORDER BY created_at DESC LIMIT 15");
$notif_q->execute([':uid'=>$uid]);
$notifications = $notif_q->fetchAll(PDO::FETCH_ASSOC);
$unread_count  = count(array_filter($notifications, fn($n) => !$n['is_read']));

$total_caps  = count($my_capsules);
$opened_caps = count(array_filter($my_capsules, fn($c) => strtotime($c['open_date']) <= time()));
$sealed_caps = $total_caps - $opened_caps;
$total_files = array_sum(array_column($my_capsules, 'file_count'));

function cd_str($open_date) {
    $diff = strtotime($open_date) - time();
    if ($diff <= 0) return null;
    $d = floor($diff/86400); $h = floor(($diff%86400)/3600); $m = floor(($diff%3600)/60);
    return $d > 0 ? "{$d}d {$h}h" : ($h > 0 ? "{$h}h {$m}m" : "{$m}m");
}

$page_titles = ['my'=>'My Capsules','create'=>'Create Capsule','shared'=>'Shared With Me','public'=>'Public Gallery','notifs'=>'Notifications'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_titles[$tab] ?? 'My Vault' ?> | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    .create-grid { display:grid; grid-template-columns:1fr 1fr; gap:22px; align-items:start; }
    @media(max-width:760px){.create-grid{grid-template-columns:1fr;}}
  </style>
</head>
<body>
<div class="app-layout">
  <div id="overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99" onclick="closeSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-mark"><i class="fa-solid fa-hourglass-half"></i></div>
      <div><div class="logo-text">TimeCapsule</div><div class="logo-sub">Memory Vault</div></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Vault</div>
        <a href="?tab=my"     class="nav-item <?= $tab=='my'    ?'active':'' ?>"><i class="fa-solid fa-box-archive"></i> My Capsules</a>
        <a href="?tab=create" class="nav-item <?= $tab=='create'?'active':'' ?>"><i class="fa-solid fa-plus-circle"></i> Create Capsule</a>
        <a href="?tab=shared" class="nav-item <?= $tab=='shared'?'active':'' ?>"><i class="fa-solid fa-share-nodes"></i> Shared With Me</a>
        <a href="?tab=public" class="nav-item <?= $tab=='public'?'active':'' ?>"><i class="fa-solid fa-globe"></i> Public Gallery</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Account</div>
        <a href="?tab=notifs" class="nav-item <?= $tab=='notifs'?'active':'' ?>">
          <i class="fa-solid fa-bell"></i> Notifications
          <?php if ($unread_count > 0): ?><span class="badge badge-red" style="margin-left:auto;font-size:9px"><?= $unread_count ?></span><?php endif; ?>
        </a>
        <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
        <div><div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div><div class="user-role">Vault Owner</div></div>
      </div>
    </div>
  </aside>

  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title"><?= $page_titles[$tab] ?? 'My Vault' ?></div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>
    <div class="page-body">

      <?php if ($success): ?><div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger  mb-16"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <?php /* ══ MY CAPSULES ══ */ if ($tab == 'my'): ?>
      <div class="page-hdr">
        <div><h2>My Capsules</h2><p><?= $total_caps ?> capsule<?= $total_caps!=1?'s':'' ?> in your vault</p></div>
        <div class="page-hdr-actions"><a href="?tab=create" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Capsule</a></div>
      </div>
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon si-gold"><i class="fa-solid fa-box-archive"></i></div><div><div class="stat-val"><?= $total_caps ?></div><div class="stat-label">Total</div></div></div>
        <div class="stat-card"><div class="stat-icon si-orange"><i class="fa-solid fa-lock"></i></div><div><div class="stat-val"><?= $sealed_caps ?></div><div class="stat-label">Sealed</div></div></div>
        <div class="stat-card"><div class="stat-icon si-green"><i class="fa-solid fa-lock-open"></i></div><div><div class="stat-val"><?= $opened_caps ?></div><div class="stat-label">Opened</div></div></div>
        <div class="stat-card"><div class="stat-icon si-blue"><i class="fa-solid fa-paperclip"></i></div><div><div class="stat-val"><?= $total_files ?></div><div class="stat-label">Files</div></div></div>
      </div>
      <?php if (empty($my_capsules)): ?>
        <div class="card"><div class="empty-state"><i class="fa-solid fa-box-open"></i><h3>No capsules yet</h3><p>Seal your first memory.</p><a href="?tab=create" class="btn btn-primary" style="margin-top:8px">Create Your First Capsule</a></div></div>
      <?php else: ?>
      <div class="capsules-grid">
        <?php foreach ($my_capsules as $cap):
          $open = strtotime($cap['open_date']) <= time();
          $cd   = cd_str($cap['open_date']);
          [$pb,$pi,$pl] = [
            'public'  => ['badge-green','fa-globe', 'Public'],
            'shared'  => ['badge-blue', 'fa-users', 'Shared'],
            'private' => ['badge-gray', 'fa-lock',  'Private'],
          ][$cap['privacy_level']] ?? ['badge-gray','fa-lock','Private'];
        ?>
        <div class="capsule-card" onclick="openDetail(<?= $cap['id'] ?>, true)">
          <?php if ($cap['cover_image']): ?><img src="<?= htmlspecialchars($cap['cover_image']) ?>" class="capsule-cover" alt="">
          <?php else: ?><div class="capsule-cover-blank"><i class="fa-solid fa-box-archive"></i></div><?php endif; ?>
          <div class="capsule-body">
            <div><div class="capsule-title"><?= htmlspecialchars($cap['title']) ?></div><div class="capsule-meta"><?= htmlspecialchars($cap['category']) ?> · <?= $cap['file_count'] ?> file<?= $cap['file_count']!=1?'s':'' ?></div></div>
            <div class="capsule-badges">
              <span class="badge <?= $pb ?>"><i class="fa-solid <?= $pi ?>"></i> <?= $pl ?></span>
              <span class="badge <?= $open?'badge-green':'badge-gold' ?>"><i class="fa-solid <?= $open?'fa-lock-open':'fa-lock' ?>"></i> <?= $open?'Opened':'Sealed' ?></span>
            </div>
          </div>
          <div class="capsule-footer">
            <span class="countdown-label <?= !$cd?'opened':'' ?>"><i class="fa-solid <?= $cd?'fa-clock':'fa-lock-open' ?>"></i> <?= $cd ? 'Opens in '.$cd : 'Ready!' ?></span>
            <span><?= date('M j, Y', strtotime($cap['open_date'])) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php /* ══ CREATE ══ */ elseif ($tab == 'create'): ?>
      <div class="page-hdr"><div><h2>Create Time Capsule</h2><p>Seal your memories for the future.</p></div></div>
      <form action="?tab=create&action=create" method="POST" enctype="multipart/form-data">
        <div class="create-grid">
          <div style="display:flex;flex-direction:column;gap:18px">
            <div class="card">
              <div class="card-hdr"><div class="card-title">Capsule Details</div></div>
              <div class="form-group"><label class="form-label">Title *</label><input type="text" class="form-control" name="title" placeholder="My graduation day…" required></div>
              <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3" placeholder="What is this capsule about?"></textarea></div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                <div class="form-group" style="margin:0"><label class="form-label">Category</label>
                  <select class="form-control" name="category">
                    <?php foreach (['Personal','Family','Graduation','Birthday','Anniversary','Career','Travel','Friendship','Other'] as $cat): ?>
                    <option><?= $cat ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="margin:0"><label class="form-label">Unlock Date *</label>
                  <input type="date" class="form-control" name="open_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-hdr"><div class="card-title">Privacy</div></div>
              <?php foreach ([
                ['public', 'fa-globe', 'Public',  'Visible to everyone in the public gallery.'],
                ['shared', 'fa-users', 'Shared',  'Only users you invite can view this.'],
                ['private','fa-lock',  'Private', 'Only you can see this capsule.'],
              ] as [$v,$i,$l,$d]): ?>
              <label class="privacy-opt">
                <input type="radio" name="privacy_level" value="<?= $v ?>" <?= $v=='private'?'checked':'' ?>>
                <i class="fa-solid <?= $i ?>" style="color:var(--gold);width:16px;text-align:center"></i>
                <div><div class="privacy-opt-label"><?= $l ?></div><div class="privacy-opt-desc"><?= $d ?></div></div>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;gap:18px">
            <div class="card">
              <div class="card-hdr"><div class="card-title">Cover Image</div><span class="text-sm text-muted">Optional</span></div>
              <label class="upload-zone">
                <i class="fa-solid fa-image"></i><span>Click to upload cover image</span>
                <input type="file" name="cover_image" accept="image/*" style="display:none" onchange="previewCover(this)">
              </label>
              <img id="cover-preview" style="display:none;width:100%;border-radius:var(--radius-sm);margin-top:10px;max-height:130px;object-fit:cover" alt="">
            </div>
            <div class="card">
              <div class="card-hdr"><div class="card-title">Add Files</div><span class="text-sm text-muted">Photos, videos, docs</span></div>
              <label class="upload-zone">
                <i class="fa-solid fa-cloud-arrow-up"></i><span>Click to select files</span>
                <input type="file" name="capsule_files[]" multiple style="display:none" onchange="showFiles(this)">
              </label>
              <div id="file-list" style="margin-top:10px"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-full"><i class="fa-solid fa-lock"></i> Seal This Capsule</button>
          </div>
        </div>
      </form>

      <?php /* ══ SHARED ══ */ elseif ($tab == 'shared'): ?>
      <div class="page-hdr"><div><h2>Shared With Me</h2><p>Capsules others have shared with you.</p></div></div>
      <?php if (empty($shared_capsules)): ?>
        <div class="card"><div class="empty-state"><i class="fa-solid fa-share-nodes"></i><h3>Nothing shared yet</h3><p>No one has shared a capsule with you.</p></div></div>
      <?php else: ?>
      <div class="capsules-grid">
        <?php foreach ($shared_capsules as $cap): $open=strtotime($cap['open_date'])<=time(); $cd=cd_str($cap['open_date']); ?>
        <div class="capsule-card" onclick="openDetail(<?= $cap['id'] ?>, false)">
          <?php if ($cap['cover_image']): ?><img src="<?= htmlspecialchars($cap['cover_image']) ?>" class="capsule-cover" alt="">
          <?php else: ?><div class="capsule-cover-blank"><i class="fa-solid fa-share-nodes"></i></div><?php endif; ?>
          <div class="capsule-body">
            <div><div class="capsule-title"><?= htmlspecialchars($cap['title']) ?></div><div class="capsule-meta">by <?= htmlspecialchars($cap['owner_name']) ?> · <?= $cap['file_count'] ?> files</div></div>
            <div class="capsule-badges">
              <span class="badge badge-blue"><i class="fa-solid fa-users"></i> Shared</span>
              <span class="badge <?= $open?'badge-green':'badge-gold' ?>"><i class="fa-solid <?= $open?'fa-lock-open':'fa-lock' ?>"></i> <?= $open?'Opened':'Sealed' ?></span>
            </div>
          </div>
          <div class="capsule-footer">
            <span class="countdown-label <?= !$cd?'opened':'' ?>"><?= $cd?'Opens in '.$cd:'Ready!' ?></span>
            <span><?= date('M j, Y', strtotime($cap['open_date'])) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php /* ══ PUBLIC ══ */ elseif ($tab == 'public'): ?>
      <div class="page-hdr"><div><h2>Public Gallery</h2><p>Capsules shared with the world.</p></div></div>
      <?php if (empty($public_capsules)): ?>
        <div class="card"><div class="empty-state"><i class="fa-solid fa-globe"></i><h3>No public capsules yet</h3></div></div>
      <?php else: ?>
      <div class="capsules-grid">
        <?php foreach ($public_capsules as $cap): $open=strtotime($cap['open_date'])<=time(); $cd=cd_str($cap['open_date']); ?>
        <div class="capsule-card" onclick="openDetail(<?= $cap['id'] ?>, false)">
          <?php if ($cap['cover_image']): ?><img src="<?= htmlspecialchars($cap['cover_image']) ?>" class="capsule-cover" alt="">
          <?php else: ?><div class="capsule-cover-blank"><i class="fa-solid fa-globe"></i></div><?php endif; ?>
          <div class="capsule-body">
            <div><div class="capsule-title"><?= htmlspecialchars($cap['title']) ?></div><div class="capsule-meta">by <?= htmlspecialchars($cap['owner_name']) ?></div></div>
            <div class="capsule-badges">
              <span class="badge badge-green"><i class="fa-solid fa-globe"></i> Public</span>
              <span class="badge <?= $open?'badge-green':'badge-gold' ?>"><i class="fa-solid <?= $open?'fa-lock-open':'fa-lock' ?>"></i> <?= $open?'Open':'Sealed' ?></span>
            </div>
          </div>
          <div class="capsule-footer">
            <span class="countdown-label <?= !$cd?'opened':'' ?>"><?= $cd?'Opens in '.$cd:'Ready!' ?></span>
            <span><?= date('M j, Y', strtotime($cap['open_date'])) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php /* ══ NOTIFICATIONS ══ */ elseif ($tab == 'notifs'): ?>
      <div class="page-hdr"><div><h2>Notifications</h2><p><?= $unread_count ?> unread</p></div></div>
      <div class="card">
        <?php if (empty($notifications)): ?>
          <div class="empty-state"><i class="fa-solid fa-bell-slash"></i><h3>No notifications</h3><p>You're all caught up!</p></div>
        <?php else: ?>
        <?php foreach ($notifications as $n): ?>
        <div class="<?= !$n['is_read']?'notif-unread':'' ?>" style="display:flex;align-items:flex-start;gap:12px;padding:14px 2px;border-bottom:1px solid var(--border-soft)">
          <div style="width:30px;height:30px;background:var(--gold-dim);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:11px;flex-shrink:0;margin-top:2px"><i class="fa-solid fa-bell"></i></div>
          <div style="flex:1">
            <div style="font-size:13px;<?= !$n['is_read']?'font-weight:600':'' ?>"><?= htmlspecialchars($n['message']) ?></div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:3px"><?= date('M j, Y · h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php if (!$n['is_read']): ?>
            <a href="?tab=notifs&action=read_notif&id=<?= $n['id'] ?>" class="btn btn-secondary btn-sm" style="flex-shrink:0">Mark Read</a>
          <?php else: ?><span class="badge badge-gray" style="flex-shrink:0">Read</span><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<!-- ═══ DETAIL MODAL ═══ -->
<div class="modal-overlay" id="modal-detail">
  <div class="modal" style="max-width:560px">
    <div class="modal-header">
      <div class="modal-title" id="detail-title">Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-detail')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="detail-body"></div>
    <div class="modal-footer" id="detail-footer"></div>
  </div>
</div>

<!-- ═══ SHARE MODAL ═══ -->
<div class="modal-overlay" id="modal-share">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Share Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-share')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" action="?tab=my&action=share">
      <div class="modal-body">
        <input type="hidden" name="action" value="share">
        <input type="hidden" name="capsule_id" id="share-id">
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

<!-- ═══ REPORT MODAL ═══ -->
<div class="modal-overlay" id="modal-report">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Report Capsule</div>
      <button class="modal-close" onclick="closeModal('modal-report')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" action="?tab=public&action=report">
      <div class="modal-body">
        <input type="hidden" name="action" value="report">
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
const MY_UID = <?= $uid ?>;
const CAPS   = <?= json_encode(array_merge($my_capsules, $shared_capsules, $public_capsules)) ?>;

function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display='block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display='none';  }
function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) closeModal(m.id); }));

function openDetail(id, isOwner) {
  const cap  = CAPS.find(c => c.id == id); if (!cap) return;
  const open = new Date(cap.open_date) <= new Date();
  const diff = new Date(cap.open_date) - new Date();
  const d=Math.floor(diff/86400000), h=Math.floor((diff%86400000)/3600000), m=Math.floor((diff%3600000)/60000);
  const cd = diff > 0 ? (d>0?`${d}d ${h}h`:h>0?`${h}h ${m}m`:`${m}m`) : null;
  const privMeta = {public:['badge-green','fa-globe','Public'],shared:['badge-blue','fa-users','Shared'],private:['badge-gray','fa-lock','Private']}[cap.privacy_level]||['badge-gray','fa-lock','Private'];

  document.getElementById('detail-title').textContent = cap.title;
  document.getElementById('detail-body').innerHTML = `
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">
      <span class="badge ${privMeta[0]}"><i class="fa-solid ${privMeta[1]}"></i> ${privMeta[2]}</span>
      <span class="badge ${open?'badge-green':'badge-gold'}"><i class="fa-solid ${open?'fa-lock-open':'fa-lock'}"></i> ${open?'Opened':'Sealed'}</span>
      <span class="badge badge-gray"><i class="fa-solid fa-calendar"></i> ${new Date(cap.open_date).toLocaleDateString('en-US',{year:'numeric',month:'short',day:'numeric'})}</span>
    </div>
    ${cap.description?`<p style="color:var(--text-secondary);font-size:13.5px;margin-bottom:14px;line-height:1.65">${cap.description}</p>`:''}
    ${!open?`<div style="text-align:center;padding:20px;background:var(--gold-dim);border:1px solid var(--gold-border);border-radius:var(--radius);margin-bottom:14px">
      <div style="font-size:28px;color:var(--gold);margin-bottom:6px"><i class="fa-solid fa-lock"></i></div>
      <div style="font-family:var(--ff-display);font-size:24px;color:var(--gold);font-weight:700">${cd}</div>
      <div style="font-size:11.5px;color:var(--text-muted);margin-top:4px">until this capsule opens</div>
    </div>`:''}
    <div style="font-size:12px;color:var(--text-muted)">Category: <strong style="color:var(--text-secondary)">${cap.category}</strong> &nbsp;·&nbsp; Files: <strong style="color:var(--text-secondary)">${cap.file_count}</strong></div>`;

  const footer = document.getElementById('detail-footer');
  footer.innerHTML = '';
  if (isOwner && cap.user_id == MY_UID) {
    footer.innerHTML += `<button class="btn btn-secondary btn-sm" onclick="openShareModal(${id})"><i class="fa-solid fa-share-nodes"></i> Share</button>`;
    footer.innerHTML += `<a href="?tab=my&action=delete&id=${id}" class="btn btn-danger btn-sm" onclick="return confirm('Delete this capsule?')"><i class="fa-solid fa-trash"></i> Delete</a>`;
  } else {
    footer.innerHTML += `<button class="btn btn-danger btn-sm" onclick="openReportModal(${id})"><i class="fa-solid fa-flag"></i> Report</button>`;
  }
  footer.innerHTML += `<button class="btn btn-secondary btn-sm" onclick="closeModal('modal-detail')">Close</button>`;
  openModal('modal-detail');
}

function openShareModal(id) { closeModal('modal-detail'); document.getElementById('share-id').value=id; openModal('modal-share'); }
function openReportModal(id){ closeModal('modal-detail'); document.getElementById('report-id').value=id; openModal('modal-report'); }

function previewCover(input) {
  const img = document.getElementById('cover-preview');
  if (input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.style.display='block'; }
}
function showFiles(input) {
  const el = document.getElementById('file-list'); el.innerHTML='';
  const icons = {image:'fa-image',video:'fa-film',audio:'fa-music',application:'fa-file-pdf',text:'fa-file-lines'};
  for (const f of input.files) {
    const icon = icons[f.type.split('/')[0]] || 'fa-file';
    const size = f.size<1048576?(f.size/1024).toFixed(1)+' KB':(f.size/1048576).toFixed(1)+' MB';
    el.innerHTML += `<div class="file-preview-item"><i class="fa-solid ${icon}"></i><span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${f.name}</span><span style="color:var(--text-muted);font-size:11px">${size}</span></div>`;
  }
}
</script>
</body>
</html>
