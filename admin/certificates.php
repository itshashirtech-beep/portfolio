
<?php
include 'includes/header.php';

// ---------- CERTIFICATE UPLOAD FUNCTION ----------
function upload_certificate($file)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Certificate upload failed.");
    }

    // Maximum size: 5 MB
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Certificate image must be less than 5 MB.");
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
    }

    $folder = __DIR__ . '/../uploads/education/';

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $folder . $filename)) {
        throw new Exception("Could not save certificate image.");
    }

    return 'uploads/education/' . $filename;
}

// ---------- DELETE CERTIFICATE FILE FUNCTION ----------
function delete_certificate_file($path)
{
    if (empty($path)) {
        return;
    }

    $prefix = 'uploads/education/';

    if (strpos($path, $prefix) !== 0) {
        return;
    }

    $filename = basename($path);
    $file = __DIR__ . '/../uploads/education/' . $filename;

    if (is_file($file)) {
        unlink($file);
    }
}

// ---------- DELETE EDUCATION RECORD ----------
if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    $q = $pdo->prepare("SELECT certificate_image FROM education WHERE id=?");
    $q->execute([$id]);
    $record = $q->fetch();

    if ($record) {
        $pdo->prepare("DELETE FROM education WHERE id=?")->execute([$id]);

        delete_certificate_file($record['certificate_image']);

        set_flash("Education record deleted.");
    }

    header("Location: education.php");
    exit;
}

// ---------- ADD / UPDATE EDUCATION ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $old = null;

    if ($id) {
        $q = $pdo->prepare("SELECT * FROM education WHERE id=?");
        $q->execute([$id]);
        $old = $q->fetch();

        if (!$old) {
            set_flash("Education record not found.");
            header("Location: education.php");
            exit;
        }
    }

    try {

        // Upload new certificate if selected
        $newCertificate = upload_certificate($_FILES['certificate_image'] ?? null);

        $data = [
            'degree' => trim($_POST['degree'] ?? ''),
            'institution' => trim($_POST['institution'] ?? ''),
            'start_year' => trim($_POST['start_year'] ?? ''),
            'end_year' => trim($_POST['end_year'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'certificate_image' => $newCertificate ?? ($old['certificate_image'] ?? null)
        ];

        if ($id) {

            $sql = "UPDATE education SET
                    degree=?,
                    institution=?,
                    start_year=?,
                    end_year=?,
                    description=?,
                    sort_order=?,
                    certificate_image=?
                    WHERE id=?";

            $values = array_values($data);
            $values[] = $id;

            $pdo->prepare($sql)->execute($values);

            // Delete previous certificate after successful update
            if ($newCertificate && !empty($old['certificate_image'])) {
                delete_certificate_file($old['certificate_image']);
            }

            set_flash("Education record updated successfully.");

        } else {

            $sql = "INSERT INTO education
                    (degree, institution, start_year, end_year,
                     description, sort_order, certificate_image)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $pdo->prepare($sql)->execute(array_values($data));

            set_flash("Education record added successfully.");
        }

    } catch (Exception $e) {

        set_flash($e->getMessage());

        header("Location: education.php" . ($id ? "?edit=" . $id : ""));
        exit;
    }

    header("Location: education.php");
    exit;
}

// ---------- EDIT RECORD ----------
$edit = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM education WHERE id=?");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

// ---------- GET ALL RECORDS ----------
$rows = $pdo->query(
    "SELECT * FROM education ORDER BY sort_order ASC, id DESC"
)->fetchAll();

?>

<h1 class="page-title">Education</h1>

<!-- ---------- EDUCATION FORM ---------- -->
<div class="panel">

    <div class="panel-head">
        <h3>
            <i class="bi bi-mortarboard"></i>
            <?= $edit ? 'Edit Record' : 'Add New Record' ?>
        </h3>
    </div>

    <div class="panel-body">

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id"
                   value="<?= (int)($edit['id'] ?? 0) ?>">

            <div class="form-group">
                <label>Degree / Qualification</label>
                <input type="text" name="degree"
                       class="form-control"
                       value="<?= e($edit['degree'] ?? '') ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Institution</label>
                <input type="text" name="institution"
                       class="form-control"
                       value="<?= e($edit['institution'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Start Year</label>
                <input type="text" name="start_year"
                       class="form-control"
                       value="<?= e($edit['start_year'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>End Year</label>
                <input type="text" name="end_year"
                       class="form-control"
                       value="<?= e($edit['end_year'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description"
                          class="form-control"><?= e($edit['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Display Order</label>
                <input type="number" name="sort_order"
                       class="form-control"
                       value="<?= e($edit['sort_order'] ?? 0) ?>">
            </div>

            <!-- CERTIFICATE IMAGE UPLOAD -->
            <div class="form-group">

                <label>
                    <i class="bi bi-image"></i>
                    Certificate Image
                </label>

                <input type="file"
                       name="certificate_image"
                       class="form-control"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                <small style="color:#888;">
                    JPG, PNG or WEBP. Maximum size: 5 MB.
                </small>

            </div>

            <!-- CURRENT CERTIFICATE PREVIEW -->
            <?php if (!empty($edit['certificate_image'])): ?>

                <div class="form-group">

                    <label>Current Certificate</label>

                    <div style="margin-top:10px;">

                        <a href="../<?= e($edit['certificate_image']) ?>"
                           target="_blank">

                            <img
                                src="../<?= e($edit['certificate_image']) ?>"
                                alt="Certificate"
                                style="max-width:250px;
                                       max-height:180px;
                                       object-fit:contain;
                                       border-radius:8px;
                                       border:1px solid #ddd;
                                       padding:5px;">

                        </a>

                    </div>

                    <small style="color:#888;">
                        Select a new image above to replace this certificate.
                    </small>

                </div>

            <?php endif; ?>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i>
                <?= $edit ? 'Update Record' : 'Add Record' ?>
            </button>

            <?php if ($edit): ?>

                <a href="education.php"
                   class="btn btn-sm btn-edit"
                   style="margin-left:10px;">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>
</div>

<!-- ---------- ALL EDUCATION RECORDS ---------- -->
<div class="panel">

    <div class="panel-head">
        <h3>
            <i class="bi bi-list-ul"></i>
            All Records (<?= count($rows) ?>)
        </h3>
    </div>

    <div class="panel-body" style="overflow-x:auto;">

        <?php if (!$rows): ?>

            <div class="empty">
                Nothing here yet — add your first record above.
            </div>

        <?php endif; ?>

        <?php if ($rows): ?>

            <table>

                <thead>
                    <tr>
                        <th>Certificate</th>
                        <th>Degree</th>
                        <th>Institution</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Order</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>

                                <?php if (!empty($r['certificate_image'])): ?>

                                    <a href="../<?= e($r['certificate_image']) ?>"
                                       target="_blank">

                                        <img
                                            src="../<?= e($r['certificate_image']) ?>"
                                            alt="Certificate"
                                            style="width:75px;
                                                   height:55px;
                                                   object-fit:cover;
                                                   border-radius:5px;">

                                    </a>

                                <?php else: ?>

                                    <span style="color:#999;">
                                        No Image
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td><?= e($r['degree']) ?></td>

                            <td><?= e($r['institution']) ?></td>

                            <td><?= e($r['start_year']) ?></td>

                            <td><?= e($r['end_year']) ?></td>

                            <td><?= e($r['sort_order']) ?></td>

                            <td>
                                <div class="actions"
                                     style="justify-content:flex-end;">

                                    <a href="?edit=<?= (int)$r['id'] ?>"
                                       class="btn btn-sm btn-edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <a href="?delete=<?= (int)$r['id'] ?>"
                                       class="btn btn-sm btn-del"
                                       onclick="return confirm('Delete this education record and its certificate?');">
                                        <i class="bi bi-trash"></i>
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
