<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['categories_csrf'])) {
    $_SESSION['categories_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['categories_csrf'];


/* =========================================
   ARCHIVE / RESTORE ACTION
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $postedToken = $_POST['csrf_token'] ?? '';

    if (
        !hash_equals($csrfToken, $postedToken) ||
        $categoryId <= 0
    ) {
        header("Location: index.php?error=Invalid+request");
        exit();
    }

    if ($action === 'archive') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE categories
             SET status = 'inactive'
             WHERE id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "i", $categoryId);

        $success = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        if ($success) {
            header("Location: index.php?success=Category+archived+successfully");
        } else {
            header("Location: index.php?error=Category+could+not+be+archived");
        }

        exit();
    }

    if ($action === 'restore') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE categories
             SET status = 'active'
             WHERE id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "i", $categoryId);

        $success = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        if ($success) {
            header("Location: index.php?view=archived&success=Category+restored+successfully");
        } else {
            header("Location: index.php?view=archived&error=Category+could+not+be+restored");
        }

        exit();
    }

    header("Location: index.php?error=Invalid+action");
    exit();
}


/* =========================================
   SEARCH AND VIEW
========================================= */

$search = trim($_GET['q'] ?? '');

$view = ($_GET['view'] ?? 'active') === 'archived'
    ? 'archived'
    : 'active';

$isArchivedView = ($view === 'archived');


/* =========================================
   FETCH CATEGORIES
========================================= */

$statusCondition = $isArchivedView
    ? "status = 'inactive'"
    : "status <> 'inactive'";

$sql = "
    SELECT
        id,
        name,
        slug,
        description,
        image,
        status,
        created_at
    FROM categories
    WHERE $statusCondition
";

if ($search !== '') {

    $sql .= "
        AND (
            name LIKE ?
            OR slug LIKE ?
        )
    ";
}

$sql .= " ORDER BY created_at DESC";

if ($search !== '') {

    $stmt = mysqli_prepare($conn, $sql);

    $searchTerm = "%" . $search . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $searchTerm,
        $searchTerm
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {

    $result = mysqli_query($conn, $sql);

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= $isArchivedView ? 'Archived Categories' : 'Categories' ?> - E-Commerce Store
    </title>

    <link
        rel="stylesheet"
        href="/E-commerce-store/admin/assets/css/admin.css?v=20261203"
    >

    <style>

        .category-view-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .category-view-tabs a {
            display: inline-flex;
            align-items: center;
            padding: 10px 17px;
            border-radius: 7px;
            text-decoration: none;
            border: 1px solid #ddd;
            color: #333;
            background: #fff;
            font-weight: 600;
            transition: .2s ease;
        }

        .category-view-tabs a:hover {
            border-color: #163a24;
        }

        .category-view-tabs a.active {
            background: #163a24;
            border-color: #163a24;
            color: #fff;
        }

        .table-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .archive-btn,
        .restore-btn {
            border: none;
            cursor: pointer;
            font: inherit;
        }

        .archive-btn {
            background: #fff3cd;
            color: #856404;
        }

        .restore-btn {
            background: #d1e7dd;
            color: #146c43;
        }

        .archive-btn:hover,
        .restore-btn:hover {
            opacity: .8;
        }

        .archived-notice {
            padding: 12px 15px;
            margin-bottom: 18px;
            background: #fff3cd;
            color: #856404;
            border-radius: 7px;
        }

    </style>

</head>

<body>

<?php include "../partials/menu.php"; ?>


<main class="admin-main">

    <div class="page-content">


        <!-- =====================================
             PAGE HEADER
        ====================================== -->

        <div class="page-header">

            <div>

                <h1>
                    <?= $isArchivedView ? 'Archived Categories' : 'Categories' ?>
                </h1>

                <p>
                    <?= $isArchivedView
                        ? 'View and restore archived categories.'
                        : 'Manage your product categories.'
                    ?>
                </p>

            </div>

            <?php if (!$isArchivedView): ?>

                <a
                    href="add.php"
                    class="btn btn-primary"
                >
                    + Add Category
                </a>

            <?php endif; ?>

        </div>


        <!-- =====================================
             ACTIVE / ARCHIVED TABS
        ====================================== -->

        <div class="category-view-tabs">

            <a
                href="index.php"
                class="<?= !$isArchivedView ? 'active' : '' ?>"
            >
                Active Categories
            </a>

            <a
                href="index.php?view=archived"
                class="<?= $isArchivedView ? 'active' : '' ?>"
            >
                Archived Categories
            </a>

        </div>


        <!-- =====================================
             SUCCESS MESSAGE
        ====================================== -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success">

                <?= htmlspecialchars($_GET['success']) ?>

            </div>

        <?php endif; ?>


        <!-- =====================================
             ERROR MESSAGE
        ====================================== -->

        <?php if (isset($_GET['error'])): ?>

            <div class="alert alert-error">

                <?= htmlspecialchars($_GET['error']) ?>

            </div>

        <?php endif; ?>


        <?php if ($isArchivedView): ?>

            <div class="archived-notice">

                Archived categories are hidden from the active categories list.
                You can restore them whenever required.

            </div>

        <?php endif; ?>


        <!-- =====================================
             SEARCH
        ====================================== -->

        <div class="admin-card">

            <form
                method="GET"
                action="index.php"
            >

                <input
                    type="hidden"
                    name="view"
                    value="<?= htmlspecialchars($view) ?>"
                >

                <div class="form-group">

                    <label for="search">
                        Search Category
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="q"
                        value="<?= htmlspecialchars($search) ?>"
                        placeholder="Search category name or slug..."
                    >

                </div>

                <div
                    class="form-actions"
                    style="margin-top: 15px;"
                >

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="<?= $isArchivedView ? 'index.php?view=archived' : 'index.php' ?>"
                            class="btn btn-secondary"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>


        <!-- =====================================
             CATEGORIES TABLE
        ====================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Category</th>

                            <th>Slug</th>

                            <th>Description</th>

                            <th>Status</th>

                            <th>Created</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php if (
                        $result &&
                        mysqli_num_rows($result) > 0
                    ): ?>

                        <?php $row_number = 1; ?>

                        <?php while (
                            $category = mysqli_fetch_assoc($result)
                        ): ?>

                            <tr>

                                <!-- ID -->

                                <td>
                                    <?= $row_number++ ?>
                                </td>


                                <!-- CATEGORY -->

                                <td>

                                    <div class="category-table-info">

                                        <?php if (!empty($category['image'])): ?>

                                            <img
                                                src="../../uploads/categories/<?= htmlspecialchars($category['image']) ?>"
                                                alt="<?= htmlspecialchars($category['name']) ?>"
                                                class="category-table-image"
                                            >

                                        <?php else: ?>

                                            <div class="category-image-placeholder">
                                                No Image
                                            </div>

                                        <?php endif; ?>

                                        <strong>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </strong>

                                    </div>

                                </td>


                                <!-- SLUG -->

                                <td>

                                    <code>
                                        <?= htmlspecialchars($category['slug']) ?>
                                    </code>

                                </td>


                                <!-- DESCRIPTION -->

                                <td>

                                    <?php if (!empty($category['description'])): ?>

                                        <span class="description-text">

                                            <?= htmlspecialchars($category['description']) ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="not-featured">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span class="status status-<?= htmlspecialchars($category['status']) ?>">

                                        <?= htmlspecialchars(ucfirst($category['status'])) ?>

                                    </span>

                                </td>


                                <!-- CREATED -->

                                <td>

                                    <?= !empty($category['created_at'])
                                        ? date('d M Y', strtotime($category['created_at']))
                                        : '—'
                                    ?>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div class="table-actions">

                                        <?php if (!$isArchivedView): ?>

                                            <a
                                                href="edit.php?id=<?= (int)$category['id'] ?>"
                                                class="action-btn edit-btn"
                                            >
                                                Edit
                                            </a>


                                            <form
                                                method="POST"
                                                action="index.php"
                                                onsubmit="return confirm('Are you sure you want to archive this category?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int)$category['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="archive"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-btn archive-btn"
                                                >
                                                    Archive
                                                </button>

                                            </form>


                                            <a
                                                href="delete.php?id=<?= (int)$category['id'] ?>"
                                                class="action-btn delete-btn"
                                                onclick="return confirm('Are you sure you want to permanently delete this category?');"
                                            >
                                                Delete
                                            </a>

                                        <?php else: ?>

                                            <form
                                                method="POST"
                                                action="index.php?view=archived"
                                                onsubmit="return confirm('Are you sure you want to restore this category?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int)$category['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="restore"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-btn restore-btn"
                                                >
                                                    Restore
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <!-- EMPTY STATE -->

                        <tr>

                            <td
                                colspan="7"
                                class="empty-table"
                            >

                                <div class="empty-state">

                                    <h3>
                                        No Categories Found
                                    </h3>

                                    <?php if ($search !== ''): ?>

                                        <p>
                                            No category matches
                                            "<strong><?= htmlspecialchars($search) ?></strong>".
                                        </p>

                                        <br>

                                        <a
                                            href="<?= $isArchivedView ? 'index.php?view=archived' : 'index.php' ?>"
                                            class="btn btn-secondary"
                                        >
                                            Clear Search
                                        </a>

                                    <?php elseif ($isArchivedView): ?>

                                        <p>
                                            No archived categories found.
                                        </p>

                                    <?php else: ?>

                                        <p>
                                            Start by adding your first category.
                                        </p>

                                        <br>

                                        <a
                                            href="add.php"
                                            class="btn btn-primary"
                                        >
                                            + Add Category
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


<!-- =========================================
     AUTO HIDE ALERT
========================================= -->

<script>

    const alerts = document.querySelectorAll(".alert");

    alerts.forEach(function (alert) {

        setTimeout(function () {

            alert.classList.add("hide");

            setTimeout(function () {

                alert.remove();

            }, 500);

        }, 3000);

    });

</script>


</body>
</html>
