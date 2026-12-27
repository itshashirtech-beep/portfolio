<?php require_once '../config/db.php'; require_once '../includes/functions.php'; require_login();
$cur = basename($_SERVER['PHP_SELF']);
$newMsgs = $pdo->query("SELECT COUNT(*) c FROM messages WHERE is_read = 0")->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — My Portfolio</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/my-portfolio/assets/css/admin.css?v=5">
</head>
<body>
<div class="admin-layout">
<aside class="sidebar" id="sidebar">
  <div class="side-logo">
    <i class="bi bi-code-slash"></i>
    <span>Hashir<b> Portfolio</b></span>
</div>
    <nav class="side-nav">
        <a href="index.php"       class="<?= $cur=='index.php'?'active':'' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="about.php"       class="<?= $cur=='about.php'?'active':'' ?>"><i class="bi bi-person-badge"></i> About Me</a>
        <a href="education.php"   class="<?= $cur=='education.php'?'active':'' ?>"><i class="bi bi-mortarboard"></i> Education</a>
        <a href="skills.php"      class="<?= $cur=='skills.php'?'active':'' ?>"><i class="bi bi-stars"></i> Skills</a>
        <a href="projects.php"    class="<?= $cur=='projects.php'?'active':'' ?>"><i class="bi bi-kanban"></i> Projects</a>
        <a href="Experience.php"    class="<?= $cur=='Experience.php'?'active':'' ?>"><i class="bi bi-briefcase"></i>Experience
        <a href="certificates.php" class="<?= $cur=='certificates.php'?'active':'' ?>"><i class="bi bi-award"></i> Certificates</a>
        <a href="messages.php"    class="<?= $cur=='messages.php'?'active':'' ?>"><i class="bi bi-envelope"></i> Messages
            <?php if ($newMsgs): ?><span class="badge"><?= $newMsgs ?></span><?php endif; ?></a>
    </nav>
    <div class="side-foot">
        <a href="../index.php" target="_blank"><i class="bi bi-globe"></i> View Site</a>
        <a href="logout.php" class="danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</aside>
<div class="main">
<header class="topbar">
    <button class="side-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
    <span>Welcome, <b><?= e($_SESSION['admin_user']) ?></b></span>
</header>
<div class="content">
<?php $f = get_flash(); if ($f): ?>
<div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endif; ?>
