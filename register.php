<?php
require 'includes/db_connect.php';
$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Passwords do not match. Please try again.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute([':email' => $email]);
        if ($check->rowCount() > 0) {
            $error = "An account with that email already exists!";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, email, password, role, status)
                     VALUES (:username, :email, :password, 'user', 'active')"
                );
                $stmt->execute([
                    ':username' => $username,
                    ':email'    => $email,
                    ':password' => $hashed,
                ]);
                log_activity($pdo, $pdo->lastInsertId(), "Created a new user account.");
                $success = "Vault registered successfully! You can now log in.";
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | Digital Time Capsule</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:32px 20px;}</style>
</head>
<body>
<div class="auth-card wide">
  <div class="auth-logo">
    <div class="auth-logo-icon"><i class="fa-solid fa-hourglass-half"></i></div>
    <div><div class="auth-logo-name">TimeCapsule</div><div class="auth-logo-sub">Create account</div></div>
  </div>
  <div class="auth-title">Join the Vault</div>
  <p class="auth-sub">Create your free account and start preserving memories.</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success" style="flex-direction:column;align-items:flex-start;gap:12px">
      <div class="d-flex gap-8"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div>
      <a href="login.php" class="btn btn-primary btn-sm">Go to Login →</a>
    </div>
  <?php else: ?>
  <form action="register.php" method="POST">
    <div class="form-group">
      <label class="form-label">Username</label>
      <input type="text" class="form-control" name="username" placeholder="yourname" required>
    </div>
    <div class="form-group">
      <label class="form-label">Email Address</label>
      <input type="email" class="form-control" name="email" placeholder="you@example.com" required>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <input type="password" class="form-control" name="password" placeholder="At least 8 characters" required>
    </div>
    <div class="form-group">
      <label class="form-label">Confirm Password</label>
      <input type="password" class="form-control" name="confirm_password" placeholder="Repeat password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-full btn-lg">
      <i class="fa-solid fa-user-plus"></i> Create Account
    </button>
  </form>
  <?php endif; ?>

  <p style="text-align:center;margin-top:22px;font-size:13px;color:var(--text-secondary)">
    Already have a vault? <a href="login.php" style="font-weight:700">Login Here</a>
  </p>
  <p style="text-align:center;margin-top:8px;font-size:12px">
    <a href="index.php" style="color:var(--text-muted)">← Back to Home</a>
  </p>
</div>
</body>
</html>