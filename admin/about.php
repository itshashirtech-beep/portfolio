<?php include 'includes/header.php';
$a = $pdo->query("SELECT * FROM about ORDER BY id LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $imgName = $a['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $up = upload_image($_FILES['profile_image'], 'uploads/profile');
        if ($up === false) { header("Location: about.php"); exit; }
        if ($up) { delete_image($imgName, 'uploads/profile'); $imgName = $up; }
    }
    $st = $pdo->prepare("UPDATE about SET full_name=?, job_title=?, bio=?, email=?, phone=?, location=?, github=?, linkedin=?, cv_link=?, profile_image=? WHERE id=?");
    $st->execute([
        trim($_POST['full_name']), trim($_POST['job_title']), trim($_POST['bio']),
        trim($_POST['email']), trim($_POST['phone']), trim($_POST['location']),
        trim($_POST['github']), trim($_POST['linkedin']), trim($_POST['cv_link']),
        $imgName, $a['id']
    ]);
    set_flash("Profile updated successfully.");
    header("Location: about.php"); exit;
}
?>
<h1 class="page-title">About Me</h1>
<div class="panel">
    <div class="panel-head"><h3><i class="bi bi-person-badge"></i> Personal Information</h3></div>
    <div class="panel-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group"><label>Full Name</label><input name="full_name" class="form-control" value="<?= e($a['full_name']) ?>" required></div>
                <div class="form-group"><label>Job Title</label><input name="job_title" class="form-control" value="<?= e($a['job_title']) ?>" required></div>
            </div>
            <div class="form-group"><label>Bio / Introduction</label><textarea name="bio" class="form-control"><?= e($a['bio']) ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label>Email</label><input name="email" class="form-control" value="<?= e($a['email']) ?>"></div>
                <div class="form-group"><label>Phone</label><input name="phone" class="form-control" value="<?= e($a['phone']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Location</label><input name="location" class="form-control" value="<?= e($a['location']) ?>"></div>
                <div class="form-group"><label>CV Link (URL)</label><input name="cv_link" class="form-control" value="<?= e($a['cv_link']) ?>" placeholder="https://..."></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>GitHub URL</label><input name="github" class="form-control" value="<?= e($a['github']) ?>" placeholder="https://github.com/..."></div>
                <div class="form-group"><label>LinkedIn URL</label><input name="linkedin" class="form-control" value="<?= e($a['linkedin']) ?>" placeholder="https://linkedin.com/in/..."></div>
            </div>
            <div class="form-group">
                <label>Profile Photo</label>
                <?php if ($a['profile_image']): ?><br><img src="../uploads/profile/<?= e($a['profile_image']) ?>" class="img-preview"><?php endif; ?>
                <input type="file" name="profile_image" class="form-control" accept="image/*">
            </div>
            <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save Changes</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
