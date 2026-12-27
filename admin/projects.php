<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$error = '';

/* =====================================
   DELETE PROJECT VIDEO
===================================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_project_video'])
) {
    $projectId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT video FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $projectVideo = $stmt->fetchColumn();

    if ($projectVideo) {
        $uploadFolder = realpath(dirname(__DIR__) . '/uploads/projects');
        $videoPath = realpath(dirname(__DIR__) . '/' . $projectVideo);

        $stmt = $pdo->prepare("UPDATE projects SET video = NULL WHERE id = ?");
        $stmt->execute([$projectId]);

        if (
            $videoPath &&
            $uploadFolder &&
            strpos($videoPath, $uploadFolder . DIRECTORY_SEPARATOR) === 0 &&
            is_file($videoPath)
        ) {
            unlink($videoPath);
        }
    }

    header("Location: projects.php?edit=" . $projectId . "&video_deleted=1");
    exit;
}


/* =====================================
   DELETE INDIVIDUAL GALLERY IMAGE
===================================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_gallery_image'])
) {
    $imageId = (int) $_POST['delete_gallery_image'];
    $projectId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT image
        FROM project_images
        WHERE id = ? AND project_id = ?
    ");
    $stmt->execute([$imageId, $projectId]);
    $galleryImage = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($galleryImage) {
        $relativePath = $galleryImage['image'];
        $uploadFolder = realpath(dirname(__DIR__) . '/uploads/projects');
        $filePath = realpath(dirname(__DIR__) . '/' . $relativePath);

        $delete = $pdo->prepare("
            DELETE FROM project_images
            WHERE id = ? AND project_id = ?
        ");
        $delete->execute([$imageId, $projectId]);

        if (
            $filePath &&
            $uploadFolder &&
            strpos($filePath, $uploadFolder . DIRECTORY_SEPARATOR) === 0 &&
            is_file($filePath)
        ) {
            unlink($filePath);
        }
    }

    header("Location: projects.php?edit=" . $projectId . "&image_deleted=1");
    exit;
}


/* =====================================
   UPLOAD SINGLE PROJECT IMAGE OR VIDEO
===================================== */
function upload_project_media($file, $type)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload failed. Please try again.");
    }

    $isImage = ($type === 'image');

    $maxSize = $isImage ? 5 * 1024 * 1024 : 25 * 1024 * 1024;

    if ($file['size'] > $maxSize) {
        throw new Exception(
            $isImage
                ? "Image must be smaller than 5 MB."
                : "Video must be smaller than 25 MB."
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if ($isImage) {
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
            throw new Exception("Only JPG, PNG and WEBP images are allowed.");
        }
    } else {
        $allowed = [
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov'
        ];

        if (!isset($allowed[$mime])) {
            throw new Exception("Only MP4, WEBM and MOV videos are allowed.");
        }
    }

    $folder = dirname(__DIR__) . '/uploads/projects/';

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new Exception("Unable to create the projects upload folder.");
    }

    $filename = uniqid('project_', true) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $folder . $filename)) {
        throw new Exception("Unable to save uploaded file.");
    }

    return 'uploads/projects/' . $filename;
}


/* =====================================
   UPLOAD MULTIPLE PROJECT SCREENSHOTS
===================================== */
function upload_project_gallery_images($files, $projectId, $pdo)
{
    if (empty($files['name']) || !is_array($files['name'])) {
        return;
    }

    $folder = dirname(__DIR__) . '/uploads/projects/';

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new Exception("Unable to create the projects upload folder.");
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    foreach ($files['name'] as $key => $name) {
        if ($files['error'][$key] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($files['error'][$key] !== UPLOAD_ERR_OK) {
            throw new Exception("A screenshot upload failed.");
        }

        if ($files['size'][$key] > 5 * 1024 * 1024) {
            throw new Exception("Each screenshot must be smaller than 5 MB.");
        }

        $tmpName = $files['tmp_name'][$key];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);

        if (!isset($allowed[$mime]) || getimagesize($tmpName) === false) {
            throw new Exception("Only JPG, PNG and WEBP screenshots are allowed.");
        }

        $filename = uniqid('gallery_', true) . '.' . $allowed[$mime];

        if (!move_uploaded_file($tmpName, $folder . $filename)) {
            throw new Exception("Unable to save a project screenshot.");
        }

        $imagePath = 'uploads/projects/' . $filename;

        $stmt = $pdo->prepare("
            INSERT INTO project_images (project_id, image)
            VALUES (?, ?)
        ");
        $stmt->execute([$projectId, $imagePath]);
    }
}


/* =====================================
   DELETE COMPLETE PROJECT
===================================== */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $pdo->prepare("SELECT image, video FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $media = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT image FROM project_images WHERE project_id = ?
    ");
    $stmt->execute([$id]);
    $galleryImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$id]);

    if ($media) {
        foreach (['image', 'video'] as $type) {
            if (!empty($media[$type])) {
                $path = dirname(__DIR__) . '/' . $media[$type];

                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    foreach ($galleryImages as $gallery) {
        $path = dirname(__DIR__) . '/' . $gallery['image'];

        if (is_file($path)) {
            unlink($path);
        }
    }

    header("Location: projects.php?deleted=1");
    exit;
}


/* =====================================
   GET PROJECT FOR EDITING
===================================== */
$editProject = null;
$editGalleryImages = [];

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editProject = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($editProject) {
        $stmt = $pdo->prepare("
            SELECT * FROM project_images
            WHERE project_id = ?
            ORDER BY id DESC
        ");
        $stmt->execute([$editProject['id']]);
        $editGalleryImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


/* =====================================
   ADD OR UPDATE PROJECT
===================================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    !isset($_POST['delete_gallery_image']) &&
    !isset($_POST['delete_project_video'])
) {
    $id = (int) ($_POST['id'] ?? 0);

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $tech_stack = trim($_POST['tech_stack'] ?? '');
    $project_link = trim($_POST['project_link'] ?? '');
    $github_link = trim($_POST['github_link'] ?? '');
    $sort_order = (int) ($_POST['sort_order'] ?? 0);

    try {
        if ($title === '') {
            throw new Exception("Please enter a project title.");
        }

        $existing = null;

        if ($id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                throw new Exception("Project not found.");
            }
        }

        $image = $existing['image'] ?? '';
        $video = $existing['video'] ?? '';

        $newImage = upload_project_media($_FILES['image'] ?? [], 'image');

        if ($newImage !== null) {
            $image = $newImage;
        }

        $newVideo = upload_project_media($_FILES['video'] ?? [], 'video');

        if ($newVideo !== null) {
            $video = $newVideo;
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE projects SET
                    title = ?,
                    description = ?,
                    tech_stack = ?,
                    image = ?,
                    video = ?,
                    project_link = ?,
                    github_link = ?,
                    sort_order = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $title,
                $description,
                $tech_stack,
                $image,
                $video,
                $project_link,
                $github_link,
                $sort_order,
                $id
            ]);

            if ($newImage !== null && !empty($existing['image'])) {
                $oldPath = dirname(__DIR__) . '/' . $existing['image'];

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            if ($newVideo !== null && !empty($existing['video'])) {
                $oldPath = dirname(__DIR__) . '/' . $existing['video'];

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO projects
                (
                    title,
                    description,
                    tech_stack,
                    image,
                    video,
                    project_link,
                    github_link,
                    sort_order
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $title,
                $description,
                $tech_stack,
                $image,
                $video,
                $project_link,
                $github_link,
                $sort_order
            ]);

            $id = (int) $pdo->lastInsertId();
        }

        upload_project_gallery_images(
            $_FILES['project_images'] ?? [],
            $id,
            $pdo
        );

        header("Location: projects.php?saved=1");
        exit;

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}


/* =====================================
   GET ALL PROJECTS
===================================== */
$projects = $pdo->query("
    SELECT * FROM projects
    ORDER BY sort_order ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);


include __DIR__ . '/includes/header.php';
?>

<style>
.projects-page {
    max-width: 1250px;
    margin: 0 auto;
    padding: 25px;
    color: #172033;
}

.projects-page * {
    box-sizing: border-box;
}

.project-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.project-heading h2 {
    font-size: 27px;
    margin: 0 0 7px;
    font-weight: 750;
}

.project-heading p {
    color: #8490a4;
    margin: 0;
    font-size: 14px;
}

.project-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.project-stat {
    background: #fff;
    padding: 22px;
    border: 1px solid #e9edf3;
    border-radius: 14px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 15px rgba(20,35,60,.03);
}

.stat-icon {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: #eaf1ff;
    color: #3267d5;
    font-size: 21px;
}

.project-stat strong {
    display: block;
    font-size: 23px;
    font-weight: 750;
}

.project-stat span {
    font-size: 13px;
    color: #8792a5;
}

.project-card {
    background: #fff;
    border: 1px solid #e9edf3;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 24px;
    box-shadow: 0 4px 18px rgba(20,35,60,.035);
}

.project-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 23px;
}

.project-card-header h3 {
    font-size: 18px;
    margin: 0;
    font-weight: 700;
}

.project-card-header p {
    color: #8993a4;
    font-size: 13px;
    margin: 5px 0 0;
}

.project-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 19px;
}

.project-field.full {
    grid-column: 1 / -1;
}

.project-field label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 650;
    color: #344054;
}

.project-field input,
.project-field textarea {
    width: 100%;
    border: 1px solid #dfe5ee;
    border-radius: 9px;
    padding: 12px 14px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    background: #fbfcfe;
    color: #172033;
    transition: .2s;
}

.project-field input:focus,
.project-field textarea:focus {
    border-color: #4779e8;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(71,121,232,.10);
}

.project-field textarea {
    min-height: 110px;
    resize: vertical;
}

.project-help {
    font-size: 12px;
    color: #929caf;
    margin-top: 6px;
}

.project-preview {
    display: block;
    max-width: 180px;
    max-height: 130px;
    object-fit: cover;
    margin-top: 12px;
    border-radius: 9px;
    border: 1px solid #e9edf3;
}

/* GALLERY PREVIEWS */
.project-gallery-preview {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.gallery-image-item {
    position: relative;
    background: #f8f9fc;
    border: 1px solid #e9edf3;
    border-radius: 10px;
    padding: 8px;
    overflow: hidden;
}

.gallery-image-item img {
    display: block;
    width: 100%;
    height: 110px;
    object-fit: cover;
    border-radius: 7px;
}

.delete-gallery-image {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    margin-top: 9px;
    padding: 9px;
    border: none;
    border-radius: 7px;
    background: #fff0f0;
    color: #dc4444;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.delete-gallery-image:hover {
    background: #dc4444;
    color: white;
}

.project-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.project-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 18px;
    border: 0;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 650;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.project-btn-primary {
    background: #3267d5;
    color: white;
}

.project-btn-primary:hover {
    background: #2455bb;
    color: white;
}

.project-btn-light {
    background: #f0f3f8;
    color: #46536a;
}

.project-btn-edit {
    background: #eaf1ff;
    color: #3267d5;
}

.project-btn-delete {
    background: #fff0f0;
    color: #dc4444;
}

.project-btn:hover {
    filter: brightness(.96);
}

.project-table-wrap {
    overflow-x: auto;
}

.project-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

.project-table th {
    text-align: left;
    padding: 13px 15px;
    color: #8993a4;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .7px;
    background: #f8f9fc;
    border-bottom: 1px solid #edf0f5;
}

.project-table td {
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
    color: #46536a;
    vertical-align: middle;
}

.project-table tr:last-child td {
    border-bottom: 0;
}

.project-table tr:hover td {
    background: #fcfdff;
}

.project-name {
    color: #172033;
    font-weight: 700;
}

.project-tech {
    display: inline-block;
    background: #f0f4fb;
    color: #52627d;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: 11px;
    margin: 2px;
}

.project-table-actions {
    display: flex;
    gap: 7px;
}

.project-table-actions .project-btn {
    padding: 8px 11px;
    font-size: 12px;
}

.project-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 14px;
}

.project-success {
    background: #e9f8ef;
    color: #247747;
}

.project-error {
    background: #fff0f0;
    color: #bb3434;
}

.project-empty {
    padding: 35px;
    text-align: center;
    color: #8993a4;
}

@media(max-width: 750px) {
    .projects-page {
        padding: 15px;
    }

    .project-stats {
        grid-template-columns: 1fr;
    }

    .project-form-grid {
        grid-template-columns: 1fr;
    }

    .project-field.full {
        grid-column: auto;
    }

    .project-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .project-card {
        padding: 18px;
    }
}
</style>


<div class="projects-page">

    <div class="project-heading">
        <div>
            <h2>Projects Management</h2>
            <p>Manage and showcase your portfolio projects.</p>
        </div>

        <a href="#project-form" class="project-btn project-btn-primary">
            + Add New Project
        </a>
    </div>


    <?php if (isset($_GET['saved'])): ?>
        <div class="project-alert project-success">
            Project saved successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="project-alert project-success">
            Project deleted successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['video_deleted'])): ?>
        <div class="project-alert project-success">
            Project video deleted successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['image_deleted'])): ?>
        <div class="project-alert project-success">
            Gallery screenshot deleted successfully!
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="project-alert project-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <!-- PROJECT STATISTICS -->
    <div class="project-stats">

        <div class="project-stat">
            <div class="stat-icon">▣</div>
            <div>
                <strong><?= count($projects) ?></strong>
                <span>Total Projects</span>
            </div>
        </div>

        <div class="project-stat">
            <div class="stat-icon">↗</div>
            <div>
                <strong><?= count(array_filter($projects, fn($p) => !empty($p['project_link']))) ?></strong>
                <span>Live Projects</span>
            </div>
        </div>

        <div class="project-stat">
            <div class="stat-icon">⌘</div>
            <div>
                <strong><?= count(array_filter($projects, fn($p) => !empty($p['github_link']))) ?></strong>
                <span>GitHub Projects</span>
            </div>
        </div>

    </div>


    <!-- ADD / EDIT PROJECT FORM -->
    <div class="project-card" id="project-form">

        <div class="project-card-header">
            <div>
                <h3><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h3>
                <p>Enter your project details below.</p>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="id"
                value="<?= e($editProject['id'] ?? '') ?>"
            >

            <div class="project-form-grid">

                <div class="project-field">
                    <label>Project Title *</label>
                    <input
                        type="text"
                        name="title"
                        placeholder="e.g. Personal Portfolio Website"
                        value="<?= e($editProject['title'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="project-field">
                    <label>Technologies Used</label>
                    <input
                        type="text"
                        name="tech_stack"
                        placeholder="PHP, MySQL, HTML, CSS"
                        value="<?= e($editProject['tech_stack'] ?? '') ?>"
                    >
                </div>

                <div class="project-field full">
                    <label>Project Description</label>
                    <textarea
                        name="description"
                        placeholder="Write a short description of your project..."
                    ><?= e($editProject['description'] ?? '') ?></textarea>
                </div>


                <!-- MAIN IMAGE -->
                <div class="project-field">
                    <label>Upload Main Project Image</label>

                    <input
                        type="file"
                        name="image"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <div class="project-help">
                        JPG, PNG or WEBP. Maximum 5 MB.
                    </div>

                    <?php if (!empty($editProject['image'])): ?>
                        <img
                            src="../<?= e($editProject['image']) ?>"
                            alt="Project image"
                            class="project-preview"
                        >
                    <?php endif; ?>
                </div>


                <!-- GALLERY SCREENSHOTS -->
                <div class="project-field">
                    <label>Upload Project Screenshots</label>

                    <input
                        type="file"
                        name="project_images[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                    >

                    <div class="project-help">
                        Select multiple screenshots. JPG, PNG or WEBP.
                        Maximum 5 MB each.
                    </div>

                    <?php if (!empty($editGalleryImages)): ?>
                        <div class="project-gallery-preview">

                            <?php foreach ($editGalleryImages as $gallery): ?>

                                <div class="gallery-image-item">

                                    <img
                                        src="../<?= e($gallery['image']) ?>"
                                        alt="Project screenshot"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_gallery_image"
                                        value="<?= (int)$gallery['id'] ?>"
                                        class="delete-gallery-image"
                                        formnovalidate
                                        onclick="return confirm('Are you sure you want to delete this screenshot?')"
                                    >
                                        <i class="bi bi-trash"></i>
                                        Delete Image
                                    </button>

                                </div>

                            <?php endforeach; ?>

                        </div>
                    <?php endif; ?>
                </div>


                <!-- VIDEO -->
                <div class="project-field">
                    <label>Upload Short Project Video</label>

                    <input
                        type="file"
                        name="video"
                        accept="video/mp4,video/webm,video/quicktime"
                    >

                    <div class="project-help">
                        MP4, WEBM or MOV. Maximum 25 MB.
                    </div>

                    <?php if (!empty($editProject['video'])): ?>
                        <video controls class="project-preview">
                            <source src="../<?= e($editProject['video']) ?>">
                            Your browser does not support video.
                        </video>

                        <button
                            type="submit"
                            name="delete_project_video"
                            value="1"
                            class="project-btn project-btn-delete"
                            formnovalidate
                            onclick="return confirm('Are you sure you want to delete this project video?')"
                        >
                            Delete Video
                        </button>
                    <?php endif; ?>
                </div>


                <div class="project-field">
                    <label>Live Project URL</label>
                    <input
                        type="url"
                        name="project_link"
                        placeholder="https://example.com"
                        value="<?= e($editProject['project_link'] ?? '') ?>"
                    >
                </div>

                <div class="project-field">
                    <label>GitHub Repository URL</label>
                    <input
                        type="url"
                        name="github_link"
                        placeholder="https://github.com/username/project"
                        value="<?= e($editProject['github_link'] ?? '') ?>"
                    >
                </div>

                <div class="project-field">
                    <label>Display Order</label>
                    <input
                        type="number"
                        name="sort_order"
                        value="<?= e($editProject['sort_order'] ?? 0) ?>"
                    >
                </div>

            </div>


            <div class="project-actions">

                <button type="submit" class="project-btn project-btn-primary">
                    <?= $editProject ? 'Save Changes' : '+ Add Project' ?>
                </button>

                <?php if ($editProject): ?>
                    <a href="projects.php" class="project-btn project-btn-light">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>
    </div>


    <!-- ALL PROJECTS -->
    <div class="project-card">

        <div class="project-card-header">
            <div>
                <h3>All Projects</h3>
                <p>View and manage your portfolio projects.</p>
            </div>
        </div>

        <div class="project-table-wrap">

            <table class="project-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Project Name</th>
                        <th>Technologies</th>
                        <th>Media</th>
                        <th>Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($projects)): ?>

                    <tr>
                        <td colspan="6">
                            <div class="project-empty">
                                No projects found. Add your first project above.
                            </div>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($projects as $project): ?>

                        <tr>

                            <td>#<?= (int)$project['id'] ?></td>

                            <td>
                                <span class="project-name">
                                    <?= e($project['title']) ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                $techs = array_filter(array_map(
                                    'trim',
                                    explode(',', $project['tech_stack'] ?? '')
                                ));

                                foreach ($techs as $tech):
                                ?>
                                    <span class="project-tech">
                                        <?= e($tech) ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>

                            <td>
                                <?= !empty($project['image']) ? 'Main Image ' : '' ?>

                                <?php
                                $stmt = $pdo->prepare("
                                    SELECT COUNT(*)
                                    FROM project_images
                                    WHERE project_id = ?
                                ");
                                $stmt->execute([$project['id']]);
                                $galleryCount = (int)$stmt->fetchColumn();
                                ?>

                                <?= $galleryCount > 0 ? $galleryCount . ' Screenshots ' : '' ?>

                                <?= !empty($project['video']) ? 'Video' : '' ?>

                                <?php if (
                                    empty($project['image']) &&
                                    $galleryCount === 0 &&
                                    empty($project['video'])
                                ): ?>
                                    None
                                <?php endif; ?>
                            </td>

                            <td><?= (int)$project['sort_order'] ?></td>

                            <td>
                                <div class="project-table-actions">

                                    <a
                                        href="projects.php?edit=<?= (int)$project['id'] ?>"
                                        class="project-btn project-btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="projects.php?delete=<?= (int)$project['id'] ?>"
                                        class="project-btn project-btn-delete"
                                        onclick="return confirm('Are you sure you want to delete this project?')"
                                    >
                                        Delete
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>