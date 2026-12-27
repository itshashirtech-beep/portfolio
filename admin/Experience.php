
<?php
include 'includes/header.php';

// ==========================================
// DELETE EXPERIENCE
// ==========================================

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM experience WHERE id = ?");
    $stmt->execute([$id]);

    set_flash("Experience deleted successfully.");

    header("Location: experience.php");
    exit;
}


// ==========================================
// ADD / UPDATE EXPERIENCE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $role = trim($_POST['role'] ?? '');
    $org = trim($_POST['org'] ?? '');
    $period = trim($_POST['period'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);

    // Convert textarea lines into an array
    $pointsText = trim($_POST['points'] ?? '');

    $pointsArray = preg_split('/\r\n|\r|\n/', $pointsText);

    $pointsArray = array_values(array_filter(
        array_map('trim', $pointsArray),
        function ($point) {
            return $point !== '';
        }
    ));

    // Convert responsibilities into JSON
    $points = json_encode(
        $pointsArray,
        JSON_UNESCAPED_UNICODE
    );

    // Validation
    if ($role === '' || $org === '' || $period === '') {

        set_flash("Please fill in all required fields.");

        header("Location: experience.php");
        exit;
    }

    if ($points === false) {

        set_flash("Unable to save responsibilities.");

        header("Location: experience.php");
        exit;
    }


    if ($id > 0) {

        // UPDATE EXPERIENCE

        $stmt = $pdo->prepare("
            UPDATE experience SET
                role = ?,
                org = ?,
                period = ?,
                points = ?,
                sort_order = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $role,
            $org,
            $period,
            $points,
            $sort_order,
            $id
        ]);

        set_flash("Experience updated successfully.");

    } else {

        // ADD EXPERIENCE

        $stmt = $pdo->prepare("
            INSERT INTO experience
            (role, org, period, points, sort_order)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $role,
            $org,
            $period,
            $points,
            $sort_order
        ]);

        set_flash("Experience added successfully.");
    }

    header("Location: experience.php");
    exit;
}


// ==========================================
// EDIT EXPERIENCE
// ==========================================

$edit = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare("
        SELECT * FROM experience WHERE id = ?
    ");

    $stmt->execute([(int)$_GET['edit']]);

    $edit = $stmt->fetch();
}


// ==========================================
// FETCH ALL EXPERIENCE RECORDS
// ==========================================

$rows = $pdo->query("
    SELECT * FROM experience
    ORDER BY sort_order ASC, id DESC
")->fetchAll();

?>

<h1 class="page-title">Experience Management</h1>


<!-- ======================================
     ADD / EDIT EXPERIENCE FORM
======================================= -->

<div class="panel">

    <div class="panel-head">

        <h3>
            <i class="bi bi-briefcase"></i>

            <?= $edit ? 'Edit Experience' : 'Add New Experience' ?>

        </h3>

    </div>


    <div class="panel-body">

        <form method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id'] ?? 0) ?>"
            >


            <!-- Job Title -->

            <div class="form-group">

                <label>Job Title / Role</label>

                <input
                    type="text"
                    name="role"
                    class="form-control"
                    placeholder="Example: IT Support Engineer"
                    value="<?= e($edit['role'] ?? '') ?>"
                    required
                >

            </div>


            <!-- Organization -->

            <div class="form-group">

                <label>Company / Organization</label>

                <input
                    type="text"
                    name="org"
                    class="form-control"
                    placeholder="Example: Company Name — City, Country"
                    value="<?= e($edit['org'] ?? '') ?>"
                    required
                >

            </div>


            <!-- Employment Period -->

            <div class="form-group">

                <label>Employment Period</label>

                <input
                    type="text"
                    name="period"
                    class="form-control"
                    placeholder="Example: Sep 2025 — Present"
                    value="<?= e($edit['period'] ?? '') ?>"
                    required
                >

            </div>


            <!-- Responsibilities -->

            <div class="form-group">

                <label>Responsibilities / Work Details</label>

                <textarea
                    name="points"
                    class="form-control"
                    rows="7"
                    placeholder="Enter each responsibility on a new line..."
                ><?php

                if ($edit) {

                    $savedPoints = json_decode(
                        $edit['points'] ?? '[]',
                        true
                    );

                    if (is_array($savedPoints)) {
                        echo e(implode("\n", $savedPoints));
                    }

                }

                ?></textarea>

                <small style="color:#999; display:block; margin-top:7px;">
                    Enter each responsibility on a separate line.
                </small>

            </div>


            <!-- Display Order -->

            <div class="form-group">

                <label>Display Order</label>

                <input
                    type="number"
                    name="sort_order"
                    class="form-control"
                    value="<?= e($edit['sort_order'] ?? 0) ?>"
                >

            </div>


            <!-- Buttons -->

            <button type="submit" class="btn btn-primary">

                <i class="bi bi-check-lg"></i>

                <?= $edit ? 'Update Experience' : 'Add Experience' ?>

            </button>


            <?php if ($edit): ?>

                <a
                    href="experience.php"
                    class="btn btn-sm btn-edit"
                    style="margin-left:10px;"
                >
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>

</div>



<!-- ======================================
     ALL EXPERIENCE RECORDS
======================================= -->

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
                No experience records found. Add your first record above.
            </div>

        <?php else: ?>

            <table>

                <thead>

                    <tr>

                        <th>Job Title</th>
                        <th>Organization</th>
                        <th>Period</th>
                        <th>Responsibilities</th>
                        <th>Order</th>

                        <th style="text-align:right;">
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= e($r['role']) ?>
                                </strong>
                            </td>


                            <td>
                                <?= e($r['org']) ?>
                            </td>


                            <td>
                                <?= e($r['period']) ?>
                            </td>


                            <td>

                                <?php

                                $displayPoints = json_decode(
                                    $r['points'] ?? '[]',
                                    true
                                );

                                ?>

                                <?php if (is_array($displayPoints) && count($displayPoints)): ?>

                                    <details>

                                        <summary style="cursor:pointer; color:#079B70;">

                                            View <?= count($displayPoints) ?> Points

                                        </summary>

                                        <ul style="padding-left:20px; margin-top:10px;">

                                            <?php foreach ($displayPoints as $point): ?>

                                                <li style="margin-bottom:7px;">
                                                    <?= e($point) ?>
                                                </li>

                                            <?php endforeach; ?>

                                        </ul>

                                    </details>

                                <?php else: ?>

                                    <span style="color:#999;">
                                        No details
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>
                                <?= e($r['sort_order']) ?>
                            </td>


                            <td>

                                <div
                                    class="actions"
                                    style="justify-content:flex-end;"
                                >

                                    <!-- Edit -->

                                    <a
                                        href="?edit=<?= (int)$r['id'] ?>"
                                        class="btn btn-sm btn-edit"
                                        title="Edit"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </a>


                                    <!-- Delete -->

                                    <a
                                        href="?delete=<?= (int)$r['id'] ?>"
                                        class="btn btn-sm btn-del"
                                        title="Delete"
                                        onclick="return confirm('Are you sure you want to delete this experience?');"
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
