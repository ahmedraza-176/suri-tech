<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| DATABASE AND ADMIN SECURITY
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/auth/admin-guard.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection failed.");
}

$baseURL = '/E-commerce-store';

$uploadDir = __DIR__ . '/../uploads/hero-slides/';
$uploadURL = $baseURL . '/uploads/hero-slides/';

/*
|--------------------------------------------------------------------------
| CREATE UPLOAD DIRECTORY
|--------------------------------------------------------------------------
*/

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        die("Unable to create hero-slides upload folder.");
    }
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['hero_csrf'])) {
    $_SESSION['hero_csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function heroEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function heroRedirect() {
    header("Location: homepage-hero.php");
    exit();
}

function heroDeleteImage($image) {

    $prefix = '/E-commerce-store/uploads/hero-slides/';

    if (strpos($image, $prefix) !== 0) {
        return;
    }

    $filename = basename($image);

    $path = __DIR__ . '/../uploads/hero-slides/' . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

function heroUpload($file, $uploadDir, $uploadURL) {

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Image upload failed.");
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Image must be smaller than 5MB.");
    }

    $imageInfo = getimagesize($file['tmp_name']);

    if (!$imageInfo) {
        throw new Exception("Please upload a valid image.");
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $mime = $imageInfo['mime'];

    if (!isset($allowed[$mime])) {
        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
    }

    $filename = 'hero_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];

    if (!move_uploaded_file(
        $file['tmp_name'],
        $uploadDir . $filename
    )) {
        throw new Exception("Unable to save image.");
    }

    return $uploadURL . $filename;
}

/*
|--------------------------------------------------------------------------
| MESSAGES
|--------------------------------------------------------------------------
*/

$error = '';
$success = '';

if (!empty($_SESSION['hero_success'])) {
    $success = $_SESSION['hero_success'];
    unset($_SESSION['hero_success']);
}


/*
|--------------------------------------------------------------------------
| HANDLE POST REQUESTS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['hero_csrf'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please refresh the page.");
        }

        $action = $_POST['action'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | ADD NEW BANNER
        |--------------------------------------------------------------------------
        */

        if ($action === 'add') {

            $heading = trim($_POST['heading'] ?? '');
            $highlight = trim($_POST['highlight_text'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $badge = trim($_POST['badge_text'] ?? '');

            $primaryText = trim($_POST['primary_button_text'] ?? 'Explore Products');
            $primaryLink = trim($_POST['primary_button_link'] ?? '/E-commerce-store/products/index.php');

            $secondaryText = trim($_POST['secondary_button_text'] ?? 'Build Your PC');
            $secondaryLink = trim($_POST['secondary_button_link'] ?? '/E-commerce-store/build-pc.php');

            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $status = isset($_POST['is_active']) ? 'active' : 'inactive';

            if ($heading === '') {
                throw new Exception("Heading is required.");
            }

            $image = heroUpload(
                $_FILES['image'] ?? [],
                $uploadDir,
                $uploadURL
            );

            if (!$image) {
                throw new Exception("Please select a banner image.");
            }

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO homepage_hero_slides
                (
                    heading,
                    highlight_text,
                    description,
                    badge_text,
                    image,
                    primary_button_text,
                    primary_button_link,
                    secondary_button_text,
                    secondary_button_link,
                    sort_order,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssssssssis",
                $heading,
                $highlight,
                $description,
                $badge,
                $image,
                $primaryText,
                $primaryLink,
                $secondaryText,
                $secondaryLink,
                $sortOrder,
                $status
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['hero_success'] = 'Banner added successfully!';
            heroRedirect();
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE BANNER
        |--------------------------------------------------------------------------
        */

        if ($action === 'update') {

            $id = (int)($_POST['id'] ?? 0);

            $heading = trim($_POST['heading'] ?? '');
            $highlight = trim($_POST['highlight_text'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $badge = trim($_POST['badge_text'] ?? '');

            $primaryText = trim($_POST['primary_button_text'] ?? '');
            $primaryLink = trim($_POST['primary_button_link'] ?? '');

            $secondaryText = trim($_POST['secondary_button_text'] ?? '');
            $secondaryLink = trim($_POST['secondary_button_link'] ?? '');

            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $status = isset($_POST['is_active']) ? 'active' : 'inactive';

            if ($id <= 0 || $heading === '') {
                throw new Exception("Invalid banner information.");
            }

            $stmt = mysqli_prepare(
                $conn,
                "SELECT image FROM homepage_hero_slides WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $oldSlide = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$oldSlide) {
                throw new Exception("Banner not found.");
            }

            $newImage = heroUpload(
                $_FILES['image'] ?? [],
                $uploadDir,
                $uploadURL
            );

            if ($newImage) {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE homepage_hero_slides SET
                    heading = ?,
                    highlight_text = ?,
                    description = ?,
                    badge_text = ?,
                    image = ?,
                    primary_button_text = ?,
                    primary_button_link = ?,
                    secondary_button_text = ?,
                    secondary_button_link = ?,
                    sort_order = ?,
                    status = ?
                    WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssssisi",
                    $heading,
                    $highlight,
                    $description,
                    $badge,
                    $newImage,
                    $primaryText,
                    $primaryLink,
                    $secondaryText,
                    $secondaryLink,
                    $sortOrder,
                    $status,
                    $id
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                heroDeleteImage($oldSlide['image']);

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE homepage_hero_slides SET
                    heading = ?,
                    highlight_text = ?,
                    description = ?,
                    badge_text = ?,
                    primary_button_text = ?,
                    primary_button_link = ?,
                    secondary_button_text = ?,
                    secondary_button_link = ?,
                    sort_order = ?,
                    status = ?
                    WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssssssisi",
                    $heading,
                    $highlight,
                    $description,
                    $badge,
                    $primaryText,
                    $primaryLink,
                    $secondaryText,
                    $secondaryLink,
                    $sortOrder,
                    $status,
                    $id
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            $_SESSION['hero_success'] = 'Banner updated successfully!';
            heroRedirect();
        }

        /*
        |--------------------------------------------------------------------------
        | DELETE BANNER
        |--------------------------------------------------------------------------
        */

        if ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid banner ID.");
            }

            // Get image path before deleting the database row.
            $stmt = mysqli_prepare(
                $conn,
                "SELECT image FROM homepage_hero_slides WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $slide = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$slide) {
                throw new Exception("Banner not found.");
            }

            // Delete banner record.
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM homepage_hero_slides WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Delete its uploaded image after successful DB deletion.
            heroDeleteImage($slide['image']);

            $_SESSION['hero_success'] = "Banner deleted successfully!";
            heroRedirect();
        }

        /*
        |--------------------------------------------------------------------------
        | ACTIVE / INACTIVE
        |--------------------------------------------------------------------------
        */

        if ($action === 'toggle') {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE homepage_hero_slides
                 SET status = IF(status = 'active', 'inactive', 'active')
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['hero_success'] = 'Banner status updated successfully!';
            heroRedirect();
        }

        throw new Exception("Invalid action.");

    } catch (Throwable $e) {

        $error = $e->getMessage();

    }
}

/*
|--------------------------------------------------------------------------
| GET EDIT DATA
|--------------------------------------------------------------------------
*/

$editSlide = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM homepage_hero_slides WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $editSlide = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
}

/*
|--------------------------------------------------------------------------
| GET ALL BANNERS
|--------------------------------------------------------------------------
*/

$slides = [];

$result = mysqli_query(
    $conn,
    "SELECT * FROM homepage_hero_slides
     ORDER BY sort_order ASC, id DESC"
);

if (!$result) {
    die("Unable to load banners: " . heroEscape(mysqli_error($conn)));
}

while ($row = mysqli_fetch_assoc($result)) {
    $slides[] = $row;
}

$totalSlides = count($slides);

$activeSlides = count(array_filter($slides, function($slide) {
    return ($slide['status'] ?? 'active') === 'active';
}));

$isEditing = is_array($editSlide);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Homepage Hero Management</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
    background: #f4f7fb;
    color: #172033;
}

.container {
    max-width: 1400px;
    margin: auto;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.header h1 { font-size: 27px; margin-bottom: 7px; }
.header p { color: #64748b; font-size: 14px; }

.btn {
    border: none;
    padding: 11px 17px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
}

.btn-primary { background: #2563eb; color: white; }
.btn-dark { background: #172033; color: white; }
.btn-danger { background: #dc2626; color: white; }
.btn-success { background: #16a34a; color: white; }
.btn-secondary { background: #64748b; color: white; }

.stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.stat-card h2 { font-size: 28px; margin-top: 8px; }
.stat-card p { color: #64748b; }

.layout {
    display: grid;
    grid-template-columns: 400px minmax(0, 1fr);
    gap: 22px;
    align-items: start;
}

.panel {
    background: white;
    border-radius: 11px;
    padding: 23px;
    box-shadow: 0 2px 12px rgba(0,0,0,.04);
}

.panel h2 { font-size: 20px; margin-bottom: 20px; }
.form-group { margin-bottom: 15px; }

.form-group label {
    display: block;
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 7px;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus { border-color: #2563eb; }

.form-group textarea { min-height: 90px; resize: vertical; }
.form-group small { color: #64748b; display: block; margin-top: 5px; }

.form-check {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 17px;
}

.form-check input { width: 17px; height: 17px; }
.form-check label { font-size: 14px; }

.preview {
    width: 100%;
    max-height: 180px;
    object-fit: cover;
    border-radius: 7px;
    margin-bottom: 12px;
}

.slide-list { display: grid; gap: 15px; }

.slide {
    border: 1px solid #e5eaf1;
    border-radius: 10px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 180px minmax(0, 1fr);
    background: white;
}

.slide img {
    width: 100%;
    height: 100%;
    min-height: 170px;
    object-fit: cover;
}

.slide-content { padding: 17px; min-width: 0; }
.slide-content h3 { font-size: 18px; margin-bottom: 7px; }

.slide-content p {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 12px;
    overflow-wrap: anywhere;
}

.slide-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.slide-actions form { display: inline; }

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    margin-bottom: 9px;
}

.active { background: #dcfce7; color: #15803d; }
.inactive { background: #fee2e2; color: #b91c1c; }

.alert {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.alert-error { background: #fee2e2; color: #991b1b; }
.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
    padding: 14px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 14px;
}

.empty { padding: 40px 15px; text-align: center; color: #64748b; }

@media(max-width: 1000px) {
    .layout { grid-template-columns: 1fr; }
}

@media(max-width: 600px) {
    .container { padding: 15px; }
    .slide { grid-template-columns: 1fr; }
    .slide img { height: 180px; }
    .stats { grid-template-columns: 1fr; }
}

</style>
</head>
<body>
    <?php include "./partials/menu.php"; ?>

<div class="container">

    <div class="header">

        <div>
            <h1>Homepage Hero Management</h1>
            <p>Manage your homepage banners and promotional slides.</p>
        </div>

        <a href="index.php" class="btn btn-dark">
            Back to Dashboard
        </a>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-error">
            <?= heroEscape($error); ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> <?= heroEscape($success); ?>
        </div>
    <?php endif; ?>

    <div class="stats">

        <div class="stat-card">
            <p>Total Banners</p>
            <h2><?= $totalSlides; ?></h2>
        </div>

        <div class="stat-card">
            <p>Active Banners</p>
            <h2><?= $activeSlides; ?></h2>
        </div>

    </div>

    <div class="layout">

        <!-- ADD / EDIT FORM -->

        <div class="panel">

            <h2>
                <?= $isEditing ? 'Edit Banner' : 'Add New Banner'; ?>
            </h2>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                       value="<?= heroEscape($_SESSION['hero_csrf']); ?>">

                <input type="hidden" name="action"
                       value="<?= $isEditing ? 'update' : 'add'; ?>">

                <?php if ($isEditing): ?>

                    <input type="hidden" name="id"
                           value="<?= (int)$editSlide['id']; ?>">

                <?php endif; ?>

                <div class="form-group">

                    <label>Heading *</label>

                    <input type="text"
                           name="heading"
                           maxlength="255"
                           required
                           value="<?= heroEscape($editSlide['heading'] ?? ''); ?>"
                           placeholder="Discover Your Next Upgrade">

                </div>

                <div class="form-group">

                    <label>Highlight Text</label>

                    <input type="text"
                           name="highlight_text"
                           maxlength="255"
                           value="<?= heroEscape($editSlide['highlight_text'] ?? ''); ?>"
                           placeholder="Next Upgrade">

                </div>

                <div class="form-group">

                    <label>Badge Text</label>

                    <input type="text"
                           name="badge_text"
                           maxlength="255"
                           value="<?= heroEscape($editSlide['badge_text'] ?? ''); ?>"
                           placeholder="NEW ARRIVALS">

                </div>

                <div class="form-group">

                    <label>Description</label>

                    <textarea name="description"
                              placeholder="Write banner description..."><?= heroEscape($editSlide['description'] ?? ''); ?></textarea>

                </div>

                <div class="form-group">

                    <label>Banner Image <?= $isEditing ? '' : '*'; ?></label>

                    <?php if ($isEditing && !empty($editSlide['image'])): ?>

                        <img
                            src="<?= heroEscape($editSlide['image']); ?>"
                            class="preview"
                            alt="Current banner">

                    <?php endif; ?>

                    <input type="file"
                           name="image"
                           accept=".jpg,.jpeg,.png,.webp"
                           <?= $isEditing ? '' : 'required'; ?>>

                    <small>JPG, PNG, WEBP. Maximum 5MB.</small>

                </div>

                <div class="form-group">

                    <label>Primary Button Text</label>

                    <input type="text"
                           name="primary_button_text"
                           value="<?= heroEscape($editSlide['primary_button_text'] ?? 'Explore Products'); ?>">

                </div>

                <div class="form-group">

                    <label>Primary Button Link</label>

                    <input type="text"
                           name="primary_button_link"
                           value="<?= heroEscape($editSlide['primary_button_link'] ?? '/E-commerce-store/products/index.php'); ?>">

                </div>

                <div class="form-group">

                    <label>Secondary Button Text</label>

                    <input type="text"
                           name="secondary_button_text"
                           value="<?= heroEscape($editSlide['secondary_button_text'] ?? 'Build Your PC'); ?>">

                </div>

                <div class="form-group">

                    <label>Secondary Button Link</label>

                    <input type="text"
                           name="secondary_button_link"
                           value="<?= heroEscape($editSlide['secondary_button_link'] ?? '/E-commerce-store/build-pc.php'); ?>">

                </div>

                <div class="form-group">

                    <label>Display Order</label>

                    <input type="number"
                           name="sort_order"
                           value="<?= heroEscape($editSlide['sort_order'] ?? 0); ?>">

                </div>

                <div class="form-check">

                    <input type="checkbox"
                           name="is_active"
                           id="is_active"
                           <?= !isset($editSlide['status']) || $editSlide['status'] === 'active' ? 'checked' : ''; ?>>

                    <label for="is_active">Active Banner</label>

                </div>

                <button type="submit" class="btn btn-primary">
                    <?= $isEditing ? 'Update Banner' : 'Add Banner'; ?>
                </button>

                <?php if ($isEditing): ?>

                    <a href="homepage-hero.php" class="btn btn-secondary">
                        Cancel
                    </a>

                <?php endif; ?>

            </form>

        </div>

        <!-- ALL BANNERS -->

        <div class="panel">

            <h2>All Hero Banners</h2>

            <?php if (empty($slides)): ?>

                <div class="empty">
                    <h3>No banners added yet.</h3>
                    <p>Add your first homepage hero banner.</p>
                </div>

            <?php else: ?>

                <div class="slide-list">

                    <?php foreach ($slides as $slide): ?>

                        <div class="slide">

                            <img
                                src="<?= heroEscape($slide['image']); ?>"
                                alt="<?= heroEscape($slide['heading']); ?>">

                            <div class="slide-content">

                                <span class="status <?= ($slide['status'] ?? 'inactive') === 'active' ? 'active' : 'inactive'; ?>">

                                    <?= ($slide['status'] ?? 'inactive') === 'active' ? 'ACTIVE' : 'INACTIVE'; ?>

                                </span>

                                <h3>
                                    <?= heroEscape($slide['heading']); ?>
                                </h3>

                                <p>
                                    <?= heroEscape($slide['description']); ?>
                                </p>

                                <p>
                                    Display Order: <?= (int)$slide['sort_order']; ?>
                                </p>

                                <div class="slide-actions">

                                    <a
                                        href="homepage-hero.php?edit=<?= (int)$slide['id']; ?>"
                                        class="btn btn-primary">
                                        Edit
                                    </a>

                                    <form method="POST">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= heroEscape($_SESSION['hero_csrf']); ?>">

                                        <input type="hidden" name="action" value="toggle">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$slide['id']; ?>">

                                        <button type="submit" class="btn btn-success">
                                            <?= ($slide['status'] ?? 'inactive') === 'active' ? 'Deactivate' : 'Activate'; ?>
                                        </button>

                                    </form>

                                    <form method="POST">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= heroEscape($_SESSION['hero_csrf']); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$slide['id']; ?>">

                                        <button type="submit" class="btn btn-danger">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
</body>
</html>
