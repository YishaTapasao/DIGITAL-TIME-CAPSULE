<?php
// user/account_settings.php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id    = $_SESSION['user_id'];
$success    = $error = "";
$active_tab = $_GET['tab'] ?? 'profile';

// ── Always re-fetch user fresh ────────────────────────────────
function fetchUser($pdo, $uid) {
    $s = $pdo->prepare("SELECT * FROM users WHERE id = :uid LIMIT 1");
    $s->execute([':uid' => $uid]);
    return $s->fetch(PDO::FETCH_ASSOC);
}
$user = fetchUser($pdo, $user_id);

// Unread notifications
$stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmt_notif->execute([':uid' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

// ── UPLOAD AVATAR ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_avatar') {
    if (!empty($_FILES['avatar']['tmp_name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed)) {
            $error = "Invalid file type. Only JPG, PNG, WEBP or GIF allowed.";
        } elseif ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            $error = "File too large. Max 5 MB.";
        } else {
            $abs_dir = dirname(__DIR__) . '/assets/uploads/avatars/';
            if (!is_dir($abs_dir)) mkdir($abs_dir, 0755, true);
            if (!empty($user['profile_picture'])) {
                $old = dirname(__DIR__) . '/' . $user['profile_picture'];
                if (file_exists($old)) @unlink($old);
            }
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $db_path  = 'assets/uploads/avatars/' . $filename;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $abs_dir . $filename)) {
                $pdo->prepare("UPDATE users SET profile_picture = :p WHERE id = :uid")
                    ->execute([':p' => $db_path, ':uid' => $user_id]);
                $success = "Profile picture updated!";
                $user    = fetchUser($pdo, $user_id);
            } else {
                $error = "Upload failed. Make sure assets/uploads/avatars/ is writable.";
            }
        }
    } else {
        $error = "No file received. Please try again.";
    }
    $active_tab = 'profile';
}

// ── REMOVE AVATAR ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_avatar') {
    if (!empty($user['profile_picture'])) {
        $old = dirname(__DIR__) . '/' . $user['profile_picture'];
        if (file_exists($old)) @unlink($old);
    }
    $pdo->prepare("UPDATE users SET profile_picture = NULL WHERE id = :uid")->execute([':uid' => $user_id]);
    $success = "Profile picture removed.";
    $user    = fetchUser($pdo, $user_id);
    $active_tab = 'profile';
}

// ── UPDATE PERSONAL INFO ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_info') {
    $first       = trim($_POST['first_name']    ?? '');
    $last        = trim($_POST['last_name']     ?? '');
    $email       = trim($_POST['email']         ?? '');
    $phone       = trim($_POST['phone']         ?? '');
    $bio         = trim($_POST['bio']           ?? '');
    $gender      = trim($_POST['gender']        ?? '');
    $birthday    = trim($_POST['birthday']      ?? '');
    $location    = trim($_POST['location']      ?? '');
    $website     = trim($_POST['website']       ?? '');
    $relationship= trim($_POST['relationship_status'] ?? '');

    if (!$email) {
        $error = "Email is required.";
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e AND id != :uid");
        $chk->execute([':e' => $email, ':uid' => $user_id]);
        if ($chk->rowCount()) {
            $error = "That email is already used by another account.";
        } else {
            $pdo->prepare(
                "UPDATE users SET
                    first_name=:fn, last_name=:ln, email=:em, phone=:ph, bio=:bio,
                    gender=:gender, birthday=:bday, location=:loc,
                    website=:web, relationship_status=:rel
                 WHERE id=:uid"
            )->execute([
                ':fn'  => $first,    ':ln'  => $last,     ':em'  => $email,
                ':ph'  => $phone,    ':bio' => $bio,       ':gender' => $gender,
                ':bday'=> $birthday, ':loc' => $location,  ':web' => $website,
                ':rel' => $relationship,                    ':uid' => $user_id,
            ]);
            $success = "Profile updated successfully!";
            $user    = fetchUser($pdo, $user_id);
        }
    }
    $active_tab = 'profile';
}

// ── CHANGE PASSWORD ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $cur  = $_POST['current_password']  ?? '';
    $new  = $_POST['new_password']      ?? '';
    $conf = $_POST['confirm_password']  ?? '';
    if (!password_verify($cur, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new) < 8) {
        $error = "New password must be at least 8 characters.";
    } elseif ($new !== $conf) {
        $error = "Passwords do not match.";
    } else {
        $pdo->prepare("UPDATE users SET password=:pw WHERE id=:uid")
            ->execute([':pw' => password_hash($new, PASSWORD_DEFAULT), ':uid' => $user_id]);
        $success = "Password changed successfully!";
        $user    = fetchUser($pdo, $user_id);
    }
    $active_tab = 'password';
}

// ── Avatar display URL ────────────────────────────────────────
$avatar_url = !empty($user['profile_picture'])
    ? '../' . ltrim($user['profile_picture'], '/')
    : null;

$initials = strtoupper(substr($user['username'] ?? 'U', 0, 1));

// ── Compute age from birthday ────────────────────────────────
$age = null;
if (!empty($user['birthday'])) {
    $bday = new DateTime($user['birthday']);
    $now  = new DateTime();
    $age  = $bday->diff($now)->y;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Settings | TimeCapsule</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    .settings-wrap {
      display: grid;
      grid-template-columns: 280px 1fr;
      gap: 24px;
      align-items: start;
    }
    @media (max-width: 860px) { .settings-wrap { grid-template-columns: 1fr; } }

    /* ── Left panel ── */
    .settings-panel {
      background: var(--bg-secondary);
      border: 1px solid var(--border-soft);
      border-radius: var(--radius);
      overflow: hidden;
      position: sticky;
      top: 20px;
    }
    .avatar-section {
      display: flex; flex-direction: column; align-items: center;
      padding: 32px 20px 24px;
      border-bottom: 1px solid var(--border-soft);
      background: linear-gradient(160deg, rgba(212,175,55,.08) 0%, transparent 65%);
    }

    /* Avatar */
    .avatar-menu-wrap { position: relative; display: inline-block; }
    .avatar-wrap {
      width: 100px; height: 100px; border-radius: 50%;
      border: 3px solid var(--gold); overflow: hidden; position: relative;
      display: flex; align-items: center; justify-content: center;
      background: linear-gradient(135deg, var(--gold), #9a6e1a);
      font-size: 2.6rem; font-weight: 900; color: #000; flex-shrink: 0;
    }
    .avatar-wrap img { width:100%; height:100%; object-fit:cover; display:block; }

    /* Profile info under avatar */
    .avatar-name { font-size: 16px; font-weight: 800; color: var(--text-primary); margin-top: 12px; text-align:center; }
    .avatar-handle { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
    .avatar-meta-row {
      display: flex; align-items: center; gap: 6px;
      font-size: 11.5px; color: var(--text-muted); margin-top: 6px;
    }
    .avatar-meta-row i { color: var(--gold); font-size: 11px; }

    /* Camera badge */
    .avatar-cam-btn {
      position: absolute; bottom: 2px; right: 2px;
      width: 30px; height: 30px;
      background: var(--gold); border: 2px solid var(--bg-secondary);
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 12px; color: #000;
      transition: transform .15s, box-shadow .15s; z-index: 2;
    }
    .avatar-cam-btn:hover { transform: scale(1.1); box-shadow: 0 2px 12px rgba(212,175,55,.55); }

    /* Dropdown */
    .avatar-dropdown {
      position: absolute; top: calc(100% + 10px); left: 50%;
      transform: translateX(-50%) scale(.95); transform-origin: top center;
      background: var(--bg-secondary); border: 1px solid var(--gold-border);
      border-radius: 10px; box-shadow: 0 12px 40px rgba(0,0,0,.5);
      min-width: 190px; z-index: 100; overflow: hidden;
      opacity: 0; pointer-events: none;
      transition: opacity .18s, transform .18s;
    }
    .avatar-dropdown.open { opacity:1; pointer-events:all; transform:translateX(-50%) scale(1); }
    .avatar-dd-item {
      display: flex; align-items: center; gap: 10px; padding: 11px 16px;
      font-size: 13px; font-weight: 600; color: var(--text-secondary);
      cursor: pointer; border: none; background: none;
      width: 100%; text-align: left; text-decoration: none;
      transition: background .12s, color .12s;
    }
    .avatar-dd-item:hover { background: var(--gold-dim); color: var(--text-primary); }
    .avatar-dd-item i { width: 15px; text-align: center; color: var(--gold); }
    .avatar-dd-item.danger { color: #ef4444; }
    .avatar-dd-item.danger i { color: #ef4444; }
    .avatar-dd-item.danger:hover { background: rgba(239,68,68,.08); }
    .avatar-dd-divider { height: 1px; background: var(--border-soft); }

    @keyframes spin { to { transform: rotate(360deg); } }
    .upload-spinner {
      display: none; position: absolute; inset: 0; border-radius: 50%;
      border: 3px solid rgba(255,255,255,.1); border-top-color: var(--gold);
      animation: spin .7s linear infinite;
    }

    /* Nav */
    .settings-nav { padding: 8px 0 12px; }
    .settings-nav-item {
      display: flex; align-items: center; gap: 12px; padding: 11px 20px;
      font-size: 13.5px; font-weight: 600; color: var(--text-secondary);
      cursor: pointer; border: none; background: none;
      width: 100%; text-align: left; text-decoration: none;
      transition: background .15s, color .15s;
      border-left: 3px solid transparent;
    }
    .settings-nav-item:hover { background: var(--gold-dim); color: var(--text-primary); }
    .settings-nav-item.active { background: rgba(212,175,55,.09); color: var(--gold); border-left-color: var(--gold); }
    .settings-nav-item i { width: 16px; text-align: center; font-size: 14px; }
    .nav-section-label {
      font-size: 10px; text-transform: uppercase; letter-spacing: .6px;
      color: var(--text-muted); font-weight: 700;
      padding: 10px 20px 4px; margin-top: 4px;
    }

    /* ── Right panel ── */
    .settings-content { display: flex; flex-direction: column; gap: 20px; }
    .settings-section { display: none; }
    .settings-section.active { display: flex; flex-direction: column; gap: 20px; }

    /* Form grids */
    .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .form-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }
    @media (max-width: 600px) {
      .form-grid-2 { grid-template-columns: 1fr; }
      .form-grid-3 { grid-template-columns: 1fr 1fr; }
    }

    /* Section divider inside card */
    .form-section-title {
      font-size: 11px; text-transform: uppercase; letter-spacing: .5px;
      color: var(--text-muted); font-weight: 700;
      padding-bottom: 10px; margin-bottom: 4px;
      border-bottom: 1px solid var(--border-soft);
      display: flex; align-items: center; gap: 8px;
    }
    .form-section-title i { color: var(--gold); }

    /* Gender radio buttons */
    .gender-opts { display: flex; gap: 10px; flex-wrap: wrap; }
    .gender-opt  {
      display: flex; align-items: center; gap: 8px;
      padding: 9px 16px;
      border: 1.5px solid var(--border-soft);
      border-radius: 8px; cursor: pointer;
      font-size: 13px; font-weight: 600; color: var(--text-secondary);
      transition: border-color .15s, background .15s, color .15s;
      flex: 1; min-width: 90px; justify-content: center;
    }
    .gender-opt input { display: none; }
    .gender-opt:has(input:checked) {
      border-color: var(--gold);
      background: var(--gold-dim);
      color: var(--gold);
    }
    .gender-opt i { font-size: 14px; }

    /* Password */
    .pw-field-wrap { position: relative; }
    .pw-toggle-btn {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      background: none; border: none; color: var(--text-muted);
      cursor: pointer; font-size: 13px; padding: 0; transition: color .15s;
    }
    .pw-toggle-btn:hover { color: var(--gold); }
    .pw-strength-bar  { height: 4px; border-radius: 2px; background: var(--border-soft); overflow: hidden; margin-top: 6px; }
    .pw-strength-fill { height: 100%; width: 0%; border-radius: 2px; transition: width .3s, background .3s; }
    .pw-strength-lbl  { font-size: 11px; margin-top: 4px; }

    /* Danger zone */
    .danger-zone {
      border: 1px solid rgba(239,68,68,.25); border-left: 4px solid #ef4444;
      border-radius: var(--radius); background: rgba(239,68,68,.04); padding: 20px;
    }
    .danger-zone h4 { color: #ef4444; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; margin: 0 0 6px; }
    .danger-zone p  { font-size: 12.5px; color: var(--text-muted); margin: 0 0 14px; }

    /* Info badge chips in left panel */
    .profile-badge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 4px 10px; font-size: 11px; font-weight: 600;
      background: var(--bg-primary); border: 1px solid var(--border-soft);
      border-radius: 20px; color: var(--text-muted); margin: 2px;
    }
    .profile-badge i { color: var(--gold); font-size: 10px; }
    .profile-badges-wrap { display: flex; flex-wrap: wrap; justify-content: center; margin-top: 10px; gap: 4px; }

    /* Lightbox */
    .photo-lightbox {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.9); z-index: 500;
      align-items: center; justify-content: center;
      backdrop-filter: blur(6px);
    }
    .photo-lightbox.open { display: flex; }
    .photo-lightbox img {
      max-width: 85vw; max-height: 85vh; border-radius: 12px;
      border: 3px solid var(--gold-border);
      box-shadow: 0 20px 80px rgba(0,0,0,.7); object-fit: contain;
    }
    .lb-close {
      position: absolute; top: 20px; right: 24px;
      background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2);
      color: #fff; border-radius: 50%; width: 40px; height: 40px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 16px; transition: background .15s;
    }
    .lb-close:hover { background: rgba(255,255,255,.25); }
    .lb-no-photo { display: flex; flex-direction: column; align-items: center; gap: 14px; }
    .lb-big-initial {
      width: 160px; height: 160px; border-radius: 50%;
      background: linear-gradient(135deg, var(--gold), #9a6e1a);
      display: flex; align-items: center; justify-content: center;
      font-size: 5rem; font-weight: 900; color: #000;
      border: 4px solid rgba(212,175,55,.4);
    }
    .lb-no-photo p { color: rgba(255,255,255,.5); font-size: 13px; margin: 0; }
  </style>
</head>
<body>
<div class="app-layout">
  <div id="overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:99" onclick="closeSidebar()"></div>

  <!-- SIDEBAR -->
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
        <a href="account_settings.php" class="nav-item active"><i class="fa-solid fa-gear"></i> Account Settings</a>
        <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar" style="overflow:hidden;display:flex;align-items:center;justify-content:center">
          <?php if ($avatar_url): ?>
            <img src="<?= htmlspecialchars($avatar_url) ?>?v=<?= time() ?>"
                 style="width:100%;height:100%;object-fit:cover;border-radius:50%" alt="">
          <?php else: ?>
            <?= $initials ?>
          <?php endif; ?>
        </div>
        <div>
          <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
          <div class="user-role">Vault Owner</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-content">
    <header class="topbar">
      <button class="sidebar-toggle" onclick="openSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="topbar-title">Account Settings</div>
      <div class="topbar-right"><?= htmlspecialchars($user['username']) ?></div>
    </header>

    <div class="page-body">

      <?php if ($success): ?>
        <div class="alert alert-success mb-16"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger mb-16"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="settings-wrap">

        <!-- ════ LEFT PANEL ════ -->
        <div class="settings-panel">

          <div class="avatar-section">

            <!-- Hidden upload form -->
            <form method="POST" enctype="multipart/form-data" id="avatar-form">
              <input type="hidden" name="action" value="upload_avatar">
              <input type="file" id="avatar-input" name="avatar"
                     accept="image/jpeg,image/png,image/webp,image/gif"
                     style="display:none" onchange="submitAvatarForm()">
            </form>

            <!-- Avatar + badge + dropdown -->
            <div class="avatar-menu-wrap" id="avatar-menu-wrap">
              <div class="avatar-wrap" id="avatar-wrap">
                <?php if ($avatar_url): ?>
                  <img src="<?= htmlspecialchars($avatar_url) ?>?v=<?= time() ?>"
                       id="avatar-img" alt="Profile">
                <?php else: ?>
                  <span id="avatar-initial"><?= $initials ?></span>
                <?php endif; ?>
                <div class="upload-spinner" id="upload-spinner"></div>
              </div>
              <button type="button" class="avatar-cam-btn" onclick="toggleAvatarMenu(event)">
                <i class="fa-solid fa-camera"></i>
              </button>
              <div class="avatar-dropdown" id="avatar-dropdown">
                <button type="button" class="avatar-dd-item" onclick="viewPhoto()">
                  <i class="fa-solid fa-eye"></i> View Profile Photo
                </button>
                <div class="avatar-dd-divider"></div>
                <button type="button" class="avatar-dd-item" onclick="changePhoto()">
                  <i class="fa-solid fa-camera"></i> Change Photo
                </button>
                <?php if ($avatar_url): ?>
                  <div class="avatar-dd-divider"></div>
                  <form method="POST" style="margin:0">
                    <input type="hidden" name="action" value="remove_avatar">
                    <button type="submit" class="avatar-dd-item danger"
                            onclick="return confirm('Remove your profile photo?')">
                      <i class="fa-solid fa-trash-can"></i> Remove Photo
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

            <!-- Name & handle -->
            <div class="avatar-name">
              <?php
                $full = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                echo $full ? htmlspecialchars($full) : htmlspecialchars($user['username']);
              ?>
            </div>
            <div class="avatar-handle">@<?= htmlspecialchars($user['username']) ?></div>

            <!-- Quick info badges -->
            <div class="profile-badges-wrap">
              <?php if (!empty($user['gender'])): ?>
                <span class="profile-badge">
                  <i class="fa-solid <?= $user['gender']==='Male' ? 'fa-mars' : ($user['gender']==='Female' ? 'fa-venus' : 'fa-genderless') ?>"></i>
                  <?= htmlspecialchars($user['gender']) ?>
                </span>
              <?php endif; ?>
              <?php if ($age !== null): ?>
                <span class="profile-badge"><i class="fa-solid fa-cake-candles"></i> <?= $age ?> yrs</span>
              <?php endif; ?>
              <?php if (!empty($user['location'])): ?>
                <span class="profile-badge"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($user['location']) ?></span>
              <?php endif; ?>
              <?php if (!empty($user['relationship_status'])): ?>
                <span class="profile-badge"><i class="fa-solid fa-heart"></i> <?= htmlspecialchars($user['relationship_status']) ?></span>
              <?php endif; ?>
            </div>

          </div>

          <!-- Nav -->
          <nav class="settings-nav">
            <div class="nav-section-label">Profile</div>
            <button class="settings-nav-item <?= $active_tab==='profile'   ? 'active':'' ?>" onclick="switchTab('profile')">
              <i class="fa-solid fa-user"></i> Personal Information
            </button>
            <button class="settings-nav-item <?= $active_tab==='about'     ? 'active':'' ?>" onclick="switchTab('about')">
              <i class="fa-solid fa-circle-info"></i> About Me
            </button>
            <div class="nav-section-label">Security</div>
            <button class="settings-nav-item <?= $active_tab==='password'  ? 'active':'' ?>" onclick="switchTab('password')">
              <i class="fa-solid fa-lock"></i> Login &amp; Password
            </button>

          </nav>

        </div>
        <!-- end left panel -->

        <!-- ════ RIGHT PANEL ════ -->
        <div class="settings-content">

          <!-- ── Tab: Personal Information ── -->
          <div class="settings-section <?= $active_tab==='profile' ? 'active':'' ?>" id="tab-profile">
            <div class="card">
              <div class="card-hdr">
                <div class="card-title"><i class="fa-solid fa-user" style="color:var(--gold)"></i> Personal Information</div>
              </div>

              <form method="POST">
                <input type="hidden" name="action" value="update_info">
                <!-- Keep about fields so they don't get blanked -->
                <input type="hidden" name="gender"              value="<?= htmlspecialchars($user['gender'] ?? '') ?>">
                <input type="hidden" name="birthday"            value="<?= htmlspecialchars($user['birthday'] ?? '') ?>">
                <input type="hidden" name="location"            value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                <input type="hidden" name="website"             value="<?= htmlspecialchars($user['website'] ?? '') ?>">
                <input type="hidden" name="relationship_status" value="<?= htmlspecialchars($user['relationship_status'] ?? '') ?>">

                <!-- Name -->
                <div class="form-section-title"><i class="fa-solid fa-id-card"></i> Basic Info</div>
                <div class="form-grid-2" style="margin-bottom:16px">
                  <div class="form-group" style="margin:0">
                    <label class="form-label">First Name</label>
                    <input type="text" class="form-control" name="first_name"
                           placeholder="First name"
                           value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
                  </div>
                  <div class="form-group" style="margin:0">
                    <label class="form-label">Last Name</label>
                    <input type="text" class="form-control" name="last_name"
                           placeholder="Last name"
                           value="<?= htmlspecialchars($user['last_name'] ?? '') ?>">
                  </div>
                </div>

                <!-- Username (locked) -->
                <div class="form-group">
                  <label class="form-label">Username</label>
                  <input type="text" class="form-control"
                         value="<?= htmlspecialchars($user['username']) ?>"
                         disabled style="opacity:.5;cursor:not-allowed">
                  <small style="font-size:11px;color:var(--text-muted);margin-top:4px;display:block">
                    <i class="fa-solid fa-circle-info"></i> Username cannot be changed.
                  </small>
                </div>

                <!-- Contact -->
                <div class="form-section-title" style="margin-top:8px"><i class="fa-solid fa-address-book"></i> Contact</div>
                <div class="form-group">
                  <label class="form-label">Email Address *</label>
                  <div style="position:relative">
                    <input type="email" class="form-control" name="email"
                           placeholder="your@email.com"
                           value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                           required style="padding-right:95px">
                    <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);
                                 font-size:11px;color:#22c55e;font-weight:700;
                                 display:flex;align-items:center;gap:4px;pointer-events:none">
                      <i class="fa-solid fa-circle-check"></i> Verified
                    </span>
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">Phone Number</label>
                  <div style="position:relative">
                    <i class="fa-solid fa-phone" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:12px"></i>
                    <input type="text" class="form-control" name="phone"
                           placeholder="+63 900 000 0000"
                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                           style="padding-left:36px">
                  </div>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:6px">
                  <button type="reset" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i> Discard</button>
                  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                </div>
              </form>
            </div>
          </div>

          <!-- ── Tab: About Me ── -->
          <div class="settings-section <?= $active_tab==='about' ? 'active':'' ?>" id="tab-about">
            <div class="card">
              <div class="card-hdr">
                <div class="card-title"><i class="fa-solid fa-circle-info" style="color:var(--gold)"></i> About Me</div>
              </div>

              <form method="POST">
                <input type="hidden" name="action" value="update_info">
                <!-- Keep personal fields so they don't get blanked -->
                <input type="hidden" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
                <input type="hidden" name="last_name"  value="<?= htmlspecialchars($user['last_name']  ?? '') ?>">
                <input type="hidden" name="email"      value="<?= htmlspecialchars($user['email']      ?? '') ?>">
                <input type="hidden" name="phone"      value="<?= htmlspecialchars($user['phone']      ?? '') ?>">

                <!-- Gender -->
                <div class="form-section-title"><i class="fa-solid fa-venus-mars"></i> Gender &amp; Identity</div>
                <div class="form-group">
                  <label class="form-label">Gender</label>
                  <div class="gender-opts">
                    <?php foreach (['Male'=>'fa-mars','Female'=>'fa-venus','Non-binary'=>'fa-genderless','Prefer not to say'=>'fa-user-secret'] as $g => $icon): ?>
                      <label class="gender-opt">
                        <input type="radio" name="gender" value="<?= $g ?>"
                               <?= ($user['gender'] ?? '') === $g ? 'checked' : '' ?>>
                        <i class="fa-solid <?= $icon ?>"></i> <?= $g ?>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>

                <!-- Birthday -->
                <div class="form-section-title" style="margin-top:8px"><i class="fa-solid fa-cake-candles"></i> Birthday</div>
                <div class="form-grid-2" style="margin-bottom:16px">
                  <div class="form-group" style="margin:0">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" name="birthday"
                           max="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($user['birthday'] ?? '') ?>">
                  </div>
                  <div class="form-group" style="margin:0">
                    <label class="form-label">Age</label>
                    <input type="text" class="form-control"
                           id="age-display"
                           value="<?= $age !== null ? $age . ' years old' : '' ?>"
                           placeholder="Auto-calculated" disabled
                           style="opacity:.7;cursor:not-allowed">
                  </div>
                </div>

                <!-- Location & Website -->
                <div class="form-section-title"><i class="fa-solid fa-earth-asia"></i> Location &amp; Links</div>
                <div class="form-group">
                  <label class="form-label">Current Location</label>
                  <div style="position:relative">
                    <i class="fa-solid fa-location-dot" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:12px"></i>
                    <input type="text" class="form-control" name="location"
                           placeholder="e.g. Cebu City, Philippines"
                           value="<?= htmlspecialchars($user['location'] ?? '') ?>"
                           style="padding-left:36px">
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">Website / Social Link</label>
                  <div style="position:relative">
                    <i class="fa-solid fa-link" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:12px"></i>
                    <input type="url" class="form-control" name="website"
                           placeholder="https://yourwebsite.com"
                           value="<?= htmlspecialchars($user['website'] ?? '') ?>"
                           style="padding-left:36px">
                  </div>
                </div>

                <!-- Relationship status -->
                <div class="form-section-title"><i class="fa-solid fa-heart"></i> Relationship</div>
                <div class="form-group">
                  <label class="form-label">Relationship Status</label>
                  <select class="form-control" name="relationship_status">
                    <option value="">— Select —</option>
                    <?php foreach (['Single','In a relationship','Engaged','Married','It\'s complicated','Widowed','Prefer not to say'] as $rs): ?>
                      <option value="<?= $rs ?>" <?= ($user['relationship_status'] ?? '') === $rs ? 'selected' : '' ?>>
                        <?= $rs ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Bio -->
                <div class="form-section-title"><i class="fa-solid fa-quote-left"></i> Bio</div>
                <div class="form-group">
                  <label class="form-label">About You <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
                  <textarea class="form-control" name="bio" rows="4"
                            id="bio-input"
                            maxlength="300"
                            placeholder="Write something about yourself..."
                            oninput="updateBioCount(this)"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                  <div style="display:flex;justify-content:flex-end;margin-top:4px">
                    <span id="bio-count" style="font-size:11px;color:var(--text-muted)">
                      <?= strlen($user['bio'] ?? '') ?>/300
                    </span>
                  </div>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:6px">
                  <button type="reset" class="btn btn-secondary" onclick="resetAbout()"><i class="fa-solid fa-rotate-left"></i> Discard</button>
                  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                </div>
              </form>
            </div>
          </div>

          <!-- ── Tab: Password ── -->
          <div class="settings-section <?= $active_tab==='password' ? 'active':'' ?>" id="tab-password">
            <div class="card">
              <div class="card-hdr">
                <div class="card-title"><i class="fa-solid fa-lock" style="color:var(--gold)"></i> Change Password</div>
              </div>
              <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                  <label class="form-label">Current Password</label>
                  <div class="pw-field-wrap">
                    <input type="password" class="form-control" name="current_password"
                           id="pw-current" placeholder="Enter current password" required>
                    <button type="button" class="pw-toggle-btn" onclick="togglePw('pw-current',this)">
                      <i class="fa-solid fa-eye"></i>
                    </button>
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">New Password</label>
                  <div class="pw-field-wrap">
                    <input type="password" class="form-control" name="new_password"
                           id="pw-new" placeholder="At least 8 characters" required
                           oninput="checkStrength(this.value)">
                    <button type="button" class="pw-toggle-btn" onclick="togglePw('pw-new',this)">
                      <i class="fa-solid fa-eye"></i>
                    </button>
                  </div>
                  <div class="pw-strength-bar"><div class="pw-strength-fill" id="pw-fill"></div></div>
                  <div class="pw-strength-lbl" id="pw-lbl"></div>
                </div>
                <div class="form-group">
                  <label class="form-label">Confirm New Password</label>
                  <div class="pw-field-wrap">
                    <input type="password" class="form-control" name="confirm_password"
                           id="pw-confirm" placeholder="Repeat new password" required
                           oninput="checkMatch()">
                    <button type="button" class="pw-toggle-btn" onclick="togglePw('pw-confirm',this)">
                      <i class="fa-solid fa-eye"></i>
                    </button>
                  </div>
                  <div id="pw-match" style="font-size:11px;margin-top:4px"></div>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                  <button type="reset" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i> Cancel</button>
                  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-key"></i> Update Password</button>
                </div>
              </form>
            </div>

            <!-- Danger Zone -->
            <div class="danger-zone">
              <h4><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</h4>
              <p>Permanently delete your account and all capsules. This cannot be undone.</p>
              <button class="btn btn-danger btn-sm" onclick="openModal('modal-del-acct')">
                <i class="fa-solid fa-trash"></i> Delete My Account
              </button>
            </div>
          </div>

        </div>
        <!-- end right panel -->

      </div>
    </div>
  </div>
</div>

<!-- View Photo Lightbox -->
<div class="photo-lightbox" id="photo-lightbox" onclick="closeLightbox()">
  <button type="button" class="lb-close" onclick="closeLightbox()"><i class="fa-solid fa-xmark"></i></button>
  <?php if ($avatar_url): ?>
    <img src="<?= htmlspecialchars($avatar_url) ?>?v=<?= time() ?>"
         alt="Profile Photo" id="lb-img" onclick="event.stopPropagation()">
  <?php else: ?>
    <div class="lb-no-photo" onclick="event.stopPropagation()">
      <div class="lb-big-initial"><?= $initials ?></div>
      <p>No profile photo set yet</p>
    </div>
  <?php endif; ?>
</div>

<!-- Delete Account Modal -->
<div class="modal-overlay" id="modal-del-acct">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <div class="modal-title" style="color:#ef4444"><i class="fa-solid fa-triangle-exclamation"></i> Delete Account</div>
      <button class="modal-close" onclick="closeModal('modal-del-acct')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p style="color:var(--text-secondary);font-size:13.5px;line-height:1.65;margin-bottom:14px">
        This will <strong style="color:#ef4444">permanently delete</strong> your account, all capsules, and uploaded files. There is no undo.
      </p>
      <div class="form-group" style="margin:0">
        <label class="form-label">Type your username to confirm:</label>
        <input type="text" class="form-control" id="del-input"
               placeholder="<?= htmlspecialchars($user['username']) ?>"
               oninput="checkDel(this.value)">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-del-acct')">Cancel</button>
      <form method="POST" style="margin:0">
        <input type="hidden" name="action" value="delete_account">
        <button type="submit" id="del-btn" class="btn btn-danger" disabled>
          <i class="fa-solid fa-trash"></i> Yes, Delete Everything
        </button>
      </form>
    </div>
  </div>
</div>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open');    document.getElementById('overlay').style.display='block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('overlay').style.display='none'; }
function openModal(id)  { document.getElementById(id)?.classList.add('open');    document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); document.body.style.overflow=''; }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) closeModal(m.id); }));

// Tab switching
function switchTab(tab) {
    document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
    document.getElementById('tab-'+tab)?.classList.add('active');
    document.querySelectorAll('.settings-nav-item[onclick]').forEach(b => {
        b.classList.toggle('active', b.getAttribute('onclick').includes("'"+tab+"'"));
    });
}

// Avatar dropdown
function toggleAvatarMenu(e) {
    e.stopPropagation();
    document.getElementById('avatar-dropdown').classList.toggle('open');
}
document.addEventListener('click', () => document.getElementById('avatar-dropdown')?.classList.remove('open'));

function viewPhoto() {
    document.getElementById('avatar-dropdown')?.classList.remove('open');
    document.getElementById('photo-lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    document.getElementById('photo-lightbox').classList.remove('open');
    document.body.style.overflow = '';
}
function changePhoto() {
    document.getElementById('avatar-dropdown')?.classList.remove('open');
    document.getElementById('avatar-input').click();
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeLightbox(); });

// Avatar upload with live preview
function submitAvatarForm() {
    const input = document.getElementById('avatar-input');
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const wrap = document.getElementById('avatar-wrap');
        let img = document.getElementById('avatar-img');
        if (!img) {
            const span = document.getElementById('avatar-initial');
            if (span) span.remove();
            img = document.createElement('img');
            img.id = 'avatar-img'; img.alt = 'Profile';
            wrap.insertBefore(img, document.getElementById('upload-spinner'));
        }
        img.src = ev.target.result;
        const lbImg = document.getElementById('lb-img');
        if (lbImg) lbImg.src = ev.target.result;
        document.getElementById('upload-spinner').style.display = 'block';
        document.getElementById('avatar-form').submit();
    };
    reader.readAsDataURL(input.files[0]);
}

// Auto-calculate age from birthday input
const bdayInput = document.querySelector('input[name="birthday"]');
if (bdayInput) {
    bdayInput.addEventListener('change', function() {
        const disp = document.getElementById('age-display');
        if (!disp || !this.value) return;
        const bday = new Date(this.value);
        const now  = new Date();
        let age = now.getFullYear() - bday.getFullYear();
        const m = now.getMonth() - bday.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < bday.getDate())) age--;
        disp.value = age > 0 ? age + ' years old' : '';
    });
}

// Bio character count
function updateBioCount(textarea) {
    const el = document.getElementById('bio-count');
    if (el) el.textContent = textarea.value.length + '/300';
}

// Password helpers
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const ico = btn.querySelector('i');
    if (inp.type==='password') { inp.type='text';     ico.className='fa-solid fa-eye-slash'; }
    else                       { inp.type='password'; ico.className='fa-solid fa-eye'; }
}
function checkStrength(v) {
    const fill=document.getElementById('pw-fill'), lbl=document.getElementById('pw-lbl');
    if (!v) { fill.style.width='0%'; lbl.textContent=''; return; }
    let s=0;
    if(v.length>=8) s++; if(/[A-Z]/.test(v)) s++; if(/[0-9]/.test(v)) s++; if(/[^A-Za-z0-9]/.test(v)) s++;
    const L=[{w:'20%',c:'#ef4444',t:'Weak'},{w:'45%',c:'#f97316',t:'Fair'},{w:'70%',c:'#eab308',t:'Good'},{w:'100%',c:'#22c55e',t:'Strong'}];
    const lv=L[s-1]||L[0];
    fill.style.width=lv.w; fill.style.background=lv.c; lbl.textContent=lv.t; lbl.style.color=lv.c;
}
function checkMatch() {
    const nw=document.getElementById('pw-new').value, cf=document.getElementById('pw-confirm').value;
    const el=document.getElementById('pw-match');
    if(!cf){el.textContent='';return;}
    if(nw===cf){el.textContent='✓ Passwords match';el.style.color='#22c55e';}
    else{el.textContent='✗ Passwords do not match';el.style.color='#ef4444';}
}

// Delete account confirm
function checkDel(v) {
    document.getElementById('del-btn').disabled = (v !== '<?= addslashes($user['username']) ?>');
}
</script>
</body>
</html>