<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

include __DIR__ . '/includes/header.php';
$counts = [
    'Projects'     => $pdo->query("SELECT COUNT(*) c FROM projects")->fetch()['c'],
    'Certificates' => $pdo->query("SELECT COUNT(*) c FROM certificates")->fetch()['c'],
    'Education'    => $pdo->query("SELECT COUNT(*) c FROM education")->fetch()['c'],
    'Messages'     => $pdo->query("SELECT COUNT(*) c FROM messages")->fetch()['c'],
];
$latest = $pdo->query("SELECT * FROM messages ORDER BY id DESC LIMIT 5")->fetchAll();
$icons = ['bi-kanban','bi-award','bi-mortarboard','bi-envelope'];
$colors = ['#6c5ce7','#00b8d4','#e67e22','#e74c3c'];
$i = 0;
?>
<h1 class="page-title">Dashboard</h1>
<div class="stats">
    <?php foreach ($counts as $lbl => $n): ?>
    <div class="stat-card">
        <div class="ic" style="background:<?= $colors[$i] ?>"><i class="bi <?= $icons[$i] ?>"></i></div>
        <div><div class="num"><?= $n ?></div><div class="lbl"><?= $lbl ?></div></div>
    </div>
    <?php $i++; endforeach; ?>
</div>

<div class="panel">
    <div class="panel-head"><h3><i class="bi bi-envelope-fill"></i> Latest Messages</h3><a href="messages.php" class="btn btn-primary btn-sm">View All</a></div>
    <div class="panel-body">
        <?php if (!$latest): ?><div class="empty">No messages yet.</div><?php endif; ?>
        <?php foreach ($latest as $m): ?>
        <div class="msg-card <?= $m['is_read'] ? '' : 'unread' ?>">
            <div class="msg-head"><b><?= e($m['name']) ?> — <?= e($m['email']) ?></b><span class="time"><?= e($m['created_at']) ?></span></div>
            <div><?= nl2br(e(mb_strimwidth($m['message'],0,140,'...'))) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
