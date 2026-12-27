
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $st = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $st->execute([$u]);
    $admin = $st->fetch();

    if ($admin && password_verify($p, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_user'] = $admin['username'];

        header("Location: index.php");
        exit;
    }

    $error = "Invalid username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login | My Portfolio</title>

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet"
href="/my-portfolio/assets/css/admin.css?v=4">

</head>

<body class="login-body">

<div class="login-card">

    <div class="login-logo">
        <i class="bi bi-person-workspace"></i>
    </div>

    <h2>Admin Panel</h2>

    <p class="muted">Sign in to manage your portfolio</p>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username"
            class="form-control" required autofocus>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
            class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary"
        style="width:100%;justify-content:center;">
            <i class="bi bi-box-arrow-in-right"></i>
            Sign In
        </button>

    </form>

    <p class="muted small" style="margin-top:18px;">
        Default: <b>admin</b> / <b>admin123</b>
    </p>

</div>

</body>
</html>
