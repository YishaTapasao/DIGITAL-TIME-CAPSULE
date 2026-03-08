<?php
session_start();
require 'includes/db_connect.php';
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if (password_verify($password, $user['password'])) {
            if ($user['status'] == 'deactivated') {
                $error = "Your account has been locked by an Admin.";
            } elseif ($user['status'] == 'pending') {
                $error = "Your account is still waiting for Admin approval.";
            } else {
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];
                log_activity($pdo, $user['id'], "Logged in to the system successfully.");
                if ($user['role'] == 'admin')      header("Location: admin/dashboard.php");
                elseif ($user['role'] == 'staff')  header("Location: staff/dashboard.php");
                else                               header("Location: user/dashboard.php");
                exit();
            }
        } else {
            $error = "Incorrect password. Please try again.";
        }
    } else {
        $error = "No account found with that email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Digital Time Capsule</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;}</style>
</head>
<body>
<div class="auth-card">
  <div class="auth-logo">
    <div class="auth-logo-icon"><i class="fa-solid fa-hourglass-half"></i></div>
    <div><div class="auth-logo-name">TimeCapsule</div><div class="auth-logo-sub">Memory Vault</div></div>
  </div>
  <div class="auth-title">Unlock Your Vault</div>
  <p class="auth-sub">Sign in to access your time capsules.</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form action="login.php" method="POST">
    <div class="form-group">
      <label class="form-label">Email Address</label>
      <input type="email" class="form-control" name="email" placeholder="you@example.com" required autofocus>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <input type="password" class="form-control" name="password" placeholder="••••••••" required>
    </div>
    <button type="submit" class="btn btn-primary btn-full btn-lg">
      <i class="fa-solid fa-right-to-bracket"></i> Enter Vault
    </button>
  </form>

  <p style="text-align:center;margin-top:22px;font-size:13px;color:var(--text-secondary)">
    Don't have a vault yet?<br>
    <a href="choose_role.php" style="font-weight:700">Register Here</a>
  </p>
  <p style="text-align:center;margin-top:10px;font-size:12px">
    <a href="index.php" style="color:var(--text-muted)">← Back to Home</a>
  </p>
</div>
</body>
</html>
