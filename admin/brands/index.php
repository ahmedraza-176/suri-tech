<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

// =========================================
// SEARCH & VIEW
// =========================================

$search = trim($_GET['q'] ?? '');
$view = $_GET['view'] ?? 'active';

$isArchived = ($view === 'archived');
$status = $isArchived ? 'inactive' : 'active';

// =========================================
// FETCH BRANDS
// =========================================

if ($search !== '') {

    $stmt = $conn->prepare("
        SELECT *
        FROM brands
        WHERE status = ?
        AND name LIKE ?
        ORDER BY id DESC
    ");

    $searchTerm = "%" . $search . "%";

    $stmt->bind_param("ss", $status, $searchTerm);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $stmt = $conn->prepare("
        SELECT *
        FROM brands
        WHERE status = ?
        ORDER BY id DESC
    ");

    $stmt->bind_param("s", $status);
    $stmt->execute();

    $result = $stmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Brands - E-Commerce Store</title>

    <link
        rel="stylesheet"
        href="/E-commerce-store/admin/assets/css/admin.css?v=20261203"
    >

    <style>
        .brand-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .brand-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            background: #f1f5f9;
            color: #334155;
            font-weight: 600;
            border: 1px solid #e2e8f0;
        }

        .brand-tab.active {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }

        .archive-btn {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }

        .restore-btn {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .brand-logo {
            width: 55px;
            height: 55px;
            object-fit: contain;
            border-radius: 8px;
        }

        .table-actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .archive-form {
            display: inline;
        }

        .archive-form button {
            cursor: pointer;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }
    </style>

</head>

<body>

<?php include "../partials/menu.php"; ?>

<main class="admin-main">

    <div class="page-content">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <div>
                <h1>Brands</h1>

                <p>
                    Manage active and archived product brands.
                </p>
            </div>

            <?php if (!$isArchived): ?>

                <a href="add.php" class="btn btn-primary">
                    + Add Brand
                </a>

            <?php endif; ?>

        </div>

        <!-- ALERTS -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success">
                <?= htmlspecialchars($_GET['success']) ?>
            </div>

        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>

            <div class="alert alert-error">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>

        <?php endif; ?>

        <!-- TABS -->

        <div class="brand-tabs">

            <a
                href="index.php?view=active"
                class="brand-tab <?= !$isArchived ? 'active' : '' ?>"
            >
                Active Brands
            </a>

            <a
                href="index.php?view=archived"
                class="brand-tab <?= $isArchived ? 'active' : '' ?>"
            >
                Archived Brands
            </a>

        </div>

        <!-- SEARCH -->

        <div class="admin-card">

            <form method="GET" action="index.php">

                <input
                    type="hidden"
                    name="view"
                    value="<?= htmlspecialchars($view) ?>"
                >

                <div class="form-group">

                    <label for="search">
                        Search Brand
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="q"
                        value="<?= htmlspecialchars($search) ?>"
                        placeholder="Search brand name..."
                    >

                </div>

                <div class="form-actions" style="margin-top:10px;">

                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="index.php?view=<?= urlencode($view) ?>"
                            class="btn btn-secondary"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- BRAND TABLE -->

        <div class="admin-card">

            <div class="table-header">

                <div>

                    <h2>
                        <?= $isArchived ? 'Archived Brands' : 'Active Brands' ?>
                    </h2>

                    <p>
                        <?= $isArchived
                            ? 'Brands hidden from active brand listings.'
                            : 'All currently active brands.' ?>
                    </p>

                </div>

            </div>

            <div class="table-responsive">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Logo</th>
                            <th>Brand Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php $counter = 1; ?>

                        <?php while ($brand = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= $counter++ ?>
                                </td>

                                <td>

                                    <?php if (!empty($brand['logo'])): ?>

                                        <img
                                            src="../../uploads/brands/<?= htmlspecialchars($brand['logo']) ?>"
                                            alt="<?= htmlspecialchars($brand['name']) ?>"
                                            class="brand-logo"
                                        >

                                    <?php else: ?>

                                        <span>No Logo</span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($brand['name']) ?>
                                    </strong>
                                </td>

                                <td>

                                    <?php if ($brand['status'] === 'active'): ?>

                                        <span class="status-badge status-active">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="status-badge status-inactive">
                                            Archived
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="table-actions">

                                        <?php if (!$isArchived): ?>

                                            <a
                                                href="edit.php?id=<?= (int)$brand['id'] ?>"
                                                class="btn btn-sm btn-secondary"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="delete.php"
                                                class="archive-form"
                                                onsubmit="return confirm('Are you sure you want to archive this brand?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$brand['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="archive"
                                                >

                                                <button
                                                    type="submit"
                                                    class="archive-btn"
                                                >
                                                    Archive
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <form
                                                method="POST"
                                                action="delete.php"
                                                class="archive-form"
                                                onsubmit="return confirm('Restore this brand?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$brand['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="restore"
                                                >

                                                <button
                                                    type="submit"
                                                    class="restore-btn"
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

                        <tr>

                            <td colspan="5" style="text-align:center;padding:40px;">

                                <h3>
                                    <?= $isArchived
                                        ? 'No Archived Brands'
                                        : 'No Active Brands Found' ?>
                                </h3>

                                <p>
                                    <?= $search !== ''
                                        ? 'No brand matches your search.'
                                        : 'No brands available in this section.' ?>
                                </p>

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

<script>

    document.querySelectorAll(".alert").forEach(function(alert) {

        setTimeout(function() {

            alert.classList.add("hide");

            setTimeout(function() {
                alert.remove();
            }, 500);

        }, 3000);

    });

</script>

</body>
</html>
