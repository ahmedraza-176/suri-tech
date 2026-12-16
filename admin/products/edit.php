<?php
require_once __DIR__ . '/../auth/admin-guard.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* PRODUCT ID */
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id <= 0) {
    header("Location: index.php");
    exit();
}

/* FETCH PRODUCT */
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: index.php");
    exit();
}

/* FETCH CATEGORIES */
$category_result = mysqli_query(
    $conn,
    "SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC"
);

if (!$category_result) {
    die("Unable to load categories.");
}

/* FETCH BRANDS */
$brand_result = mysqli_query(
    $conn,
    "SELECT id, name FROM brands WHERE status = 'active' ORDER BY name ASC"
);

if (!$brand_result) {
    die("Unable to load brands.");
}

/* FETCH PRODUCT IMAGES */
$image_stmt = mysqli_prepare(
    $conn,
    "SELECT id, image, is_primary
     FROM product_images
     WHERE product_id = ?
     ORDER BY is_primary DESC, id ASC"
);

mysqli_stmt_bind_param($image_stmt, "i", $product_id);
mysqli_stmt_execute($image_stmt);

$image_result = mysqli_stmt_get_result($image_stmt);
$product_images = [];

while ($image = mysqli_fetch_assoc($image_result)) {
    $product_images[] = $image;
}

mysqli_stmt_close($image_stmt);

/* FETCH PRODUCT ATTRIBUTES */
$spec_stmt = mysqli_prepare(
    $conn,
    "SELECT spec_name, spec_value
     FROM product_specs
     WHERE product_id = ?
     ORDER BY id ASC"
);

if (!$spec_stmt) {
    die("Unable to load product attributes.");
}

mysqli_stmt_bind_param($spec_stmt, "i", $product_id);
mysqli_stmt_execute($spec_stmt);
$spec_result = mysqli_stmt_get_result($spec_stmt);
$product_specs = [];

while ($spec = mysqli_fetch_assoc($spec_result)) {
    $product_specs[] = $spec;
}

mysqli_stmt_close($spec_stmt);

$bulk_product_specs = [];
foreach ($product_specs as $spec) {
    $bulk_product_specs[] = $spec['spec_name'] . ': ' . $spec['spec_value'];
}
$bulk_product_specs = implode(PHP_EOL, $bulk_product_specs);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - E-Commerce Store</title>

    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">

    <style>
        .product-image-grid,
        .image-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
            gap: 15px;
            margin: 18px 0;
        }

        .product-image-card,
        .preview-card {
            position: relative;
            min-width: 0;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 9px;
            background: #fff;
            overflow: hidden;
        }

        .product-image-card img,
        .preview-card img {
            display: block;
            width: 100%;
            height: 125px;
            object-fit: contain;
            background: #fff;
            border-radius: 8px;
        }

        .image-label {
            display: block;
            margin-top: 9px;
            padding: 6px 4px;
            text-align: center;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #e0f2fe;
            color: #075985;
        }

        .primary-label {
            background: #dcfce7;
            color: #166534;
        }

        .remove-image-btn {
            position: absolute;
            top: 7px;
            right: 7px;
            z-index: 5;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 50%;
            background: #ef4444;
            color: white;
            font-size: 23px;
            line-height: 1;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,.2);
            transition: .2s;
        }

        .remove-image-btn:hover {
            background: #b91c1c;
            transform: scale(1.08);
        }

        .image-help {
            display: block;
            margin-top: 7px;
            color: #64748b;
            font-size: 12px;
        }

        .image-section-heading {
            margin: 20px 0 9px;
            font-size: 14px;
            font-weight: 600;
        }

        .product-spec-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 12px;
        }

        @media (max-width: 640px) {
            .product-spec-row {
                grid-template-columns: 1fr 1fr;
            }

            .product-spec-row .remove-product-spec {
                grid-column: 1 / -1;
            }
        }

        .removed-image {
            opacity: .35;
            border: 2px dashed #ef4444;
        }

        .removed-image .image-label {
            background: #fee2e2;
            color: #991b1b;
        }

        @media(max-width: 500px) {
            .product-image-grid,
            .image-preview {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>

<body>

<?php include "../partials/menu.php"; ?>

<main class="admin-main">
    <div class="page-content">

        <div class="page-header">
            <div>
                <h1>Edit Product</h1>
                <p>Update product information and product gallery.</p>
            </div>

            <a href="index.php" class="btn btn-secondary">
                &larr; Back to Products
            </a>
        </div>

        <div class="admin-card">

            <form
                action="edit-process.php"
                method="POST"
                enctype="multipart/form-data"
                id="editProductForm"
            >

                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                <!-- REMOVED EXISTING IMAGE IDS WILL BE ADDED HERE -->
                <div id="removedImagesContainer"></div>

                <!-- BASIC INFORMATION -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Basic Information</h2>
                        <p>Update the product name, category and brand.</p>
                    </div>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="name">Product Name <span>*</span></label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?= e($product['name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="sku">SKU</label>
                            <input
                                type="text"
                                id="sku"
                                name="sku"
                                value="<?= e($product['sku']) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label for="category_id">Category <span>*</span></label>

                            <select id="category_id" name="category_id" required>
                                <option value="">Select Category</option>

                                <?php while ($category = mysqli_fetch_assoc($category_result)): ?>
                                    <option
                                        value="<?= (int)$category['id'] ?>"
                                        <?= ((int)$product['category_id'] === (int)$category['id']) ? 'selected' : '' ?>
                                    >
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="brand_id">Brand</label>

                            <select id="brand_id" name="brand_id">
                                <option value="">Select Brand</option>

                                <?php while ($brand = mysqli_fetch_assoc($brand_result)): ?>
                                    <option
                                        value="<?= (int)$brand['id'] ?>"
                                        <?= ((int)($product['brand_id'] ?? 0) === (int)$brand['id']) ? 'selected' : '' ?>
                                    >
                                        <?= e($brand['name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="condition_type">Condition</label>

                            <select id="condition_type" name="condition_type">
                                <option value="new" <?= $product['condition_type'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="used" <?= $product['condition_type'] === 'used' ? 'selected' : '' ?>>Used</option>
                                <option value="refurbished" <?= $product['condition_type'] === 'refurbished' ? 'selected' : '' ?>>Refurbished</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="warranty">Warranty</label>
                            <input
                                type="text"
                                id="warranty"
                                name="warranty"
                                value="<?= e($product['warranty']) ?>"
                            >
                        </div>

                    </div>
                </div>

                <!-- PRICE AND STOCK -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Price & Stock</h2>
                        <p>Update pricing and inventory.</p>
                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="price">Regular Price <span>*</span></label>
                            <input
                                type="number"
                                id="price"
                                name="price"
                                value="<?= e($product['price']) ?>"
                                min="0.01"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="sale_price">Sale Price</label>
                            <input
                                type="number"
                                id="sale_price"
                                name="sale_price"
                                value="<?= $product['sale_price'] !== null ? e($product['sale_price']) : '' ?>"
                                min="0.01"
                                step="0.01"
                            >
                        </div>

                        <div class="form-group">
                            <label for="stock">Stock Quantity <span>*</span></label>
                            <input
                                type="number"
                                id="stock"
                                name="stock"
                                value="<?= (int)$product['stock'] ?>"
                                min="0"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>

                            <select id="status" name="status">
                                <option value="available" <?= $product['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="out_of_stock" <?= $product['status'] === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                                <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- DESCRIPTION -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Description</h2>
                        <p>Write product specifications and details.</p>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>

                        <textarea id="description" name="description" rows="7"><?= e($product['description']) ?></textarea>
                    </div>

                </div>

                <!-- PRODUCT ATTRIBUTES -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Attributes</h2>
                        <p>Add structured specifications used by the storefront filters.</p>
                    </div>

                    <div class="form-group">
                        <label for="bulkProductSpecs">Paste all specifications</label>
                        <textarea
                            id="bulkProductSpecs"
                            name="specifications_bulk"
                            rows="10"
                            maxlength="50000"
                            placeholder="Brand: Lenovo&#10;Generation: 13th Generation&#10;Processor Type: 13th Gen Intel Core i5-13450HX&#10;&#10;Or paste two columns from a spreadsheet."
                        ><?= e($bulk_product_specs) ?></textarea>
                        <input
                            type="hidden"
                            name="specifications_bulk_original_hash"
                            value="<?= hash('sha256', $bulk_product_specs) ?>"
                        >
                        <small class="image-help">
                            Update these lines using <strong>Name: Value</strong> or two tab-separated columns. Changed pasted specs replace the saved set; the individual-row editor still works when this text is unchanged.
                        </small>
                    </div>

                    <details class="form-group">
                        <summary>Edit specifications one at a time</summary>
                        <div id="productSpecRows">
                            <?php foreach ($product_specs as $spec): ?>
                                <div class="product-spec-row">
                                    <div class="form-group">
                                        <label>Attribute name</label>
                                        <input
                                            type="text"
                                            name="spec_name[]"
                                            maxlength="100"
                                            value="<?= e($spec['spec_name']) ?>"
                                            placeholder="e.g. Interface or Form Factor"
                                        >
                                    </div>
                                    <div class="form-group">
                                        <label>Attribute value</label>
                                        <input
                                            type="text"
                                            name="spec_value[]"
                                            maxlength="255"
                                            value="<?= e($spec['spec_value']) ?>"
                                            placeholder="e.g. NVMe, M.2, SATA"
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-secondary remove-product-spec"
                                    >
                                        Remove
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <template id="productSpecTemplate">
                            <div class="product-spec-row">
                                <div class="form-group">
                                    <label>Attribute name</label>
                                    <input
                                        type="text"
                                        name="spec_name[]"
                                        maxlength="100"
                                        placeholder="e.g. Interface or Form Factor"
                                    >
                                </div>
                                <div class="form-group">
                                    <label>Attribute value</label>
                                    <input
                                        type="text"
                                        name="spec_value[]"
                                        maxlength="255"
                                        placeholder="e.g. NVMe, M.2, SATA"
                                    >
                                </div>
                                <button
                                    type="button"
                                    class="btn btn-secondary remove-product-spec"
                                >
                                    Remove
                                </button>
                            </div>
                        </template>

                        <button type="button" class="btn btn-secondary" id="addProductSpec">
                            Add Attribute
                        </button>

                        <small class="image-help">
                            SSD menu types are read from attributes named Type, Interface or Form Factor.
                        </small>
                    </details>

                </div>

                <!-- PRODUCT IMAGES -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Images</h2>
                        <p>Remove existing photos or add new ones.</p>
                    </div>

                    <h3 class="image-section-heading">Existing Product Photos</h3>

                    <?php if (!empty($product_images)): ?>

                        <div class="product-image-grid" id="existingImageGrid">

                            <?php foreach ($product_images as $image): ?>

                                <div
                                    class="product-image-card existing-image-card"
                                    data-image-id="<?= (int)$image['id'] ?>"
                                    data-primary="<?= (int)$image['is_primary'] ?>"
                                >

                                    <button
                                        type="button"
                                        class="remove-image-btn remove-existing-image"
                                        title="Remove this photo"
                                        aria-label="Remove this photo"
                                    >&times;</button>

                                    <img
                                        src="../../uploads/products/<?= e($image['image']) ?>"
                                        alt="<?= e($product['name']) ?>"
                                    >

                                    <span class="image-label <?= (int)$image['is_primary'] === 1 ? 'primary-label' : '' ?>">
                                        <?= (int)$image['is_primary'] === 1 ? 'Primary Image' : 'Gallery Image' ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p>No product images found.</p>

                    <?php endif; ?>

                    <!-- REPLACE PRIMARY -->
                    <div class="form-group">

                        <h3 class="image-section-heading">Replace Primary Image</h3>

                        <input
                            type="file"
                            id="product_image"
                            name="product_image"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small class="image-help">
                            Select one image to replace the current primary image.
                            Click × on its preview to cancel the selection.
                        </small>

                        <div id="primaryPreview" class="image-preview"></div>

                    </div>

                    <!-- ADD GALLERY -->
                    <div class="form-group">

                        <h3 class="image-section-heading">Add More Gallery Images</h3>

                        <input
                            type="file"
                            id="product_images"
                            name="product_images[]"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                        >

                        <small class="image-help">
                            Select multiple images. You can remove any selected photo before updating.
                            Maximum 10 images per product.
                        </small>

                        <div id="galleryPreview" class="image-preview"></div>

                    </div>

                </div>

                <!-- PRODUCT OPTIONS -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Options</h2>
                    </div>

                    <div class="form-checkbox">
                        <input
                            type="checkbox"
                            id="featured"
                            name="featured"
                            value="1"
                            <?= !empty($product['featured']) ? 'checked' : '' ?>
                        >

                        <label for="featured">Mark this product as Featured</label>
                    </div>

                </div>

                <!-- BUTTONS -->
                <div class="form-actions">

                    <a href="index.php" class="btn btn-secondary">Cancel</a>

                    <button type="submit" name="update_product" class="btn btn-primary">
                        Update Product
                    </button>

                </div>

            </form>

        </div>
    </div>
</main>

<?php include "../partials/footer.php"; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const specRows = document.getElementById("productSpecRows");
    const specTemplate = document.getElementById("productSpecTemplate");
    const addSpecButton = document.getElementById("addProductSpec");

    if (specRows && specTemplate && addSpecButton) {
        function addSpecRow() {
            specRows.appendChild(specTemplate.content.cloneNode(true));
        }

        addSpecButton.addEventListener("click", addSpecRow);
        specRows.addEventListener("click", function (event) {
            const removeButton = event.target.closest(".remove-product-spec");
            if (removeButton) {
                removeButton.closest(".product-spec-row").remove();
            }
        });

        if (specRows.children.length === 0) {
            addSpecRow();
        }
    }

    const form = document.getElementById("editProductForm");
    const removedContainer = document.getElementById("removedImagesContainer");

    const primaryInput = document.getElementById("product_image");
    const galleryInput = document.getElementById("product_images");

    const primaryPreview = document.getElementById("primaryPreview");
    const galleryPreview = document.getElementById("galleryPreview");

    const removedIds = new Set();

    let galleryFiles = [];
    let primaryFile = null;

    /* =====================================
       EXISTING IMAGE REMOVE
    ====================================== */

    document.querySelectorAll(".remove-existing-image").forEach(button => {

        button.addEventListener("click", function () {

            const card = this.closest(".existing-image-card");
            const imageId = card.dataset.imageId;

            if (removedIds.has(imageId)) {
                return;
            }

            removedIds.add(imageId);
            card.classList.add("removed-image");

            this.textContent = "↶";
            this.title = "Undo removal";

            const label = card.querySelector(".image-label");
            label.textContent = "Will be removed";

            const hidden = document.createElement("input");
            hidden.type = "hidden";
            hidden.name = "remove_image_ids[]";
            hidden.value = imageId;
            hidden.dataset.imageId = imageId;

            removedContainer.appendChild(hidden);

            this.classList.add("undo-remove-image");

            this.onclick = function () {

                removedIds.delete(imageId);
                card.classList.remove("removed-image");

                label.textContent =
                    Number(card.dataset.primary) === 1
                        ? "Primary Image"
                        : "Gallery Image";

                if (Number(card.dataset.primary) === 1) {
                    label.classList.add("primary-label");
                }

                hidden.remove();

                this.textContent = "×";
                this.title = "Remove this photo";
                this.classList.remove("undo-remove-image");

                this.onclick = null;
                this.addEventListener("click", removeHandler);
            };

            function removeHandler() {}
        });

    });

    /* =====================================
       PREVIEW CARD
    ====================================== */

    function createPreviewCard(file, index, isPrimary) {

        const card = document.createElement("div");
        card.className = "preview-card";

        const img = document.createElement("img");
        const objectUrl = URL.createObjectURL(file);

        img.src = objectUrl;
        img.alt = file.name;

        img.onload = function () {
            URL.revokeObjectURL(objectUrl);
        };

        const removeButton = document.createElement("button");
        removeButton.type = "button";
        removeButton.className = "remove-image-btn";
        removeButton.innerHTML = "&times;";
        removeButton.title = "Remove selected photo";

        removeButton.addEventListener("click", function () {

            if (isPrimary) {
                primaryFile = null;
                primaryInput.value = "";
                renderPrimaryPreview();
            } else {
                galleryFiles.splice(index, 1);
                updateGalleryInput();
                renderGalleryPreview();
            }

        });

        const label = document.createElement("span");
        label.className = "image-label";

        if (isPrimary) {
            label.classList.add("primary-label");
            label.textContent = "New Primary Image";
        } else {
            label.textContent = "New Gallery Image " + (index + 1);
        }

        card.appendChild(img);
        card.appendChild(removeButton);
        card.appendChild(label);

        return card;
    }

    /* =====================================
       PRIMARY IMAGE PREVIEW
    ====================================== */

    function renderPrimaryPreview() {

        primaryPreview.innerHTML = "";

        if (primaryFile) {
            primaryPreview.appendChild(
                createPreviewCard(primaryFile, 0, true)
            );
        }
    }

    primaryInput.addEventListener("change", function () {

        primaryFile = this.files.length ? this.files[0] : null;
        renderPrimaryPreview();

    });

    /* =====================================
       GALLERY FILE INPUT UPDATE
    ====================================== */

    function updateGalleryInput() {

        const dataTransfer = new DataTransfer();

        galleryFiles.forEach(file => {
            dataTransfer.items.add(file);
        });

        galleryInput.files = dataTransfer.files;
    }

    /* =====================================
       GALLERY PREVIEW
    ====================================== */

    function renderGalleryPreview() {

        galleryPreview.innerHTML = "";

        galleryFiles.forEach((file, index) => {

            galleryPreview.appendChild(
                createPreviewCard(file, index, false)
            );

        });
    }

    galleryInput.addEventListener("change", function () {

        galleryFiles = Array.from(this.files);

        renderGalleryPreview();

    });

    /* =====================================
       PREVENT TOO MANY IMAGES
    ====================================== */

    form.addEventListener("submit", function (event) {

        const existingCount =
            document.querySelectorAll(".existing-image-card").length;

        const removedCount = removedIds.size;

        const remainingExisting = existingCount - removedCount;

        const newPrimaryCount = primaryFile ? 1 : 0;

        const totalImages =
            remainingExisting + newPrimaryCount + galleryFiles.length;

        if (totalImages > 10) {
            event.preventDefault();

            alert(
                "Maximum 10 images are allowed. Currently selected: " +
                totalImages
            );

            return;
        }

        if (totalImages === 0) {
            event.preventDefault();
            alert("Please keep or select at least one product image.");
        }

    });

});
</script>

</body>
</html>