<?php
session_start();

if (!empty($_SESSION['authenticated'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$users = [
    'admin' => ['password' => '$2y$12$yPWzhRIBavYXEqV8cDLTj.W6iiKayM.r5tXjI/ApSaXQa1vvRe/Wu', 'role' => 'admin'],
    'viewer' => ['password' => '$2y$12$MPVpskbMEGnZ/VVYq5DwpO6oI/z3zTppW5bKIIThmuQcNvr.7ar6C', 'role' => 'viewer'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (isset($users[$username]) && password_verify($password, $users[$username]['password'])) {
        session_regenerate_id(true);
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $users[$username]['role'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Light Studios</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f7fb;font-family:Arial,sans-serif}.login-card{width:360px;background:#fff;padding:32px;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,.12)}h1{text-align:center;margin:0 0 8px}.sub{text-align:center;color:#777;margin-bottom:25px}label{display:block;margin:14px 0 6px;font-weight:600}input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #ccc;border-radius:8px}button{width:100%;margin-top:22px;padding:12px;border:0;border-radius:8px;background:#222;color:#fff;font-weight:700;cursor:pointer}.error{background:#ffe7e7;color:#b00020;padding:10px;border-radius:8px;margin-bottom:12px;text-align:center}.demo{margin-top:18px;font-size:13px;color:#777;text-align:center;line-height:1.6}
</style>
</head>
<body>
<div class="login-card">
  <h1>Light Studios</h1>
  <div class="sub">Admin Backend Login</div>
  <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="username">Username</label>
    <input id="username" name="username" autocomplete="username" required autofocus>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required>
    <button type="submit">Login</button>
  </form>
  <div class="demo">Authorized users only</div>
</div>
</body>
</html>