<?php
// user/create_capsule.php

// ══════════════════════════════════════════════════════════════
// SQL MIGRATION — run this once if you haven't already:
//
//   ALTER TABLE capsules ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
//
// (Most setups already have this column. Skip if it exists.)
// ══════════════════════════════════════════════════════════════

session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$success = $error = "";
$edit_mode  = false;
$edit_cap   = null;
$edit_cap_id = null;

// Unread notifications count
$stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt_notif->execute([':uid' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

// Fetch all other active users for sharing
$stmt_users = $pdo->prepare("SELECT id, username FROM users WHERE id != :uid AND status = 'active' AND role = 'user'");
$stmt_users->execute([':uid' => $user_id]);
$all_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// ── CHECK IF WE ARE IN EDIT MODE ────────────────────────────
if (isset($_GET['edit'])) {
    $edit_cap_id = (int)$_GET['edit'];
    $stmt_edit = $pdo->prepare(
        "SELECT * FROM capsules WHERE id = :id AND user_id = :uid LIMIT 1"
    );
    $stmt_edit->execute([':id' => $edit_cap_id, ':uid' => $user_id]);
    $edit_cap = $stmt_edit->fetch(PDO::FETCH_ASSOC);

    if (!$edit_cap) {
        header("Location: dashboard.php");
        exit();
    }

    $sealed_at   = strtotime($edit_cap['created_at']);
    $edit_cutoff = $sealed_at + (24 * 3600);
    if (time() > $edit_cutoff) {
        header("Location: dashboard.php?error=edit_expired");
        exit();
    }
    $edit_mode = true;
}

// ── HANDLE CREATE / EDIT FORM SUBMISSION ────────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title         = trim($_POST['title']         ?? '');
    $description   = trim($_POST['description']   ?? '');
    $category      = $_POST['category']           ?? 'Other';
    $open_date     = $_POST['open_date']          ?? '';
    $privacy_level = $_POST['privacy_level']      ?? 'private';
    $is_edit       = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';
    $post_cap_id   = (int)($_POST['capsule_id']   ?? 0);

    // Files to delete (edit mode)
    $delete_file_ids = isset($_POST['delete_file_ids']) ? array_map('intval', (array)$_POST['delete_file_ids']) : [];

    if (!$title || !$open_date) {
        $error = "Title and unlock date are required.";
        if ($is_edit) $edit_mode = true;
    } elseif (strtotime($open_date) <= time()) {
        $error = "Unlock date must be in the future.";
        if ($is_edit) $edit_mode = true;
    } elseif ($privacy_level === 'shared' && empty($_POST['shared_users'])) {
        $error = "You selected Shared — please tag at least one person before sealing.";
        if ($is_edit) $edit_mode = true;
    } else {

        // ── EDIT EXISTING CAPSULE ──────────────────────────
        if ($is_edit && $post_cap_id > 0) {

            $stmt_chk = $pdo->prepare("SELECT created_at, cover_image FROM capsules WHERE id = :id AND user_id = :uid");
            $stmt_chk->execute([':id' => $post_cap_id, ':uid' => $user_id]);
            $chk = $stmt_chk->fetch(PDO::FETCH_ASSOC);

            if (!$chk || time() > strtotime($chk['created_at']) + 86400) {
                $error = "Edit window has expired. This capsule is now permanently sealed.";
            } else {

                // ── DELETE MARKED FILES ────────────────────
                if (!empty($delete_file_ids)) {
                    $placeholders = implode(',', array_fill(0, count($delete_file_ids), '?'));
                    $stmt_get_files = $pdo->prepare(
                        "SELECT id, file_path FROM capsule_files WHERE capsule_id = ? AND id IN ($placeholders)"
                    );
                    $stmt_get_files->execute(array_merge([$post_cap_id], $delete_file_ids));
                    $files_to_delete = $stmt_get_files->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($files_to_delete as $ftd) {
                        if ($ftd['file_path'] && file_exists($ftd['file_path'])) {
                            @unlink($ftd['file_path']);
                        }
                        $pdo->prepare("DELETE FROM capsule_files WHERE id = ? AND capsule_id = ?")
                            ->execute([$ftd['id'], $post_cap_id]);
                    }
                }

                $cover_image_path = $chk['cover_image'];

                if (!empty($_FILES['cover_image']['tmp_name'])) {
                    $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                        $dir = '../assets/uploads/';
                        if (!is_dir($dir)) mkdir($dir, 0755, true);
                        if ($chk['cover_image'] && file_exists($chk['cover_image'])) @unlink($chk['cover_image']);
                        $cover_name       = 'cover_' . uniqid('', true) . '.' . $ext;
                        $cover_image_path = $dir . $cover_name;
                        move_uploaded_file($_FILES['cover_image']['tmp_name'], $cover_image_path);
                    }
                }

                $pdo->prepare(
                    "UPDATE capsules SET title=:title, description=:desc, category=:cat,
                     open_date=:date, privacy_level=:priv, cover_image=:cover
                     WHERE id=:id AND user_id=:uid"
                )->execute([
                    ':title' => $title, ':desc'  => $description, ':cat'  => $category,
                    ':date'  => $open_date, ':priv' => $privacy_level,
                    ':cover' => $cover_image_path, ':id' => $post_cap_id, ':uid' => $user_id,
                ]);

                if (!empty($_FILES['capsule_files']['name'][0])) {
                    $allowed = ['jpg','jpeg','png','gif','webp','mp4','mov','avi','mp3','wav','pdf','doc','docx','txt'];
                    $dir = '../assets/uploads/';
                    foreach ($_FILES['capsule_files']['tmp_name'] as $i => $tmp) {
                        if (!$tmp || $_FILES['capsule_files']['error'][$i] != 0) continue;
                        $ext = strtolower(pathinfo($_FILES['capsule_files']['name'][$i], PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowed)) continue;
                        $ftype = 'document';
                        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) $ftype = 'image';
                        elseif (in_array($ext, ['mp4','mov','avi']))           $ftype = 'video';
                        elseif (in_array($ext, ['mp3','wav']))                 $ftype = 'audio';
                        $fname = 'cap_' . $post_cap_id . '_' . uniqid('', true) . '.' . $ext;
                        if (move_uploaded_file($tmp, $dir . $fname)) {
                            $pdo->prepare("INSERT INTO capsule_files (capsule_id, file_path, file_type, file_size) VALUES (:cid,:path,:type,:size)")
                                ->execute([':cid' => $post_cap_id, ':path' => $dir . $fname, ':type' => $ftype, ':size' => $_FILES['capsule_files']['size'][$i]]);
                        }
                    }
                }

                if ($privacy_level == 'shared' && !empty($_POST['shared_users'])) {
                    $pdo->prepare("DELETE FROM capsule_shares WHERE capsule_id = :cid")->execute([':cid' => $post_cap_id]);
                    foreach ($_POST['shared_users'] as $friend_id) {
                        $pdo->prepare("INSERT INTO capsule_shares (capsule_id, shared_with_user_id) VALUES (:cid,:fid)")
                            ->execute([':cid' => $post_cap_id, ':fid' => $friend_id]);
                    }
                }

                log_activity($pdo, $user_id, "Edited Time Capsule ID: $post_cap_id within 24hr window.");
                header("Location: dashboard.php?success=edited");
                exit();
            }

        } else {
            // ── CREATE NEW CAPSULE ─────────────────────────
            $share_link       = uniqid('vault_');
            $cover_image_path = null;

            if (!empty($_FILES['cover_image']['tmp_name'])) {
                $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                    $dir = '../assets/uploads/';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    $cover_name       = 'cover_' . uniqid('', true) . '.' . $ext;
                    $cover_image_path = $dir . $cover_name;
                    move_uploaded_file($_FILES['cover_image']['tmp_name'], $cover_image_path);
                }
            }

            try {
                $pdo->prepare(
                    "INSERT INTO capsules (user_id, title, description, category, open_date, privacy_level, cover_image, share_link)
                     VALUES (:uid, :title, :desc, :cat, :date, :priv, :cover, :share)"
                )->execute([
                    ':uid'   => $user_id,   ':title' => $title,       ':desc'  => $description,
                    ':cat'   => $category,  ':date'  => $open_date,   ':priv'  => $privacy_level,
                    ':cover' => $cover_image_path,                    ':share' => $share_link,
                ]);
                $capsule_id = $pdo->lastInsertId();

                log_activity($pdo, $user_id, "Sealed a new Time Capsule: $title");

                if ($privacy_level == 'shared' && !empty($_POST['shared_users'])) {
                    foreach ($_POST['shared_users'] as $friend_id) {
                        $pdo->prepare("INSERT INTO capsule_shares (capsule_id, shared_with_user_id) VALUES (:cid, :fid)")
                            ->execute([':cid' => $capsule_id, ':fid' => $friend_id]);
                        $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (:fid, :msg)")
                            ->execute([':fid' => $friend_id, ':msg' => $_SESSION['username'] . " shared a new Time Capsule with you: '$title'"]);
                    }
                }

                if (!empty($_FILES['capsule_files']['name'][0])) {
                    $allowed = ['jpg','jpeg','png','gif','webp','mp4','mov','avi','mp3','wav','pdf','doc','docx','txt'];
                    $dir = '../assets/uploads/';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    foreach ($_FILES['capsule_files']['tmp_name'] as $i => $tmp) {
                        if (!$tmp || $_FILES['capsule_files']['error'][$i] != 0) continue;
                        $ext = strtolower(pathinfo($_FILES['capsule_files']['name'][$i], PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowed)) continue;
                        $ftype = 'document';
                        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) $ftype = 'image';
                        elseif (in_array($ext, ['mp4','mov','avi']))           $ftype = 'video';
                        elseif (in_array($ext, ['mp3','wav']))                 $ftype = 'audio';
                        $fname = 'cap_' . $capsule_id . '_' . uniqid('', true) . '.' . $ext;
                        if (move_uploaded_file($tmp, $dir . $fname)) {
                            $pdo->prepare("INSERT INTO capsule_files (capsule_id, file_path, file_type, file_size) VALUES (:cid, :path, :type, :size)")
                                ->execute([':cid' => $capsule_id, ':path' => $dir . $fname, ':type' => $ftype, ':size' => $_FILES['capsule_files']['size'][$i]]);
                        }
                    }
                }

                header("Location: dashboard.php?success=sealed");
                exit();

            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

// If in edit mode, re-fetch capsule data
if ($edit_mode && $edit_cap) {
    $sealed_at   = strtotime($edit_cap['created_at']);
    $edit_cutoff = $sealed_at + 86400;
    $time_left   = $edit_cutoff - time();
    $hrs_left    = floor($time_left / 3600);
    $min_left    = floor(($time_left % 3600) / 60);

    $stmt_existing_files = $pdo->prepare("SELECT * FROM capsule_files WHERE capsule_id = :cid");
    $stmt_existing_files->execute([':cid' => $edit_cap['id']]);
    $existing_files = $stmt_existing_files->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $edit_mode ? 'Edit Capsule' : 'Create Capsule' ?> | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>

    .create-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 22px;
      align-items: start;
    }
    @media (max-width: 760px) { .create-grid { grid-template-columns: 1fr; } }

    .edit-banner {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px 20px;
      background: linear-gradient(90deg, rgba(212,175,55,.12), rgba(212,175,55,.04));
      border: 1px solid var(--gold-border);
      border-left: 4px solid var(--gold);
      border-radius: var(--radius);
      margin-bottom: 20px;
    }
    .edit-banner-icon { font-size: 1.4rem; color: var(--gold); flex-shrink: 0; }
    .edit-banner-title { font-weight: 700; color: var(--text-primary); font-size: 14px; margin-bottom: 2px; }
    .edit-banner-sub   { font-size: 12px; color: var(--text-muted); }
    .edit-countdown {
      margin-left: auto; flex-shrink: 0;
      font-size: 1.4rem; font-weight: 800;
      color: var(--gold); font-family: var(--ff-display, monospace);
      letter-spacing: 1px;
    }

    .upload-zone {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
      border: 2px dashed var(--border-soft);
      border-radius: var(--radius);
      padding: 28px 20px;
      cursor: pointer;
      transition: border-color .2s, background .2s;
      text-align: center;
      width: 100%;
      box-sizing: border-box;
    }
    .upload-zone:hover { border-color: var(--gold); background: var(--gold-dim); }
    .upload-zone i    { font-size: 1.8rem; color: var(--gold); display: block; }
    .upload-zone span { font-size: 13px; color: var(--text-muted); display: block; }
    .upload-zone small { font-size: 11px; color: var(--text-muted); opacity: .7; display: block; }

    .cover-preview-wrap {
      position: relative;
      margin-top: 12px;
      border-radius: var(--radius-sm);
      overflow: hidden;
      border: 1px solid var(--border-soft);
    }
    .cover-preview-wrap img {
      width: 100%;
      height: 140px;
      object-fit: cover;
      display: block;
    }
    .cover-preview-remove {
      position: absolute;
      top: 6px; right: 6px;
      background: rgba(0,0,0,.65);
      color: #fff;
      border: none; border-radius: 50%;
      width: 26px; height: 26px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 12px;
      transition: background .15s;
    }
    .cover-preview-remove:hover { background: #e53e3e; }

    .file-preview-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 12px;
      background: var(--bg-primary);
      border: 1px solid var(--border-soft);
      border-radius: 6px;
      margin-bottom: 6px;
      font-size: 13px;
      color: var(--text-secondary);
    }
    .file-preview-item i { color: var(--gold); font-size: 14px; flex-shrink: 0; }
    .file-preview-item .fname { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .file-preview-item .fsize { font-size: 11px; color: var(--text-muted); flex-shrink: 0; }

    /* Existing files (edit mode) */
    .existing-file-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 12px;
      background: var(--bg-primary);
      border: 1px solid var(--border-soft);
      border-radius: 6px;
      margin-bottom: 6px;
      font-size: 13px;
      color: var(--text-secondary);
      transition: opacity .2s, border-color .2s;
    }
    .existing-file-item.marked-delete {
      opacity: .45;
      border-color: #ef4444;
      background: rgba(239,68,68,.04);
    }
    .existing-file-item i { color: var(--gold); font-size: 14px; flex-shrink: 0; }
    .existing-file-item .ef-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .existing-file-badge { font-size: 10px; background: var(--gold-dim); color: var(--gold); border: 1px solid var(--gold-border); padding: 2px 7px; border-radius: 10px; font-weight: 700; flex-shrink: 0; }

    /* Delete file button */
    .file-delete-btn {
      background: none;
      border: 1px solid var(--border-soft);
      color: var(--text-muted);
      border-radius: 50%;
      width: 24px; height: 24px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 11px; flex-shrink: 0;
      transition: background .15s, color .15s, border-color .15s;
    }
    .file-delete-btn:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
    .file-delete-btn.undo { background: rgba(212,175,55,.15); color: var(--gold); border-color: var(--gold-border); }
    .file-delete-btn.undo:hover { background: var(--gold); color: #000; }

    .privacy-opt {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 12px;
      border-radius: 7px;
      cursor: pointer;
      transition: background .15s;
      margin-bottom: 4px;
    }
    .privacy-opt:hover { background: var(--gold-dim); }
    .privacy-opt input[type="radio"] { margin-top: 3px; accent-color: var(--gold); flex-shrink: 0; }
    .privacy-opt-label { font-weight: 700; font-size: 13.5px; color: var(--text-primary); }
    .privacy-opt-desc  { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
    @keyframes shake {
      0%,100% { transform: translateX(0); }
      20%      { transform: translateX(-6px); }
      40%      { transform: translateX(6px); }
      60%      { transform: translateX(-4px); }
      80%      { transform: translateX(4px); }
    }

    .tag-list-item {
      display: flex; align-items: center; gap: 12px;
      padding: 10px 18px; cursor: pointer; transition: background .12s;
    }
    .tag-list-item:hover { background: var(--gold-dim); }
    .tag-list-item.selected { background: rgba(212,175,55,.06); }
    .tli-avatar {
      width: 38px; height: 38px; border-radius: 50%;
      background: linear-gradient(135deg, var(--gold), #9a6e1a);
      display: flex; align-items: center; justify-content: center;
      font-size: 15px; font-weight: 800; color: #000; flex-shrink: 0;
    }
    .tli-name { font-size: 13.5px; font-weight: 700; color: var(--text-primary); }
    .tli-sub  { font-size: 11px; color: var(--text-muted); margin-top: 1px; }
    .tli-check {
      width: 22px; height: 22px; border-radius: 50%;
      border: 2px solid var(--border-soft);
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0; color: transparent; transition: all .15s;
    }
    .tag-list-item.selected .tli-check {
      background: var(--gold); border-color: var(--gold); color: #000;
    }
    .tagged-chip-sm {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 3px 8px 3px 5px; background: var(--gold); color: #000;
      border-radius: 20px; font-size: 11.5px; font-weight: 700;
      animation: chip-pop .15s ease;
    }
    @keyframes chip-pop {
      from { transform: scale(.7); opacity: 0; }
      to   { transform: scale(1);  opacity: 1; }
    }
    .tagged-chip-sm-av {
      width: 16px; height: 16px; border-radius: 50%;
      background: rgba(0,0,0,.2);
      display: flex; align-items: center; justify-content: center;
      font-size: 9px; font-weight: 900;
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
        <a href="create_capsule.php" class="nav-item active"><i class="fa-solid fa-plus-circle"></i> Create Capsule</a>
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
      <div class="topbar-title"><?= $edit_mode ? 'Edit Capsule' : 'Create Capsule' ?></div>
      <div class="topbar-right"><?= htmlspecialchars($_SESSION['username']) ?></div>
    </header>

    <div class="page-body">

      <?php if ($error): ?>
        <div class="alert alert-danger mb-16"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($edit_mode): ?>
        <div class="edit-banner">
          <div class="edit-banner-icon"><i class="fa-solid fa-pen-to-square"></i></div>
          <div>
            <div class="edit-banner-title">Editing within 24-hour window</div>
            <div class="edit-banner-sub">Once this window closes, the capsule is permanently sealed until its unlock date.</div>
          </div>
          <div class="edit-countdown" id="edit-countdown">
            <?= str_pad($hrs_left, 2, '0', STR_PAD_LEFT) ?><span style="font-size:.6em;opacity:.7">h</span>
            <?= str_pad($min_left, 2, '0', STR_PAD_LEFT) ?><span style="font-size:.6em;opacity:.7">m</span>
            00<span style="font-size:.6em;opacity:.7">s</span>
          </div>
        </div>
      <?php else: ?>
        <div class="page-hdr">
          <div><h2>Create Time Capsule</h2><p>Seal your memories for the future.</p></div>
        </div>
      <?php endif; ?>

      <form action="create_capsule.php<?= $edit_mode ? '?edit='.$edit_cap['id'] : '' ?>"
            method="POST" enctype="multipart/form-data">

        <?php if ($edit_mode): ?>
          <input type="hidden" name="is_edit" value="1">
          <input type="hidden" name="capsule_id" value="<?= $edit_cap['id'] ?>">
        <?php endif; ?>

        <!-- Container for delete_file_ids[] hidden inputs (populated by JS) -->
        <div id="delete-file-inputs"></div>

        <div class="create-grid">

          <!-- ════ LEFT COLUMN ════ -->
          <div style="display:flex;flex-direction:column;gap:18px">

            <!-- Capsule Details -->
            <div class="card">
              <div class="card-hdr"><div class="card-title"><i class="fa-solid fa-box-archive" style="color:var(--gold)"></i> Capsule Details</div></div>

              <div class="form-group">
                <label class="form-label">Title *</label>
                <input type="text" class="form-control" name="title"
                       placeholder="My graduation day…"
                       value="<?= $edit_mode ? htmlspecialchars($edit_cap['title']) : '' ?>" required>
              </div>

              <div class="form-group">
                <label class="form-label">Message / Description</label>
                <textarea class="form-control" name="description" rows="3"
                          placeholder="Write a note to the future..."><?= $edit_mode ? htmlspecialchars($edit_cap['description']) : '' ?></textarea>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                <div class="form-group" style="margin:0">
                  <label class="form-label">Category</label>
                  <select class="form-control" name="category">
                    <?php foreach (['Personal','Family','Graduation','Birthday','Anniversary','Career','Travel','Friendship','Other'] as $cat): ?>
                      <option <?= ($edit_mode && $edit_cap['category'] == $cat) ? 'selected' : '' ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="margin:0">
                  <label class="form-label">Unlock Date *</label>
                  <input type="date" class="form-control" name="open_date"
                         min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                         value="<?= $edit_mode ? htmlspecialchars($edit_cap['open_date']) : '' ?>" required>
                </div>
              </div>
            </div>

            <!-- Privacy -->
            <div class="card">
              <div class="card-hdr"><div class="card-title"><i class="fa-solid fa-shield-halved" style="color:var(--gold)"></i> Privacy</div></div>

              <?php foreach ([
                ['private', 'fa-lock',  'Private', 'Only you can see this capsule.'],
                ['shared',  'fa-users', 'Shared',  'Only users you invite can view this.'],
                ['public',  'fa-globe', 'Public',  'Visible to everyone in the public gallery.'],
              ] as [$v, $i, $l, $d]): ?>
              <label class="privacy-opt" id="priv-opt-<?= $v ?>">
                <input type="radio" name="privacy_level" value="<?= $v ?>"
                  id="radio-<?= $v ?>"
                  <?= ($edit_mode ? $edit_cap['privacy_level'] : 'private') == $v ? 'checked' : '' ?>
                  onchange="onPrivacyChange('<?= $v ?>')">
                <i class="fa-solid <?= $i ?>" style="color:var(--gold);width:16px;text-align:center;margin-top:2px"></i>
                <div style="flex:1">
                  <div class="privacy-opt-label"><?= $l ?></div>
                  <div class="privacy-opt-desc"><?= $d ?></div>
                  <?php if ($v == 'shared'): ?>
                    <div id="tagged-preview" style="display:flex;flex-wrap:wrap;gap:5px;margin-top:7px"></div>
                  <?php endif; ?>
                </div>
                <?php if ($v == 'shared'): ?>
                  <button type="button" id="tag-open-btn"
                          onclick="openTagPopup(event)"
                          style="display:none;margin-left:auto;padding:5px 10px;background:var(--gold);color:#000;border:none;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0">
                    <i class="fa-solid fa-user-plus"></i> Add People
                  </button>
                <?php endif; ?>
              </label>
              <?php endforeach; ?>

              <div id="tag-hidden-inputs"></div>
            </div>

            <!-- ══ TAG PEOPLE POPUP ══ -->
            <div id="tag-popup-backdrop"
                 style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:200;backdrop-filter:blur(2px)"
                 onclick="closeTagPopup()"></div>

            <div id="tag-popup"
                 style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%) scale(.95);
                        z-index:201;width:360px;max-width:94vw;
                        background:var(--bg-secondary);border:1px solid var(--gold-border);
                        border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.6);
                        overflow:hidden;transition:transform .18s,opacity .18s;opacity:0">

              <div style="display:flex;align-items:center;justify-content:space-between;
                          padding:16px 18px 12px;border-bottom:1px solid var(--border-soft)">
                <div>
                  <div style="font-size:15px;font-weight:800;color:var(--text-primary)">
                    <i class="fa-solid fa-user-group" style="color:var(--gold);margin-right:6px"></i>Tag People
                  </div>
                  <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px">
                    Select who can view this capsule
                  </div>
                </div>
                <button type="button" onclick="closeTagPopup()"
                        style="background:var(--bg-primary);border:1px solid var(--border-soft);
                               color:var(--text-muted);border-radius:50%;width:30px;height:30px;
                               cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </div>

              <div style="padding:12px 18px 8px">
                <div style="position:relative">
                  <i class="fa-solid fa-magnifying-glass"
                     style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                            color:var(--text-muted);font-size:12px"></i>
                  <input type="text" id="tag-search"
                         placeholder="Search by username…"
                         autocomplete="off"
                         oninput="filterTagList(this.value)"
                         style="width:100%;padding:9px 12px 9px 34px;
                                background:var(--bg-primary);border:1.5px solid var(--border-soft);
                                border-radius:8px;color:var(--text-primary);font-size:13px;
                                box-sizing:border-box;outline:none;transition:border-color .15s"
                         onfocus="this.style.borderColor='var(--gold)'"
                         onblur="this.style.borderColor='var(--border-soft)'">
                </div>
              </div>

              <div id="tag-user-list"
                   style="max-height:240px;overflow-y:auto;padding:4px 0 8px">
                <?php foreach ($all_users as $u): ?>
                  <div class="tag-list-item"
                       data-id="<?= $u['id'] ?>"
                       data-name="<?= htmlspecialchars($u['username']) ?>"
                       onclick="toggleTag(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['username'])) ?>')">
                    <div class="tli-avatar"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                    <div style="flex:1">
                      <div class="tli-name"><?= htmlspecialchars($u['username']) ?></div>
                      <div class="tli-sub">Vault Member</div>
                    </div>
                    <div class="tli-check" id="chk-<?= $u['id'] ?>">
                      <i class="fa-solid fa-check" style="font-size:10px"></i>
                    </div>
                  </div>
                <?php endforeach; ?>
                <div id="tag-no-results"
                     style="display:none;padding:16px;text-align:center;font-size:12.5px;color:var(--text-muted)">
                  <i class="fa-solid fa-user-slash" style="font-size:20px;margin-bottom:6px;display:block"></i>
                  No users found
                </div>
              </div>

              <div style="padding:12px 18px;border-top:1px solid var(--border-soft);
                          display:flex;align-items:center;justify-content:space-between;gap:10px">
                <span id="popup-tag-count" style="font-size:12.5px;color:var(--text-muted)">0 people selected</span>
                <button type="button" onclick="closeTagPopup()"
                        style="padding:8px 22px;background:var(--gold);color:#000;border:none;
                               border-radius:7px;font-size:13px;font-weight:700;cursor:pointer">
                  Done
                </button>
              </div>
            </div>

          </div>

          <!-- ════ RIGHT COLUMN ════ -->
          <div style="display:flex;flex-direction:column;gap:18px">

            <!-- Cover Image -->
            <div class="card">
              <div class="card-hdr">
                <div class="card-title"><i class="fa-solid fa-image" style="color:var(--gold)"></i> Cover Image</div>
                <span class="text-sm text-muted">Optional · JPG, PNG, WEBP</span>
              </div>

              <div id="cover-upload-zone">
                <label class="upload-zone" id="cover-label">
                  <i class="fa-solid fa-image"></i>
                  <span>Click to upload cover image</span>
                  <small>JPG, PNG, WEBP or GIF · Max 5 MB</small>
                  <input type="file" name="cover_image" accept="image/*"
                         style="display:none" onchange="previewCover(this)">
                </label>
              </div>

              <div class="cover-preview-wrap" id="cover-preview-wrap"
                   style="display:<?= ($edit_mode && $edit_cap['cover_image']) ? 'block' : 'none' ?>">
                <img id="cover-preview-img"
                     src="<?= ($edit_mode && $edit_cap['cover_image']) ? htmlspecialchars($edit_cap['cover_image']) : '' ?>"
                     alt="Cover preview">
                <button type="button" class="cover-preview-remove" onclick="removeCoverPreview()" title="Remove image">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </div>
            </div>

            <!-- Add Memories -->
            <div class="card">
              <div class="card-hdr">
                <div class="card-title"><i class="fa-solid fa-cloud-arrow-up" style="color:var(--gold)"></i> Add Memories</div>
                <span class="text-sm text-muted">Photos, videos, docs</span>
              </div>

              <label class="upload-zone">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <span>Click to select files</span>
                <small>Images · Videos · Audio · PDF · Docs</small>
                <input type="file" name="capsule_files[]" multiple
                       style="display:none" onchange="showFiles(this)">
              </label>

              <div id="file-list"></div>

              <!-- Existing files (edit mode) — with delete buttons -->
              <?php if ($edit_mode && !empty($existing_files)): ?>
                <div style="margin-top:12px;border-top:1px solid var(--border-soft);padding-top:12px">
                  <div style="font-size:11px;text-transform:uppercase;letter-spacing:.4px;color:var(--text-muted);font-weight:700;margin-bottom:8px">
                    Already in this capsule
                  </div>
                  <?php foreach ($existing_files as $ef): ?>
                    <?php
                      $ef_icon = ['image'=>'fa-image','video'=>'fa-film','audio'=>'fa-music','document'=>'fa-file-lines'][$ef['file_type']] ?? 'fa-file';
                      $ef_name = basename($ef['file_path']);
                    ?>
                    <div class="existing-file-item" id="ef-row-<?= $ef['id'] ?>">
                      <i class="fa-solid <?= $ef_icon ?>"></i>
                      <span class="ef-name"><?= htmlspecialchars($ef_name) ?></span>
                      <span class="existing-file-badge"><?= ucfirst($ef['file_type']) ?></span>
                      <!-- Delete / Undo button -->
                      <button type="button"
                              class="file-delete-btn"
                              id="ef-delbtn-<?= $ef['id'] ?>"
                              onclick="toggleDeleteFile(<?= $ef['id'] ?>)"
                              title="Remove this file">
                        <i class="fa-solid fa-trash-can"></i>
                      </button>
                    </div>
                  <?php endforeach; ?>
                  <p style="font-size:11px;color:var(--text-muted);margin-top:6px">
                    <i class="fa-solid fa-circle-info"></i> Click <i class="fa-solid fa-trash-can" style="font-size:10px"></i> to mark a file for removal. Click again to undo.
                  </p>
                </div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-full">
              <?php if ($edit_mode): ?>
                <i class="fa-solid fa-floppy-disk"></i> Save Changes
              <?php else: ?>
                <i class="fa-solid fa-lock"></i> Seal This Capsule
              <?php endif; ?>
            </button>

            <?php if ($edit_mode): ?>
              <a href="dashboard.php" class="btn btn-secondary btn-full" style="text-align:center">
                <i class="fa-solid fa-arrow-left"></i> Cancel — Back to Dashboard
              </a>
            <?php endif; ?>

          </div>

        </div>
      </form>

    </div>
  </div>
</div>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display = 'block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display = 'none'; }

// ── FORM SUBMIT VALIDATION ───────────────────────────────────
document.querySelector('form').addEventListener('submit', function(e) {
    const privacy = document.querySelector('input[name="privacy_level"]:checked')?.value;
    if (privacy === 'shared' && Object.keys(taggedUsers).length === 0) {
        e.preventDefault();
        const sharedOpt = document.getElementById('priv-opt-shared');
        sharedOpt.style.animation = 'none';
        sharedOpt.offsetHeight;
        sharedOpt.style.animation = 'shake .4s ease';
        openTagPopup();
        showSharedError();
    }
});

function showSharedError() {
    let err = document.getElementById('shared-tag-error');
    if (!err) {
        err = document.createElement('div');
        err.id = 'shared-tag-error';
        err.style.cssText = 'color:#f87171;font-size:12px;font-weight:600;margin-top:6px;display:flex;align-items:center;gap:5px';
        err.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Please tag at least one person for a Shared capsule.';
        document.getElementById('priv-opt-shared').appendChild(err);
    }
}

function clearSharedError() {
    const err = document.getElementById('shared-tag-error');
    if (err) err.remove();
}

// ── PRIVACY CHANGE ───────────────────────────────────────────
function onPrivacyChange(val) {
    const btn = document.getElementById('tag-open-btn');
    if (btn) btn.style.display = val === 'shared' ? 'inline-flex' : 'none';

    if (val === 'shared') {
        openTagPopup();
    } else {
        // Clear tagged users when switching away from Shared
        Object.keys(taggedUsers).forEach(id => {
            delete taggedUsers[id];
            document.getElementById(`chk-${id}`)?.closest('.tag-list-item')?.classList.remove('selected');
            removeHiddenInput(id);
        });
        renderTaggedPreview();
        updatePopupCount();
        // ✅ Always clear the error when switching to Private or Public
        clearSharedError();
    }
}

// ── TAG POPUP ────────────────────────────────────────────────
const taggedUsers = {};

function openTagPopup(e) {
    if (e) e.preventDefault();
    const backdrop = document.getElementById('tag-popup-backdrop');
    const popup    = document.getElementById('tag-popup');
    backdrop.style.display = 'block';
    popup.style.display    = 'block';
    requestAnimationFrame(() => {
        popup.style.transform = 'translate(-50%,-50%) scale(1)';
        popup.style.opacity   = '1';
    });
    setTimeout(() => document.getElementById('tag-search').focus(), 180);
}

function closeTagPopup() {
    const backdrop = document.getElementById('tag-popup-backdrop');
    const popup    = document.getElementById('tag-popup');
    popup.style.transform = 'translate(-50%,-50%) scale(.95)';
    popup.style.opacity   = '0';
    setTimeout(() => {
        popup.style.display    = 'none';
        backdrop.style.display = 'none';
        document.getElementById('tag-search').value = '';
        filterTagList('');
    }, 180);
}

function filterTagList(q) {
    const items     = document.querySelectorAll('.tag-list-item');
    const noResults = document.getElementById('tag-no-results');
    let visible = 0;
    items.forEach(item => {
        const name    = item.dataset.name.toLowerCase();
        const matched = !q || name.includes(q.toLowerCase());
        item.style.display = matched ? 'flex' : 'none';
        if (matched) visible++;
    });
    noResults.style.display = visible === 0 ? 'block' : 'none';
}

function toggleTag(id, name) {
    if (taggedUsers[id]) {
        delete taggedUsers[id];
        document.getElementById(`chk-${id}`)?.closest('.tag-list-item')?.classList.remove('selected');
        removeHiddenInput(id);
    } else {
        taggedUsers[id] = name;
        document.getElementById(`chk-${id}`)?.closest('.tag-list-item')?.classList.add('selected');
        addHiddenInput(id);
        clearSharedError(); // ✅ Clear error once someone is tagged
    }
    renderTaggedPreview();
    updatePopupCount();
}

function renderTaggedPreview() {
    const wrap = document.getElementById('tagged-preview');
    if (!wrap) return;
    wrap.innerHTML = '';
    Object.entries(taggedUsers).forEach(([id, name]) => {
        wrap.innerHTML += `
            <span class="tagged-chip-sm">
                <span class="tagged-chip-sm-av">${name.charAt(0).toUpperCase()}</span>
                ${name}
            </span>`;
    });
    const btn = document.getElementById('tag-open-btn');
    if (btn) {
        const n = Object.keys(taggedUsers).length;
        btn.innerHTML = n > 0
            ? `<i class="fa-solid fa-user-group"></i> ${n} tagged`
            : `<i class="fa-solid fa-user-plus"></i> Add People`;
    }
}

function updatePopupCount() {
    const n   = Object.keys(taggedUsers).length;
    const lbl = document.getElementById('popup-tag-count');
    if (lbl) lbl.textContent = n === 0 ? 'No one selected' : `${n} person${n > 1 ? 's' : ''} selected`;
}

function addHiddenInput(id) {
    const wrap = document.getElementById('tag-hidden-inputs');
    if (!wrap.querySelector(`input[value="${id}"]`)) {
        const inp = document.createElement('input');
        inp.type  = 'hidden';
        inp.name  = 'shared_users[]';
        inp.value = id;
        wrap.appendChild(inp);
    }
}

function removeHiddenInput(id) {
    const inp = document.querySelector(`#tag-hidden-inputs input[value="${id}"]`);
    if (inp) inp.remove();
}

// Show "Add People" button if Shared already selected on load
(function() {
    const btn = document.getElementById('tag-open-btn');
    const radio = document.getElementById('radio-shared');
    if (btn && radio && radio.checked) btn.style.display = 'inline-flex';
})();

// ── DELETE EXISTING FILES (edit mode) ────────────────────────
const markedForDelete = new Set(); // file IDs to delete

function toggleDeleteFile(fileId) {
    const row    = document.getElementById(`ef-row-${fileId}`);
    const btn    = document.getElementById(`ef-delbtn-${fileId}`);
    const wrap   = document.getElementById('delete-file-inputs');

    if (markedForDelete.has(fileId)) {
        // Undo deletion
        markedForDelete.delete(fileId);
        row.classList.remove('marked-delete');
        btn.classList.remove('undo');
        btn.title = 'Remove this file';
        btn.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
        // Remove the hidden input
        const inp = wrap.querySelector(`input[data-file-id="${fileId}"]`);
        if (inp) inp.remove();
    } else {
        // Mark for deletion
        markedForDelete.add(fileId);
        row.classList.add('marked-delete');
        btn.classList.add('undo');
        btn.title = 'Undo removal';
        btn.innerHTML = '<i class="fa-solid fa-rotate-left"></i>';
        // Add hidden input
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'delete_file_ids[]';
        inp.value = fileId;
        inp.setAttribute('data-file-id', fileId);
        wrap.appendChild(inp);
    }
}

// ── COVER IMAGE PREVIEW ──────────────────────────────────────
function previewCover(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('cover-preview-img').src = e.target.result;
        document.getElementById('cover-preview-wrap').style.display = 'block';
        document.getElementById('cover-upload-zone').style.display  = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}

function removeCoverPreview() {
    const fileInput = document.querySelector('input[name="cover_image"]');
    if (fileInput) fileInput.value = '';
    document.getElementById('cover-preview-wrap').style.display = 'none';
    document.getElementById('cover-upload-zone').style.display  = 'block';
    document.getElementById('cover-preview-img').src = '';
}

// ── FILE LIST DISPLAY ────────────────────────────────────────
function showFiles(input) {
    const el = document.getElementById('file-list');
    el.innerHTML = '';
    if (!input.files.length) return;
    const icons = {image:'fa-image',video:'fa-film',audio:'fa-music',application:'fa-file-pdf',text:'fa-file-lines'};
    for (const f of input.files) {
        const icon = icons[f.type.split('/')[0]] || 'fa-file';
        const size = f.size < 1048576
            ? (f.size / 1024).toFixed(1) + ' KB'
            : (f.size / 1048576).toFixed(1) + ' MB';
        el.innerHTML += `
            <div class="file-preview-item">
                <i class="fa-solid ${icon}"></i>
                <span class="fname">${f.name}</span>
                <span class="fsize">${size}</span>
            </div>`;
    }
}

// ── LIVE COUNTDOWN (edit mode) ────────────────────────────────
<?php if ($edit_mode): ?>
let secondsLeft = <?= $time_left ?>;
const countdownEl = document.getElementById('edit-countdown');

function updateCountdown() {
    if (secondsLeft <= 0) {
        countdownEl.textContent = 'EXPIRED';
        countdownEl.style.color = '#ef4444';
        document.querySelector('button[type="submit"]').disabled = true;
        document.querySelector('button[type="submit"]').textContent = 'Edit window closed';
        return;
    }
    const h = Math.floor(secondsLeft / 3600);
    const m = Math.floor((secondsLeft % 3600) / 60);
    const s = secondsLeft % 60;
    countdownEl.innerHTML =
        String(h).padStart(2,'0') + '<span style="font-size:.6em;opacity:.7">h</span> ' +
        String(m).padStart(2,'0') + '<span style="font-size:.6em;opacity:.7">m</span> ' +
        String(s).padStart(2,'0') + '<span style="font-size:.6em;opacity:.7">s</span>';
    secondsLeft--;
}
updateCountdown();
setInterval(updateCountdown, 1000);
<?php endif; ?>
</script>
</body>
</html>