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

/* =========================================
   FETCH ACTIVE CATEGORIES
========================================= */
$category_sql = "
    SELECT id, name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
";

$category_result = mysqli_query($conn, $category_sql);

if (!$category_result) {
    die("Unable to load categories.");
}

/* =========================================
   FETCH ACTIVE BRANDS
========================================= */
$brand_sql = "
    SELECT id, name
    FROM brands
    WHERE status = 'active'
    ORDER BY name ASC
";

$brand_result = mysqli_query($conn, $brand_sql);

if (!$brand_result) {
    die("Unable to load brands.");
}

/* =========================================
   PC BUILDER CATEGORY NAMES
========================================= */
$pcBuilderCategories = [
    'Processors',
    'Motherboards',
    'RAM',
    'Storage',
    'Graphics Cards',
    'Power Supplies',
    'PC Cases',
    'Cooling',
    'Monitors'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product - E-Commerce Store</title>

    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">

    <style>
        .category-help {
            display: block;
            margin-top: 7px;
            font-size: 12px;
            color: #64748b;
            line-height: 1.6;
        }

        .image-help {
            display: block;
            margin-top: 7px;
            font-size: 12px;
            color: #64748b;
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
    </style>
</head>

<body>

<?php include "../partials/menu.php"; ?>

<main class="admin-main">
    <div class="page-content">

        <!-- PAGE HEADER -->
        <div class="page-header">
            <div>
                <h1>Add Product</h1>
                <p>Add a new product to your store and PC Builder.</p>
            </div>

            <a href="index.php" class="btn btn-secondary">
                &larr; Back to Products
            </a>
        </div>

        <div class="admin-card">

            <form
                action="add-process.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <!-- BASIC INFORMATION -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Basic Information</h2>
                        <p>Enter the main product information.</p>
                    </div>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="name">
                                Product Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Enter product name"
                                maxlength="255"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="sku">SKU</label>

                            <input
                                type="text"
                                id="sku"
                                name="sku"
                                placeholder="Example: CPU-001"
                            >
                        </div>

                        <div class="form-group">
                            <label for="category_id">
                                Category <span>*</span>
                            </label>

                            <select
                                id="category_id"
                                name="category_id"
                                required
                            >
                                <option value="">Select Category</option>

                                <?php while ($category = mysqli_fetch_assoc($category_result)): ?>
                                    <option
                                        value="<?= (int)$category['id'] ?>"
                                        data-category-name="<?= e($category['name']) ?>"
                                    >
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endwhile; ?>

                            </select>

                            <small class="category-help">
                                PC Builder categories: Processors, Motherboards,
                                RAM, Storage, Graphics Cards, Power Supplies,
                                PC Cases, Cooling and Monitors.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="brand_id">Brand</label>

                            <select id="brand_id" name="brand_id">
                                <option value="">Select Brand</option>

                                <?php while ($brand = mysqli_fetch_assoc($brand_result)): ?>
                                    <option value="<?= (int)$brand['id'] ?>">
                                        <?= e($brand['name']) ?>
                                    </option>
                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label for="condition_type">Condition</label>

                            <select
                                id="condition_type"
                                name="condition_type"
                            >
                                <option value="new">New</option>
                                <option value="used">Used</option>
                                <option value="refurbished">Refurbished</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="warranty">Warranty</label>

                            <input
                                type="text"
                                id="warranty"
                                name="warranty"
                                placeholder="Example: 1 Year"
                            >
                        </div>

                    </div>
                </div>

                <!-- PRICE AND STOCK -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Price & Stock</h2>
                        <p>Set product pricing and inventory.</p>
                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="price">
                                Regular Price (Rs.) <span>*</span>
                            </label>

                            <input
                                type="number"
                                id="price"
                                name="price"
                                placeholder="0.00"
                                min="0"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="sale_price">Sale Price (Rs.)</label>

                            <input
                                type="number"
                                id="sale_price"
                                name="sale_price"
                                placeholder="Leave empty for no sale"
                                min="0"
                                step="0.01"
                            >

                            <small class="image-help">
                                Sale price should be lower than regular price.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="stock">
                                Stock Quantity <span>*</span>
                            </label>

                            <input
                                type="number"
                                id="stock"
                                name="stock"
                                placeholder="0"
                                min="0"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>

                            <select id="status" name="status">
                                <option value="available">Available</option>
                                <option value="out_of_stock">Out of Stock</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- DESCRIPTION -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Description</h2>
                        <p>Add product specifications and details.</p>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            rows="7"
                            placeholder="Enter product specifications, features and details..."
                        ></textarea>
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
        ></textarea>
        <small class="image-help">
            One specification per line: <strong>Name: Value</strong> or two tab-separated columns. Pasted specs replace the individual rows below when supplied.
        </small>
    </div>

    <details class="form-group">
        <summary>Edit specifications one at a time</summary>
        <div id="productSpecRows"></div>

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
        <h2>Product Gallery</h2>
        <p>Select multiple product images and remove any unwanted photo before uploading.</p>
    </div>

    <div class="form-group">

        <label for="product_images">
            Product Images <span>*</span>
        </label>

        <input
            type="file"
            id="product_images"
            name="product_images[]"
            accept="image/jpeg,image/png,image/webp"
            multiple
            required
        >

        <small class="image-help">
            Select multiple images. Click the red × button on any photo to remove it.
            The first remaining image will become the Primary Image.
        </small>

    </div>

    <div id="imagePreview" class="image-preview-grid"></div>

</div>

<style>
.image-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 16px;
    margin-top: 20px;
}

.preview-item {
    position: relative;
    overflow: hidden;
    border: 1px solid #dce3eb;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.preview-item img {
    width: 100%;
    height: 135px;
    object-fit: contain;
    display: block;
    padding: 8px;
}

.preview-label {
    display: block;
    padding: 10px 5px;
    text-align: center;
    font-size: 12px;
    background: #eaf3ff;
    color: #1769c2;
    font-weight: 600;
}

.primary-label {
    background: #dcfce7;
    color: #166534;
}

/* REMOVE PHOTO BUTTON */
.remove-image-btn {
    position: absolute;
    top: 7px;
    right: 7px;
    z-index: 5;
    width: 30px;
    height: 30px;
    border: none;
    border-radius: 50%;
    background: #ef4444;
    color: #fff;
    font-size: 21px;
    font-weight: 700;
    line-height: 1;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,.20);
    transition: .2s ease;
}

.remove-image-btn:hover {
    background: #b91c1c;
    transform: scale(1.1);
}

@media(max-width: 500px) {
    .image-preview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const input = document.getElementById("product_images");
    const preview = document.getElementById("imagePreview");

    let renderVersion = 0;

    function renderImages() {

        const currentVersion = ++renderVersion;

        preview.innerHTML = "";

        const files = Array.from(input.files);

        if (files.length === 0) {
            return;
        }

        files.forEach(function (file, index) {

            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {

                // Ignore old previews after removing a photo.
                if (currentVersion !== renderVersion) {
                    return;
                }

                const item = document.createElement("div");
                item.className = "preview-item";

                const img = document.createElement("img");
                img.src = event.target.result;
                img.alt = "Product Image";

                const removeBtn = document.createElement("button");
                removeBtn.type = "button";
                removeBtn.className = "remove-image-btn";
                removeBtn.innerHTML = "&times;";
                removeBtn.title = "Remove this photo";
                removeBtn.setAttribute("aria-label", "Remove image");

                removeBtn.addEventListener("click", function () {

                    const updatedFiles = new DataTransfer();

                    Array.from(input.files).forEach(function (selectedFile, fileIndex) {

                        if (fileIndex !== index) {
                            updatedFiles.items.add(selectedFile);
                        }

                    });

                    // Update actual input files so removed photo won't upload.
                    input.files = updatedFiles.files;

                    // Refresh preview and Primary Image labels.
                    renderImages();

                });

                const label = document.createElement("span");
                label.className = "preview-label";

                if (index === 0) {
                    label.classList.add("primary-label");
                    label.textContent = "Primary Image";
                } else {
                    label.textContent = "Gallery Image " + (index + 1);
                }

                item.appendChild(img);
                item.appendChild(removeBtn);
                item.appendChild(label);

                preview.appendChild(item);
            };

            reader.readAsDataURL(file);

        });
    }

    input.addEventListener("change", renderImages);

});
</script>

                <!-- PRODUCT OPTIONS -->
                <div class="form-section">

                    <div class="form-section-title">
                        <h2>Product Options</h2>
                        <p>Choose additional product settings.</p>
                    </div>

                    <div class="form-checkbox">
                        <input
                            type="checkbox"
                            id="featured"
                            name="featured"
                            value="1"
                        >

                        <label for="featured">
                            Mark this product as Featured
                        </label>
                    </div>

                </div>

                <!-- FORM BUTTONS -->
                <div class="form-actions">

                    <a href="index.php" class="btn btn-secondary">
                        Cancel
                    </a>

                    <button
                        type="submit"
                        name="add_product"
                        class="btn btn-primary"
                    >
                        Add Product
                    </button>

                </div>

            </form>

        </div>
    </div>
</main>

<?php include "../partials/footer.php"; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const rows = document.getElementById("productSpecRows");
    const template = document.getElementById("productSpecTemplate");
    const addButton = document.getElementById("addProductSpec");

    if (!rows || !template || !addButton) {
        return;
    }

    function addRow() {
        rows.appendChild(template.content.cloneNode(true));
    }

    addButton.addEventListener("click", addRow);
    rows.addEventListener("click", function (event) {
        const removeButton = event.target.closest(".remove-product-spec");
        if (removeButton) {
            removeButton.closest(".product-spec-row").remove();
        }
    });

    addRow();
});
</script>

</body>
</html>
