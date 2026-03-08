<?php
$host        = 'localhost';
$dbname      = 'test';
$db_username = 'root';
$db_password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function log_activity($pdo, $user_id, $action_message) {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action) VALUES (:uid, :msg)");
    $stmt->execute([':uid' => $user_id, ':msg' => $action_message]);
}
