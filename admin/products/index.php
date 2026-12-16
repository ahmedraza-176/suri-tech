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

if (empty($_SESSION['products_csrf'])) {
    $_SESSION['products_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['products_csrf'];

/* =========================================
   ARCHIVE / RESTORE ACTION
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);
    $postedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($postedToken) ||
        !hash_equals($csrfToken, $postedToken) ||
        $productId <= 0
    ) {
        header("Location: index.php?error=Invalid+request");
        exit();
    }

    if ($action === 'archive') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET status = 'inactive',
                 featured = 0
             WHERE id = ?
             LIMIT 1"
        );

        if (!$stmt) {
            error_log("Product archive prepare error: " . mysqli_error($conn));
            header("Location: index.php?error=Product+could+not+be+archived");
            exit();
        }

        mysqli_stmt_bind_param($stmt, "i", $productId);

        try {
            $success = mysqli_stmt_execute($stmt);
        } catch (mysqli_sql_exception $exception) {
            error_log("Product archive error: " . $exception->getMessage());
            mysqli_stmt_close($stmt);
            header("Location: index.php?error=Product+could+not+be+archived");
            exit();
        }

        mysqli_stmt_close($stmt);

        if ($success) {
            header("Location: index.php?success=Product+archived+successfully");
        } else {
            header("Location: index.php?error=Product+could+not+be+archived");
        }

        exit();
    }

    if ($action === 'restore') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET status = 'available'
             WHERE id = ?
             LIMIT 1"
        );

        if (!$stmt) {
            error_log("Product restore prepare error: " . mysqli_error($conn));
            header("Location: index.php?view=archived&error=Product+could+not+be+restored");
            exit();
        }

        mysqli_stmt_bind_param($stmt, "i", $productId);

        try {
            $success = mysqli_stmt_execute($stmt);
        } catch (mysqli_sql_exception $exception) {
            error_log("Product restore error: " . $exception->getMessage());
            mysqli_stmt_close($stmt);
            header("Location: index.php?view=archived&error=Product+could+not+be+restored");
            exit();
        }

        mysqli_stmt_close($stmt);

        if ($success) {
            header("Location: index.php?success=Product+restored+successfully");
        } else {
            header("Location: index.php?view=archived&error=Product+could+not+be+restored");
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
   FETCH PRODUCTS
========================================= */

$statusCondition = $isArchivedView
    ? "products.status = 'inactive'"
    : "products.status <> 'inactive'";

$sql = "
    SELECT
        products.id,
        products.name,
        products.sku,
        products.price,
        products.sale_price,
        products.stock,
        products.condition_type,
        products.status,
        products.featured,
        products.created_at,

        categories.name AS category_name,
        brands.name AS brand_name,
        product_images.image AS primary_image

    FROM products

    LEFT JOIN categories
        ON products.category_id = categories.id

    LEFT JOIN brands
        ON products.brand_id = brands.id

    LEFT JOIN product_images
        ON products.id = product_images.product_id
        AND product_images.is_primary = 1

    WHERE $statusCondition
";

if ($search !== '') {
    $sql .= "
        AND (
            products.name LIKE ?
            OR products.sku LIKE ?
        )
    ";
}

$sql .= " ORDER BY products.created_at DESC";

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
        <?= $isArchivedView ? 'Archived Products' : 'Products' ?> - E-Commerce Store
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css?v=20261203"
    >

    <style>
        .product-view-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .product-view-tabs a {
            display: inline-flex;
            align-items: center;
            padding: 10px 17px;
            border-radius: 7px;
            text-decoration: none;
            border: 1px solid #ddd;
            color: #333;
            background: #fff;
            font-weight: 600;
        }

        .product-view-tabs a.active {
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

        <!-- PAGE HEADER -->

        <div class="page-header">

            <div>

                <h1>
                    <?= $isArchivedView ? 'Archived Products' : 'Products' ?>
                </h1>

                <p>
                    <?= $isArchivedView
                        ? 'View and restore archived products.'
                        : 'Manage your store products.'
                    ?>
                </p>

            </div>

            <?php if (!$isArchivedView): ?>

                <a href="add.php" class="btn btn-primary">
                    + Add Product
                </a>

            <?php endif; ?>

        </div>

        <!-- PRODUCT TABS -->

        <div class="product-view-tabs">

            <a
                href="index.php"
                class="<?= !$isArchivedView ? 'active' : '' ?>"
            >
                Active Products
            </a>

            <a
                href="index.php?view=archived"
                class="<?= $isArchivedView ? 'active' : '' ?>"
            >
                Archived Products
            </a>

        </div>

        <!-- MESSAGES -->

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

        <?php if ($isArchivedView): ?>

            <div class="archived-notice">
                These products are archived. Restore one to move it back to Active Products.
            </div>

        <?php endif; ?>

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
                        Search Product
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="q"
                        value="<?= htmlspecialchars($search) ?>"
                        placeholder="Search product name or SKU..."
                    >

                </div>

                <div
                    class="form-actions"
                    style="margin-top: 15px;"
                >

                    <button type="submit" class="btn btn-primary">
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

        <!-- PRODUCTS TABLE -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php $row_number = 1; ?>

                        <?php while ($product = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <!-- ID -->

                                <td>
                                    <?= $row_number++ ?>
                                </td>

                                <!-- PRODUCT -->

                                <td>

                                    <div class="product-table-info">

                                        <?php if (!empty($product['primary_image'])): ?>

                                            <img
                                                src="../../uploads/products/<?= htmlspecialchars($product['primary_image']) ?>"
                                                alt="<?= htmlspecialchars($product['name']) ?>"
                                                class="product-table-image"
                                            >

                                        <?php else: ?>

                                            <div class="product-image-placeholder">
                                                No Image
                                            </div>

                                        <?php endif; ?>

                                        <div>

                                            <strong>
                                                <?= htmlspecialchars($product['name']) ?>
                                            </strong>

                                            <?php if (!empty($product['sku'])): ?>

                                                <span>
                                                    SKU: <?= htmlspecialchars($product['sku']) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </td>

                                <!-- CATEGORY -->

                                <td>
                                    <?= htmlspecialchars($product['category_name'] ?? '—') ?>
                                </td>

                                <!-- BRAND -->

                                <td>
                                    <?= htmlspecialchars($product['brand_name'] ?? '—') ?>
                                </td>

                                <!-- PRICE -->

                                <td>

                                    <?php if ($product['sale_price'] !== null): ?>

                                        <div class="product-price">

                                            <strong>
                                                Rs. <?= number_format((float)$product['sale_price'], 2) ?>
                                            </strong>

                                            <del>
                                                Rs. <?= number_format((float)$product['price'], 2) ?>
                                            </del>

                                        </div>

                                    <?php else: ?>

                                        <strong>
                                            Rs. <?= number_format((float)$product['price'], 2) ?>
                                        </strong>

                                    <?php endif; ?>

                                </td>

                                <!-- STOCK -->

                                <td>
                                    <?= number_format((int)$product['stock']) ?>
                                </td>

                                <!-- CONDITION -->

                                <td>

                                    <span class="condition-badge">
                                        <?= htmlspecialchars(ucfirst($product['condition_type'] ?? '—')) ?>
                                    </span>

                                </td>

                                <!-- STATUS -->

                                <td>

                                    <span class="status status-<?= htmlspecialchars($product['status']) ?>">

                                        <?= htmlspecialchars(
                                            ucfirst(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $product['status']
                                                )
                                            )
                                        ) ?>

                                    </span>

                                </td>

                                <!-- FEATURED -->

                                <td>

                                    <?php if ($product['featured']): ?>

                                        <span class="featured-badge">
                                            Featured
                                        </span>

                                    <?php else: ?>

                                        <span class="not-featured">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- ACTIONS -->

                                <td>

                                    <div class="table-actions">

                                        <?php if (!$isArchivedView): ?>

                                            <a
                                                href="edit.php?id=<?= (int)$product['id'] ?>"
                                                class="action-btn edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="index.php"
                                                onsubmit="return confirm('Archive this product?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?= (int)$product['id'] ?>"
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
                                                href="delete.php?id=<?= (int)$product['id'] ?>"
                                                class="action-btn delete-btn"
                                                onclick="return confirm('Delete this product? This action cannot be undone.');"
                                            >
                                                Delete
                                            </a>

                                        <?php else: ?>

                                            <form
                                                method="POST"
                                                action="index.php?view=archived"
                                                onsubmit="return confirm('Restore this product?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?= (int)$product['id'] ?>"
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

                                            <a
                                                href="delete.php?id=<?= (int)$product['id'] ?>&amp;view=archived"
                                                class="action-btn delete-btn"
                                            >
                                                Delete
                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="10" class="empty-table">

                                <div class="empty-state">

                                    <h3>
                                        No Products Found
                                    </h3>

                                    <p>

                                        <?php if ($search !== ''): ?>

                                            No product matches
                                            "<strong><?= htmlspecialchars($search) ?></strong>".

                                        <?php elseif ($isArchivedView): ?>

                                            No archived products found.

                                        <?php else: ?>

                                            Start by adding your first product.

                                        <?php endif; ?>

                                    </p>

                                    <br>

                                    <?php if ($search !== ''): ?>

                                        <a
                                            href="<?= $isArchivedView ? 'index.php?view=archived' : 'index.php' ?>"
                                            class="btn btn-secondary"
                                        >
                                            Clear Search
                                        </a>

                                    <?php elseif (!$isArchivedView): ?>

                                        <a
                                            href="add.php"
                                            class="btn btn-primary"
                                        >
                                            + Add Product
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

<!-- AUTO HIDE ALERT -->

<script>
document.querySelectorAll(".alert").forEach(function (alert) {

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
