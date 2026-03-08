<?php // choose_role.php ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Role | Digital Time Capsule</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;}</style>
</head>
<body>
<div class="auth-card wide">
  <div class="auth-logo">
    <div class="auth-logo-icon"><i class="fa-solid fa-hourglass-half"></i></div>
    <div><div class="auth-logo-name">TimeCapsule</div><div class="auth-logo-sub">Create account</div></div>
  </div>
  <div class="auth-title">Join the Vault</div>
  <p class="auth-sub">Select the type of account you want to create.</p>

  <div class="role-cards">
    <a href="register.php?role=user" class="role-card">
      <div class="role-card-title">👤 Vault Owner <span style="color:var(--text-muted);font-size:11px;font-weight:400">(User)</span></div>
      <div class="role-card-desc">Create your own time capsules, upload memories, and share them with the world.</div>
    </a>
    <a href="register.php?role=staff" class="role-card">
      <div class="role-card-title">🛡️ Moderator <span style="color:var(--text-muted);font-size:11px;font-weight:400">(Staff)</span></div>
      <div class="role-card-desc">Help keep the public gallery safe by reviewing reports and removing bad content.</div>
    </a>
  </div>

  <p style="text-align:center;margin-top:20px;font-size:13px;color:var(--text-secondary)">
    Already have a vault? <a href="login.php" style="font-weight:700">Login Here</a>
  </p>
  <p style="text-align:center;margin-top:8px;font-size:12px">
    <a href="index.php" style="color:var(--text-muted)">← Back to Home</a>
  </p>
</div>
</body>
</html>
