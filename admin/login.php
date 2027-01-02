<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: /');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, name, password_hash, role, status FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['status'] === 'verified' && password_verify($password, $user['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_name'] = $user['name'];
        $_SESSION['admin_email'] = $email;
        logActivity($pdo, $user['name'], 'Admin Login', 'Logged into EduAdmin Pro');
        header('Location: /');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduAdmin Pro — Sign In</title>
  <style>
    * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: radial-gradient(circle at top right, #1e3a8a 0%, #0b1120 55%, #020617 100%);
      color: #1e293b;
    }
    .login-card {
      background: #ffffff;
      width: 100%;
      max-width: 410px;
      padding: 36px 32px;
      border-radius: 16px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    .logo-badge {
      display: inline-block;
      background: #eff6ff;
      color: #2563eb;
      font-size: 11px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 999px;
      margin-bottom: 12px;
      letter-spacing: 0.5px;
      text-transform: uppercase;
    }
    h1 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #0f172a; }
    h1 span { color: #2563eb; }
    p.sub { margin: 0 0 24px; font-size: 13.5px; color: #64748b; line-height: 1.4; }
    .fg { margin-bottom: 16px; }
    label { display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px; }
    input {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
    }
    input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15); }
    button {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 8px;
      background: #2563eb;
      color: #fff;
      font-size: 14.5px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 6px;
      transition: background 0.15s;
    }
    button:hover { background: #1d4ed8; }
    .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
    @media (max-width: 480px) {
      .login-card { padding: 28px 22px; }
    }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="logo-badge">Admin Portal</div>
    <h1>Edu<span>Admin</span> Pro</h1>
    <p class="sub">Sign in to manage Question Bank, PYQs, Paper Generator &amp; Live Exams</p>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="fg"><label>Admin Email</label><input type="email" name="email" value="admin@gmail.com" required /></div>
      <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Enter password" required /></div>
      <button type="submit">Sign In</button>
    </form>
  </div>
</body>
</html>
