<?php include 'includes/header.php';
// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $row = $pdo->prepare("SELECT * FROM education WHERE id=?");
    $row->execute([(int)$_GET['delete']]);
    $row = $row->fetch();
    
    $pdo->prepare("DELETE FROM education WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash("Record deleted.");
    header("Location: education.php"); exit;
}

// ---------- ADD / UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $old = null;
    if ($id) { $q=$pdo->prepare("SELECT * FROM education WHERE id=?"); $q->execute([$id]); $old=$q->fetch(); }

    

    $cols = []; $vals = [];
    foreach (['degree' => trim($_POST['degree'] ?? ''), 'institution' => trim($_POST['institution'] ?? ''), 'start_year' => trim($_POST['start_year'] ?? ''), 'end_year' => trim($_POST['end_year'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'sort_order' => (int)trim($_POST['sort_order'] ?? 0)] as $f => $v) { $cols[] = "$f=?"; $vals[] = $v; }
    
    if ($id) {
        $vals[] = $id;
        $pdo->prepare("UPDATE education SET " . implode(',', $cols) . " WHERE id=?")->execute($vals);
        set_flash("Record updated.");
    } else {
        $pdo->prepare("INSERT INTO education (" . implode(',', array_keys(['degree' => trim($_POST['degree'] ?? ''), 'institution' => trim($_POST['institution'] ?? ''), 'start_year' => trim($_POST['start_year'] ?? ''), 'end_year' => trim($_POST['end_year'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'sort_order' => (int)trim($_POST['sort_order'] ?? 0)])) .  ") VALUES (" . rtrim(str_repeat('?,', count(['degree' => trim($_POST['degree'] ?? ''), 'institution' => trim($_POST['institution'] ?? ''), 'start_year' => trim($_POST['start_year'] ?? ''), 'end_year' => trim($_POST['end_year'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'sort_order' => (int)trim($_POST['sort_order'] ?? 0)]) + 0), ',') . ")")->execute($vals);
        set_flash("Record added.");
    }
    header("Location: education.php"); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM education WHERE id=?");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}
$rows = $pdo->query("SELECT * FROM education ORDER BY sort_order ASC, id DESC")->fetchAll();
?>
<h1 class="page-title"><?php echo 'Education'; ?></h1>
<div class="panel">
    <div class="panel-head"><h3><i class="bi bi-mortarboard"></i> <?php echo $edit ? 'Edit Record' : 'Add New Record'; ?></h3></div>
    <div class="panel-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $edit['id'] ?? 0; ?>">
            <div class="form-group"><label>Degree / Qualification</label><input type="text" name="degree" class="form-control" value="<?= e($edit['degree'] ?? '') ?>" required></div>
<div class="form-group"><label>Institution</label><input type="text" name="institution" class="form-control" value="<?= e($edit['institution'] ?? '') ?>"></div>
<div class="form-group"><label>Start Year</label><input type="text" name="start_year" class="form-control" value="<?= e($edit['start_year'] ?? '') ?>"></div>
<div class="form-group"><label>End Year</label><input type="text" name="end_year" class="form-control" value="<?= e($edit['end_year'] ?? '') ?>"></div>
<div class="form-group"><label>Description</label><textarea name="description" class="form-control"><?= e($edit['description'] ?? '') ?></textarea></div>
<div class="form-group"><label>Display Order</label><input type="number" name="sort_order" class="form-control" value="<?= e($edit['sort_order'] ?? '') ?>"></div>

            <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?php echo $edit ? 'Update' : 'Add'; ?></button>
            <?php if ($edit): ?><a href="<?php echo basename($_SERVER['PHP_SELF']); ?>" class="btn btn-sm btn-edit" style="margin-left:10px;">Cancel</a><?php endif; ?>
        </form>
    </div>
</div>
<div class="panel">
    <div class="panel-head"><h3><i class="bi bi-list-ul"></i> All Records (<?= count($rows) ?>)</h3></div>
    <div class="panel-body" style="overflow-x:auto;">
        <?php if (!$rows): ?><div class="empty">Nothing here yet — add your first record above.</div><?php endif; ?>
        <?php if ($rows): ?>
        <table>
            <thead><tr><th>Degree</th><th>Institution</th><th>Start</th><th>End</th><th>Order</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td><?= e($r['degree']) ?></td><td><?= e($r['institution']) ?></td><td><?= e($r['start_year']) ?></td><td><?= e($r['end_year']) ?></td><td><?= e($r['sort_order']) ?></td>
                    <td><div class="actions" style="justify-content:flex-end;">
                        <a href="?edit=<?= $r['id'] ?>" class="btn btn-sm btn-edit"><i class="bi bi-pencil"></i></a>
                        <a href="?delete=<?= $r['id'] ?>" class="btn btn-sm btn-del" onclick="return confirm('Delete this record?');"><i class="bi bi-trash"></i></a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>