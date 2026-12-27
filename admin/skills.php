
<?php
include 'includes/header.php';

// =====================================
// DELETE SKILL
// =====================================

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
    $stmt->execute([$id]);

    set_flash("Skill deleted successfully.");

    header("Location: skills.php");
    exit;
}


// =====================================
// ADD / UPDATE SKILL
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $skill_name = trim($_POST['skill_name'] ?? '');
    $skill_level = (int)($_POST['skill_level'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);

    // Validate
    if ($skill_name === '') {
        set_flash("Please enter a skill name.");
        header("Location: skills.php");
        exit;
    }

    // Keep skill level between 0 and 100
    $skill_level = max(0, min(100, $skill_level));

    if ($id > 0) {

        // UPDATE
        $stmt = $pdo->prepare("
            UPDATE skills SET
                skill_name = ?,
                skill_level = ?,
                category = ?,
                sort_order = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $skill_name,
            $skill_level,
            $category,
            $sort_order,
            $id
        ]);

        set_flash("Skill updated successfully.");

    } else {

        // INSERT
        $stmt = $pdo->prepare("
            INSERT INTO skills
            (skill_name, skill_level, category, sort_order)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $skill_name,
            $skill_level,
            $category,
            $sort_order
        ]);

        set_flash("Skill added successfully.");
    }

    header("Location: skills.php");
    exit;
}


// =====================================
// EDIT SKILL
// =====================================

$edit = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare("SELECT * FROM skills WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);

    $edit = $stmt->fetch();
}


// =====================================
// FETCH ALL SKILLS
// =====================================

$rows = $pdo->query("
    SELECT * FROM skills
    ORDER BY sort_order ASC, id DESC
")->fetchAll();

?>

<h1 class="page-title">Skills Management</h1>


<!-- =================================
     ADD / EDIT SKILL FORM
================================= -->

<div class="panel">

    <div class="panel-head">

        <h3>
            <i class="bi bi-stars"></i>
            <?= $edit ? 'Edit Skill' : 'Add New Skill' ?>
        </h3>

    </div>

    <div class="panel-body">

        <form method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id'] ?? 0) ?>"
            >

            <div class="form-group">

                <label>Skill Name</label>

                <input
                    type="text"
                    name="skill_name"
                    class="form-control"
                    placeholder="Enter skill name"
                    value="<?= e($edit['skill_name'] ?? '') ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>Skill Level (%)</label>

                <input
                    type="number"
                    name="skill_level"
                    class="form-control"
                    min="0"
                    max="100"
                    placeholder="Example: 85"
                    value="<?= e($edit['skill_level'] ?? 0) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>Category</label>

                <select name="category" class="form-control" required>

                    <?php
                    $categories = [
                        'IT Support',
                        'Networking',
                        'System Administration',
                        'Microsoft Technologies',
                        'IT Operations',
                        'Professional Skills',
                        'Frontend',
                        'Backend'
                    ];

                    $selectedCategory = $edit['category'] ?? '';
                    ?>

                    <option value="">Select Category</option>

                    <?php foreach ($categories as $cat): ?>

                        <option
                            value="<?= e($cat) ?>"
                            <?= $selectedCategory === $cat ? 'selected' : '' ?>
                        >
                            <?= e($cat) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="form-group">

                <label>Display Order</label>

                <input
                    type="number"
                    name="sort_order"
                    class="form-control"
                    value="<?= e($edit['sort_order'] ?? 0) ?>"
                >

            </div>


            <button type="submit" class="btn btn-primary">

                <i class="bi bi-check-lg"></i>

                <?= $edit ? 'Update Skill' : 'Add Skill' ?>

            </button>


            <?php if ($edit): ?>

                <a
                    href="skills.php"
                    class="btn btn-sm btn-edit"
                    style="margin-left:10px;"
                >
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>

</div>



<!-- =================================
     ALL SKILLS TABLE
================================= -->

<div class="panel">

    <div class="panel-head">

        <h3>
            <i class="bi bi-list-ul"></i>
            All Skills (<?= count($rows) ?>)
        </h3>

    </div>


    <div class="panel-body" style="overflow-x:auto;">

        <?php if (!$rows): ?>

            <div class="empty">
                No skills found. Add your first skill above.
            </div>

        <?php else: ?>

            <table>

                <thead>

                    <tr>
                        <th>Skill Name</th>
                        <th>Level</th>
                        <th>Category</th>
                        <th>Order</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>

                </thead>


                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>
                                <?= e($r['skill_name']) ?>
                            </td>


                            <td>

                                <div style="min-width:100px;">

                                    <strong>
                                        <?= (int)$r['skill_level'] ?>%
                                    </strong>

                                    <div style="
                                        height:6px;
                                        background:rgba(255,255,255,0.1);
                                        border-radius:10px;
                                        margin-top:6px;
                                        overflow:hidden;
                                    ">

                                        <div style="
                                            width:<?= max(0, min(100, (int)$r['skill_level'])) ?>%;
                                            height:100%;
                                            background:#079B70;
                                            border-radius:10px;
                                        "></div>

                                    </div>

                                </div>

                            </td>


                            <td>
                                <?= e($r['category']) ?>
                            </td>


                            <td>
                                <?= e($r['sort_order']) ?>
                            </td>


                            <td>

                                <div class="actions" style="justify-content:flex-end;">

                                    <a
                                        href="?edit=<?= (int)$r['id'] ?>"
                                        class="btn btn-sm btn-edit"
                                        title="Edit"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </a>


                                    <a
                                        href="?delete=<?= (int)$r['id'] ?>"
                                        class="btn btn-sm btn-del"
                                        title="Delete"
                                        onclick="return confirm('Are you sure you want to delete this skill?');"
                                    >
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
