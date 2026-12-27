<?php include 'includes/header.php';

if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE messages SET is_read=1 WHERE id=?")->execute([(int)$_GET['read']]);
    set_flash("Message marked as read.");
    header("Location: messages.php"); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM messages WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash("Message deleted.");
    header("Location: messages.php"); exit;
}
$msgs = $pdo->query("SELECT * FROM messages ORDER BY id DESC")->fetchAll();
?>
<h1 class="page-title">Contact Messages</h1>
<div class="panel">
    <div class="panel-head"><h3><i class="bi bi-envelope-fill"></i> Inbox (<?= count($msgs) ?>)</h3></div>
    <div class="panel-body">
        <?php if (!$msgs): ?><div class="empty">No messages yet.</div><?php endif; ?>
        <?php foreach ($msgs as $m): ?>
        <div class="msg-card <?= $m['is_read'] ? '' : 'unread' ?>">
            <div class="msg-head">
                <b><?= e($m['name']) ?> — <?= e($m['email']) ?></b>
                <span class="time"><?= e($m['created_at']) ?> <?= $m['is_read'] ? '' : '• <b style="color:#00d2ff">NEW</b>' ?></span>
            </div>
            <?php if ($m['subject']): ?><div style="font-weight:600;margin-bottom:6px;"><?= e($m['subject']) ?></div><?php endif; ?>
            <div style="color:var(--muted);"><?= nl2br(e($m['message'])) ?></div>
            <div class="actions" style="margin-top:12px;">
                <a href="mailto:<?= e($m['email']) ?>" class="btn btn-sm btn-edit"><i class="bi bi-reply"></i> Reply</a>
                <?php if (!$m['is_read']): ?><a href="?read=<?= $m['id'] ?>" class="btn btn-sm btn-primary">Mark Read</a><?php endif; ?>
                <a href="?delete=<?= $m['id'] ?>" class="btn btn-sm btn-del" onclick="return confirm('Delete this message?');"><i class="bi bi-trash"></i></a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>