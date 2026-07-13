<?php
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../config/helpers.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $q = mysqli_query($conn, "SELECT * FROM admin_users WHERE username='$username' LIMIT 1");
    $admin = mysqli_fetch_assoc($q);
    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        header('Location: index.php');
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin Nina FNB</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-page">
  <form class="login-card" method="POST">
    <h1>Admin Nina FNB</h1>
    <p>Masuk untuk mengelola pesanan, paket, gallery, dan invoice WhatsApp.</p>
    <?php if($error): ?><div class="alert danger"><?= e($error); ?></div><?php endif; ?>
    <label>Username</label>
    <input type="text" name="username" value="admin" required>
    <label>Password</label>
    <input type="password" name="password" placeholder="admin123" required>
    <button class="btn primary full" type="submit">Login</button>
    <small>Default: admin / admin123. Ganti setelah website online.</small>
  </form>
</body>
</html>
