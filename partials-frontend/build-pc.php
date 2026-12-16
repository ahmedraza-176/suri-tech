<?php

require_once __DIR__ . "/../config/connection.php";

/* =========================================
   STORE SETTINGS
========================================= */

$storeBase = "/E-commerce-store";

$isLoggedIn = !empty($_SESSION['user_id']);

/* =========================================
   PC COMPONENT CATEGORIES
========================================= */

$components = [
    "Processor"     => 8,
    "Motherboard"   => 12,
    "RAM"           => 10,
    "Storage"       => 11,
    "Graphics Card" => 9,
    "Power Supply"  => 13,
    "PC Case"       => 14,
    "CPU Cooler"    => 21,
    "Monitor"       => 5
];

$products = [];
$errorMessage = "";

foreach ($components as $componentName => $categoryId) {
    $products[$componentName] = [];
}

/* =========================================
   LOAD PRODUCTS
========================================= */

$sql = "
    SELECT
        p.id,
        p.name,
        p.price,
        p.sale_price,
        p.stock,
        p.warranty,
        b.name AS brand_name
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.category_id = ?
      AND p.status = 'available'
      AND p.stock > 0
    ORDER BY p.name ASC
";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {

    foreach ($components as $componentName => $categoryId) {

        mysqli_stmt_bind_param($stmt, "i", $categoryId);

        if (!mysqli_stmt_execute($stmt)) {
            $errorMessage = "Unable to load products. Please try again.";
            break;
        }

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {

            $regularPrice = (float) $row["price"];
            $salePrice = (float) ($row["sale_price"] ?? 0);

            $row["display_price"] = (
                $salePrice > 0 &&
                $salePrice < $regularPrice
            ) ? $salePrice : $regularPrice;

            $products[$componentName][] = $row;
        }
    }

    mysqli_stmt_close($stmt);

} else {

    $errorMessage = "Unable to load products. Please check your database.";
}

/* =========================================
   ESCAPE OUTPUT
========================================= */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<style>

/* =====================================
   BASE (same as Sell page)
===================================== */

* { box-sizing: border-box; }

html, body {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    touch-action: pan-x pan-y;
    -webkit-text-size-adjust: 100%;
}

body {
    margin: 0;
    background: #f4f7fb;
    color: #17243a;
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
}

button, a { touch-action: manipulation; }

.sell-container {
    width: min(1160px, calc(100% - 32px));
    margin: 0 auto;
}

/* =====================================
   HERO
===================================== */

.sell-hero {
    position: relative;
    overflow: hidden;
    padding: 58px 0 46px;
    background:
        radial-gradient(circle at 85% 15%, rgba(78,155,255,.25), transparent 300px),
        linear-gradient(120deg, #071a35, #0d3b7a);
    color: #fff;
}

.sell-hero:after {
    content: "";
    position: absolute;
    right: -80px;
    bottom: -190px;
    width: 430px;
    height: 430px;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 50%;
    box-shadow:
        0 0 0 35px rgba(255,255,255,.035),
        0 0 0 75px rgba(255,255,255,.025);
}

.sell-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 999px;
    background: rgba(255,255,255,.07);
    color: #c8e1ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
}

.sell-hero h1 {
    position: relative;
    z-index: 1;
    margin: 20px 0 12px;
    font-size: clamp(32px, 5vw, 53px);
    line-height: 1.08;
    font-weight: 800;
    letter-spacing: -.055em;
}

.sell-hero p {
    position: relative;
    z-index: 1;
    max-width: 680px;
    margin: 0;
    color: #d6e4f6;
    font-size: 15px;
    line-height: 1.85;
}

.hero-chips {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 22px;
}

.hero-chips span {
    padding: 8px 14px;
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 10px;
    background: rgba(255,255,255,.08);
    color: #e3eefc;
    font-size: 12px;
    font-weight: 700;
}

/* =====================================
   LAYOUT + CARDS
===================================== */

.sell-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 360px;
    align-items: start;
    gap: 25px;
    padding: 32px 0 65px;
}

.form-card,
.info-card {
    background: #fff;
    border: 1px solid #e1e8f2;
    border-radius: 20px;
    box-shadow: 0 12px 38px rgba(22,48,86,.055);
}

.form-card { padding: clamp(20px, 3vw, 34px); }

.info-card {
    position: sticky;
    top: 150px;
    max-height: calc(100vh - 170px);
    overflow-y: auto;
    padding: 25px;
}

.form-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #edf1f7;
}

.form-heading h2 {
    margin: 0 0 8px;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -.03em;
}

.form-heading p {
    margin: 0;
    color: #738198;
    font-size: 13px;
    line-height: 1.7;
}

.progress-pill {
    flex: none;
    padding: 8px 14px;
    border-radius: 999px;
    background: #eaf2ff;
    color: #1769e0;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.info-card h3 { margin: 0 0 6px; font-size: 18px; font-weight: 800; }

.info-card .sub {
    margin: 0 0 18px;
    color: #738198;
    font-size: 12px;
    line-height: 1.7;
}

/* =====================================
   COMPONENT CARDS
===================================== */

.component-list { display: grid; gap: 16px; }

.component-card {
    padding: 18px;
    border: 1px solid #e1e8f2;
    border-radius: 14px;
    background: #f8fbff;
    transition: border-color .2s, box-shadow .2s;
}

.component-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 8px 22px rgba(22,48,86,.07);
}

.component-top {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 14px;
}

.component-number {
    display: grid;
    place-items: center;
    flex: 0 0 38px;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #eaf2ff;
    color: #1769e0;
    font-size: 13px;
    font-weight: 800;
}

.component-top > div { min-width: 0; flex: 1; }

.component-top h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
}

.component-top p {
    margin: 3px 0 0;
    color: #738198;
    font-size: 12px;
}

.optional-tag {
    flex: none;
    padding: 4px 10px;
    border-radius: 999px;
    background: #eef2f7;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
}

.component-note {
    margin: 10px 0 0;
    color: #8190a4;
    font-size: 11px;
}

.empty-box {
    padding: 14px;
    border: 1px solid #fde68a;
    border-radius: 12px;
    background: #fffbeb;
    color: #92400e;
    font-size: 12px;
    line-height: 1.7;
}

.empty-box strong { display: block; margin-bottom: 2px; font-size: 13px; }

/* =====================================
   FORM
===================================== */

.form-control {
    width: 100%;
    min-height: 47px;
    padding: 12px 13px;
    border: 1px solid #d9e2ef;
    border-radius: 10px;
    background: #fff;
    color: #17243a;
    font: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.form-control:focus {
    border-color: #4389ef;
    box-shadow: 0 0 0 4px rgba(23,105,224,.1);
}

.form-control::placeholder { color: #94a3b8; }

.build-name-label {
    display: block;
    margin: 0 0 8px;
    color: #35445a;
    font-size: 12px;
    font-weight: 750;
}

.build-name-input {
    border-color: #bcd6fb;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
}

.submit-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 52px;
    margin-top: 20px;
    border: 0;
    border-radius: 11px;
    background: linear-gradient(120deg, #287df0, #1456bd);
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(23,105,224,.2);
    transition: transform .2s, box-shadow .2s;
}

.submit-btn:not(:disabled):hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(23,105,224,.28);
}

.submit-btn:disabled { opacity: .55; cursor: not-allowed; }

.secondary-btn {
    width: 100%;
    min-height: 46px;
    margin-top: 10px;
    border: 1px solid #d9e2ef;
    border-radius: 11px;
    background: #fff;
    color: #40516a;
    font: 800 13px Inter, Arial, sans-serif;
    cursor: pointer;
    transition: background .2s;
}

.secondary-btn:hover { background: #f5f8fc; }

/* =====================================
   SUMMARY
===================================== */

.summary-empty { margin: 0; color: #738198; font-size: 13px; }

.summary-item {
    padding-bottom: 12px;
    border-bottom: 1px solid #edf1f7;
}

.summary-label {
    margin: 0 0 4px;
    color: #8190a4;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
}

.summary-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.summary-name {
    min-width: 0;
    flex: 1;
    color: #35445a;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.summary-price {
    color: #17243a;
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.total-box {
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid #edf1f7;
}

.total-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.total-row span:first-child { color: #35445a; font-size: 13px; font-weight: 800; }

#build-total { color: #1769e0; font-size: 22px; font-weight: 800; }

#selected-count { margin: 6px 0 0; color: #738198; font-size: 12px; }

.build-share-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-top: 12px;
}

.build-share-button {
    min-height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 12px;
    border: 1px solid #dbe5f1;
    border-radius: 11px;
    background: #fff;
    color: #172b45;
    font: 700 12px Inter, Arial, sans-serif;
    cursor: pointer;
    transition: background .25s, border-color .25s, color .25s, transform .25s;
}

.build-share-button:not(:disabled):hover {
    transform: translateY(-1px);
    border-color: #0866f5;
    background: #eaf3ff;
    color: #034bb9;
}

.build-share-button:disabled { opacity: .5; cursor: not-allowed; }

.build-share-button.whatsapp {
    border-color: #b7ebcb;
    background: #effcf4;
    color: #15803d;
}

.build-share-button.whatsapp:not(:disabled):hover {
    border-color: #16a34a;
    background: #dcfce7;
    color: #166534;
}

.login-hint {
    margin: 14px 0 0;
    color: #8190a4;
    font-size: 11px;
    line-height: 1.7;
}

.notice {
    padding: 14px;
    border: 1px solid #dce9fc;
    border-radius: 12px;
    background: #f2f7ff;
    color: #405b80;
    font-size: 12px;
    line-height: 1.8;
}

/* =====================================
   ALERTS
===================================== */

.alert {
    padding: 15px 17px;
    margin-bottom: 20px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.8;
}

.alert-error {
    background: #fff1f2;
    border: 1px solid #fecdd3;
    color: #b42338;
}

.alert-success {
    background: #eaf8ef;
    border: 1px solid #bfe8cd;
    color: #16834b;
}

#build-error { margin: 16px 0 0; font-weight: 600; }
#build-error.hidden { display: none; }

/* =====================================
   PRINT SHEET
===================================== */

.build-print-sheet { display: none; }

.build-print-sheet h1,
.build-print-sheet h2,
.build-print-sheet p { margin: 0; }

.build-print-sheet {
    color: #172b45;
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
}

.build-print-header {
    padding-bottom: 18px;
    border-bottom: 2px solid #0866f5;
}

.build-print-brand { color: #071b35; font-size: 24px; font-weight: 800; }

.build-print-title {
    margin-top: 6px !important;
    color: #64748b;
    font-size: 12px;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.build-print-name { margin-top: 22px !important; font-size: 20px; }

.build-print-date {
    margin-top: 5px !important;
    color: #64748b;
    font-size: 12px;
}

.build-print-item {
    padding: 16px 0;
    border-bottom: 1px solid #e2e8f0;
    break-inside: avoid;
}

.build-print-item h2 {
    margin-bottom: 6px;
    color: #0866f5;
    font-size: 12px;
    text-transform: uppercase;
}

.build-print-product-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
}

.build-print-product { font-size: 14px; font-weight: 600; overflow-wrap: anywhere; }
.build-print-price { flex-shrink: 0; font-size: 14px; font-weight: 700; }

.build-print-total {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    margin-top: 20px;
    padding: 16px 0;
    border-top: 2px solid #071b35;
    color: #071b35;
    font-size: 19px;
    font-weight: 800;
}

.build-print-footer {
    margin-top: 24px !important;
    color: #64748b;
    font-size: 11px;
}

@media print {

    @page { size: A4; margin: 18mm; }

    body * { visibility: hidden !important; }

    #build-print-sheet,
    #build-print-sheet * { visibility: visible !important; }

    #build-print-sheet {
        position: absolute;
        inset: 0 auto auto 0;
        display: block !important;
        width: 100%;
        padding: 0;
        background: #fff;
    }
}

/* =====================================
   BACK TO TOP
===================================== */

.home-back-to-top {
    position: fixed;
    right: 22px;
    bottom: 88px;
    z-index: 1000;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 50%;
    background: #222;
    color: #fff;
    font-size: 23px;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,.2);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateY(10px);
    transition: opacity .25s, transform .25s, background .25s;
}

.home-back-to-top.is-visible {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0);
}

.home-back-to-top:hover { background: #155eef; color: #fff; }

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 960px) {
    .sell-layout { grid-template-columns: 1fr; }
    .info-card { position: static; max-height: none; overflow: visible; }
}

@media (max-width: 560px) {
    .sell-container { width: calc(100% - 22px); }
    .sell-hero { padding: 42px 0 35px; }
    .info-card { padding: 20px; }
    .form-card { padding: 20px 16px; }
    .form-heading { flex-direction: column; }
    .component-card { padding: 14px; }
}

@media (max-width: 420px) {
    .build-share-actions { grid-template-columns: 1fr; }
}

/* =====================================
   DARK MODE
===================================== */

body.store-dark-mode {
    background: #081426 !important;
    color: #e5edf8 !important;
}

body.store-dark-mode .sell-container { color: #e5edf8; }

body.store-dark-mode .form-card,
body.store-dark-mode .info-card {
    background: #10223b !important;
    border-color: #263b56 !important;
    color: #e5edf8 !important;
    box-shadow: 0 12px 38px rgba(0,0,0,.2);
}

body.store-dark-mode .form-heading h2,
body.store-dark-mode .info-card h3,
body.store-dark-mode .component-top h3,
body.store-dark-mode .summary-price { color: #f1f5f9 !important; }

body.store-dark-mode .form-heading p,
body.store-dark-mode .info-card .sub,
body.store-dark-mode .component-top p,
body.store-dark-mode .component-note,
body.store-dark-mode .summary-empty,
body.store-dark-mode .summary-label,
body.store-dark-mode #selected-count,
body.store-dark-mode .login-hint { color: #a9b8cc !important; }

body.store-dark-mode .form-heading,
body.store-dark-mode .summary-item,
body.store-dark-mode .total-box { border-color: #263b56 !important; }

body.store-dark-mode .summary-name,
body.store-dark-mode .total-row span:first-child,
body.store-dark-mode .build-name-label { color: #dbeafe !important; }

body.store-dark-mode .progress-pill,
body.store-dark-mode .component-number {
    background: #193b65 !important;
    color: #8fc0ff !important;
}

body.store-dark-mode .optional-tag {
    background: #19304d !important;
    color: #a9b8cc !important;
}

body.store-dark-mode .component-card {
    background: #0a192d !important;
    border-color: #344963 !important;
}

body.store-dark-mode .component-card:hover { border-color: #4389ef !important; }

body.store-dark-mode .form-control {
    background: #0a192d !important;
    border-color: #344963 !important;
    color: #f1f5f9 !important;
}

body.store-dark-mode .form-control::placeholder { color: #8293aa !important; }

body.store-dark-mode .form-control:focus {
    border-color: #4389ef !important;
    box-shadow: 0 0 0 4px rgba(23,105,224,.18);
}

body.store-dark-mode .form-control option { background: #10223b; color: #fff; }

body.store-dark-mode .build-name-input {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #8fc0ff !important;
}

body.store-dark-mode #build-total { color: #8fc0ff; }

body.store-dark-mode .secondary-btn,
body.store-dark-mode .build-share-button {
    background: #19304d !important;
    border-color: #344963 !important;
    color: #e5edf8 !important;
}

body.store-dark-mode .build-share-button.whatsapp {
    background: #10301f !important;
    border-color: #1f5b38 !important;
    color: #86efac !important;
}

body.store-dark-mode .notice {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #c7dcf7 !important;
}

body.store-dark-mode .empty-box {
    background: #33280f !important;
    border-color: #6b5420 !important;
    color: #fcd34d !important;
}

body.store-dark-mode .alert-error,
body.store-dark-mode #build-error {
    background: #3a1620 !important;
    border-color: #6b2434 !important;
    color: #fda4af !important;
}

body.store-dark-mode .alert-success {
    background: #10301f !important;
    border-color: #1f5b38 !important;
    color: #86efac !important;
}

</style>


<main>

    <!-- =====================================
         HERO
    ====================================== -->

    <section class="sell-hero">
        <div class="sell-container">

            <span class="sell-badge">CUSTOM PC CONFIGURATOR</span>

            <h1 class="text-white">Build Your PC</h1>

            <p>
                Choose your components, compare prices and create a custom
                PC for gaming, office work, studies or professional tasks.
            </p>

            <div class="hero-chips">
                <span>9 Component Categories</span>
                <span>Live Price Calculation</span>
                <span>Save Your Build</span>
            </div>

        </div>
    </section>


    <!-- =====================================
         BUILDER
    ====================================== -->

    <div class="sell-container">

        <div class="sell-layout">


            <!-- COMPONENT SELECTION -->

            <div class="form-card">

                <?php if ($errorMessage !== ""): ?>
                    <div class="alert alert-error"><?= e($errorMessage) ?></div>
                <?php endif; ?>

                <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?>
                    <div class="alert alert-success">
                        Your PC build has been saved successfully.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>

                    <div class="alert alert-error">

                        <?php

                        $errorMessages = [
                            'invalid-name' => 'Please enter a valid build name.',
                            'no-components' => 'Please select some components.',
                            'no-valid-products' => 'No valid products were found. Please select available products again.'
                        ];

                        echo e(
                            $errorMessages[$_GET['error']]
                            ?? 'Something went wrong. Please try again.'
                        );

                        ?>

                    </div>

                <?php endif; ?>


                <div class="form-heading">

                    <div>
                        <h2>Select Your Components</h2>
                        <p>Select one product from each category you need.</p>
                    </div>

                    <span id="component-progress" class="progress-pill">
                        0 of 9 selected
                    </span>

                </div>


                <div class="component-list">

                    <?php

                    $componentIndex = 0;

                    foreach ($products as $componentName => $componentProducts):

                        $componentIndex++;

                    ?>

                        <section class="component-card">

                            <div class="component-top">

                                <div class="component-number">
                                    <?= str_pad((string) $componentIndex, 2, "0", STR_PAD_LEFT) ?>
                                </div>

                                <div>
                                    <h3><?= e($componentName) ?></h3>
                                    <p><?= count($componentProducts) ?> product(s) available</p>
                                </div>

                                <span class="optional-tag">Optional</span>

                            </div>


                            <?php if (!empty($componentProducts)): ?>

                                <select
                                    class="form-control build-component"
                                    data-component="<?= e($componentName) ?>"
                                    aria-label="<?= e($componentName) ?>"
                                >

                                    <option value="" data-price="0">
                                        Select <?= e($componentName) ?>
                                    </option>

                                    <?php foreach ($componentProducts as $product): ?>

                                        <?php

                                        $price = (float) $product["display_price"];

                                        $brandName = trim((string) ($product["brand_name"] ?? ""));
                                        $productName = trim((string) $product["name"]);

                                        if (
                                            $brandName !== "" &&
                                            stripos($productName, $brandName) !== 0
                                        ) {
                                            $productName = $brandName . " " . $productName;
                                        }

                                        ?>

                                        <option
                                            value="<?= (int) $product["id"] ?>"
                                            data-price="<?= e($price) ?>"
                                            data-name="<?= e($productName) ?>"
                                        >

                                            <?= e($productName) ?>
                                            — Rs. <?= number_format($price, 2) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <p class="component-note">
                                    Prices are shown in Pakistani Rupees (PKR).
                                </p>

                            <?php else: ?>

                                <div class="empty-box">
                                    <strong>No products available</strong>
                                    Add available products to this category from the admin panel.
                                </div>

                            <?php endif; ?>

                        </section>

                    <?php endforeach; ?>

                </div>


                <div class="notice" style="margin-top:20px;">
                    <strong>Note:</strong>
                    This builder calculates the selected components'
                    prices. It does not automatically verify hardware
                    compatibility, such as motherboard sockets,
                    RAM types or power requirements.
                </div>

            </div>


            <!-- BUILD SUMMARY -->

            <aside class="info-card">

                <h3>Build Summary</h3>

                <p class="sub">Review your selection and estimated total.</p>


                <!-- INLINE ERROR MESSAGE -->

                <div
                    id="build-error"
                    class="alert alert-error hidden"
                    role="alert"
                    aria-live="polite"
                ></div>


                <div style="margin-top:16px;">

                    <label for="build-name" class="build-name-label">
                        Build Name
                    </label>

                    <input
                        type="text"
                        id="build-name"
                        maxlength="150"
                        value="My Custom PC"
                        class="form-control build-name-input"
                        placeholder="Enter build name"
                    >

                </div>


                <div id="build-summary" style="display:grid; gap:12px; margin-top:20px;">

                    <p class="summary-empty">
                        Select components to create your PC.
                    </p>

                </div>


                <div class="total-box">

                    <div class="total-row">
                        <span>Estimated Total</span>
                        <span id="build-total">Rs. 0</span>
                    </div>

                    <p id="selected-count">0 components selected</p>

                </div>


                <button type="button" id="save-build-btn" class="submit-btn">
                    Save Build
                </button>

                <button type="button" id="clear-build-btn" class="secondary-btn">
                    Clear Selection
                </button>


                <div class="build-share-actions" aria-label="Share or print your PC build">

                    <button type="button" class="build-share-button" id="download-build-pdf" disabled>
                        Download PDF
                    </button>

                    <button type="button" class="build-share-button whatsapp" id="share-build-whatsapp" disabled>
                        Share on WhatsApp
                    </button>

                    <button type="button" class="build-share-button" id="print-build" disabled>
                        Print Build
                    </button>

                </div>


                <?php if (!$isLoggedIn): ?>

                    <p class="login-hint">
                        You can select components without logging in.
                        Log in when you are ready to save your build.
                    </p>

                <?php else: ?>

                    <p class="login-hint">
                        Your saved PC build will be linked to your account.
                    </p>

                <?php endif; ?>

            </aside>

        </div>

    </div>

</main>


<section
    class="build-print-sheet"
    id="build-print-sheet"
    aria-hidden="true"
></section>


<button
    type="button"
    class="home-back-to-top"
    id="homeBackToTop"
    aria-label="Back to top"
    title="Back to top"
>
    ↑
</button>


<!-- JAVASCRIPT -->

<script>

"use strict";

const selects = document.querySelectorAll(".build-component");

const buildError = document.getElementById("build-error");

const summary = document.getElementById("build-summary");

const totalElement = document.getElementById("build-total");

const selectedCount = document.getElementById("selected-count");

const progressElement = document.getElementById("component-progress");

const saveButton = document.getElementById("save-build-btn");

const buildNameInput = document.getElementById("build-name");

const clearButton = document.getElementById("clear-build-btn");

const pdfButton = document.getElementById("download-build-pdf");

const whatsappButton = document.getElementById("share-build-whatsapp");

const printButton = document.getElementById("print-build");

const printSheet = document.getElementById("build-print-sheet");

const sharePageUrl = window.location.origin + <?= json_encode(
    $storeBase . "/build-pc.php",
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?>;

let currentBuildProducts = [];

let currentBuildTotal = 0;


/* =========================================
   FORMAT PRICE
========================================= */

function formatPrice(price) {

    return "Rs. " + Number(price).toLocaleString("en-PK", {
        maximumFractionDigits: 2
    });

}


/* =========================================
   UPDATE SUMMARY
========================================= */

function updateBuild() {

    let total = 0;

    const selectedProducts = [];

    selects.forEach(function(select) {

        if (select.value === "") {
            return;
        }

        const option = select.options[select.selectedIndex];

        const price = Number(option.dataset.price || 0);

        const componentName = select.dataset.component;

        const productName = option.dataset.name || option.textContent
            .split("— Rs.")[0]
            .trim();

        total += price;

        selectedProducts.push({
            component: componentName,
            name: productName,
            price: price
        });

    });


    summary.replaceChildren();


    if (selectedProducts.length === 0) {

        const message = document.createElement("p");

        message.className = "summary-empty";

        message.textContent = "Select components to create your PC.";

        summary.appendChild(message);

    } else {

        selectedProducts.forEach(function(product) {

            const item = document.createElement("div");

            item.className = "summary-item";

            const label = document.createElement("p");

            label.className = "summary-label";

            label.textContent = product.component;

            const row = document.createElement("div");

            row.className = "summary-row";

            const name = document.createElement("span");

            name.className = "summary-name";

            name.textContent = product.name;

            const price = document.createElement("span");

            price.className = "summary-price";

            price.textContent = formatPrice(product.price);

            row.append(name, price);

            item.append(label, row);

            summary.appendChild(item);

        });

    }


    totalElement.textContent = formatPrice(total);

    selectedCount.textContent =
        selectedProducts.length +
        (selectedProducts.length === 1
            ? " component selected"
            : " components selected");

    progressElement.textContent =
        selectedProducts.length + " of " + selects.length + " selected";

    currentBuildProducts = selectedProducts;

    currentBuildTotal = total;

    [pdfButton, whatsappButton, printButton].forEach(function(button) {
        button.disabled = selectedProducts.length === 0;
    });

    updatePrintSheet();

}


function getBuildName() {

    return buildNameInput.value.trim() || "My Custom PC";

}


/* =========================================
   PRINT SHEET
========================================= */

function updatePrintSheet() {

    printSheet.replaceChildren();

    const header = document.createElement("header");

    header.className = "build-print-header";

    const brand = document.createElement("p");

    brand.className = "build-print-brand";

    brand.textContent = "Suri's Tech";

    const title = document.createElement("p");

    title.className = "build-print-title";

    title.textContent = "PC Build Configuration";

    const buildName = document.createElement("h1");

    buildName.className = "build-print-name";

    buildName.textContent = getBuildName();

    const date = document.createElement("p");

    date.className = "build-print-date";

    date.textContent = "Prepared on " + new Intl.DateTimeFormat("en-PK", {
        dateStyle: "long"
    }).format(new Date());

    header.append(brand, title, buildName, date);

    printSheet.appendChild(header);


    currentBuildProducts.forEach(function(product) {

        const item = document.createElement("article");

        item.className = "build-print-item";

        const category = document.createElement("h2");

        category.textContent = product.component;

        const row = document.createElement("div");

        row.className = "build-print-product-row";

        const name = document.createElement("p");

        name.className = "build-print-product";

        name.textContent = product.name;

        const price = document.createElement("p");

        price.className = "build-print-price";

        price.textContent = formatPrice(product.price);

        row.append(name, price);

        item.append(category, row);

        printSheet.appendChild(item);

    });


    const total = document.createElement("p");

    total.className = "build-print-total";

    const totalLabel = document.createElement("span");

    totalLabel.textContent = "Total";

    const totalPrice = document.createElement("span");

    totalPrice.textContent = formatPrice(currentBuildTotal);

    total.append(totalLabel, totalPrice);

    printSheet.appendChild(total);


    const footer = document.createElement("p");

    footer.className = "build-print-footer";

    footer.textContent = "PC Builder - Suri's Tech | " + sharePageUrl;

    printSheet.appendChild(footer);

}


/* =========================================
   WHATSAPP MESSAGE
========================================= */

function getShareMessage() {

    const lines = [
        "*PC Build: " + getBuildName() + "*",
        ""
    ];

    currentBuildProducts.forEach(function(product) {

        lines.push(
            "*_" + product.component + "_*",
            product.name,
            formatPrice(product.price),
            ""
        );

    });

    lines.push(
        "*Total:* " + formatPrice(currentBuildTotal) + "/-",
        "",
        "PC Builder - Suri's Tech",
        sharePageUrl
    );

    return lines.join("\n");

}


/* =========================================
   PDF FUNCTIONS
========================================= */

function toPdfText(value) {

    return String(value)
        .normalize("NFKD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^\x20-\x7E]/g, "")
        .replace(/\\/g, "\\\\")
        .replace(/\(/g, "\\(")
        .replace(/\)/g, "\\)");

}


function wrapPdfText(value, maxLength) {

    const words = String(value).match(/\S+/g) || [""];

    const lines = [];

    let line = "";

    words.forEach(function(word) {

        if (line && (line + " " + word).length > maxLength) {

            lines.push(line);

            line = word;

        } else {

            line = line ? line + " " + word : word;

        }

    });

    if (line) {
        lines.push(line);
    }

    return lines;

}


function buildPdfBytes() {

    const pages = [[]];

    let pageIndex = 0;

    let y = 790;

    function addText(text, x, fontSize, fontName, color) {

        const safeText = toPdfText(text);

        pages[pageIndex].push(
            "BT /" + fontName + " " + fontSize + " Tf " + color +
            " rg 1 0 0 1 " + x + " " + y + " Tm (" + safeText + ") Tj ET"
        );

        y -= fontSize + 7;

    }


    function addRule() {

        pages[pageIndex].push(
            "0.88 0.91 0.95 RG 0.7 w 48 " + (y + 3) + " m 547 " + (y + 3) + " l S"
        );

        y -= 14;

    }


    addText("SURI'S TECH", 48, 23, "F2", "0.03 0.11 0.21");

    addText("PC BUILD CONFIGURATION", 48, 10, "F1", "0.39 0.45 0.54");

    y -= 8;

    addText(getBuildName(), 48, 17, "F2", "0.03 0.11 0.21");

    addText("Prepared on " + new Intl.DateTimeFormat("en-PK", {
        dateStyle: "long"
    }).format(new Date()), 48, 10, "F1", "0.39 0.45 0.54");

    y -= 4;

    addRule();


    currentBuildProducts.forEach(function(product) {

        const wrappedName = wrapPdfText(product.name, 69);

        const requiredHeight = 32 + wrappedName.length * 15;

        if (y - requiredHeight < 105) {

            pageIndex += 1;

            pages.push([]);

            y = 790;

            addText("SURI'S TECH - PC BUILD", 48, 12, "F2", "0.03 0.11 0.21");

            addRule();

        }

        addText(product.component.toUpperCase(), 48, 10, "F2", "0.03 0.40 0.96");

        wrappedName.forEach(function(line) {

            addText(line, 48, 11, "F1", "0.09 0.17 0.27");

        });

        addText(formatPrice(product.price), 48, 11, "F2", "0.03 0.11 0.21");

        addRule();

    });


    if (y < 110) {

        pageIndex += 1;

        pages.push([]);

        y = 790;

    }

    addText("TOTAL: " + formatPrice(currentBuildTotal) + "/-", 48, 16, "F2", "0.03 0.11 0.21");

    y -= 10;

    addText("PC Builder - Suri's Tech", 48, 10, "F1", "0.39 0.45 0.54");

    addText(sharePageUrl, 48, 9, "F1", "0.03 0.40 0.96");


    const encoder = new TextEncoder();

    const objects = [
        "",
        "<< /Type /Catalog /Pages 2 0 R >>",
        ""
    ];

    const pageObjectIds = [];

    const contentObjectIds = [];


    pages.forEach(function(commands) {

        pageObjectIds.push(objects.length);

        objects.push("");

        contentObjectIds.push(objects.length);

        objects.push("");

        objects[contentObjectIds[contentObjectIds.length - 1]] =
            "<< /Length " + encoder.encode(commands.join("\n")).length +
            " >>\nstream\n" + commands.join("\n") + "\nendstream";

    });


    const regularFontId = objects.length + 1;

    objects.push("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>");

    const boldFontId = objects.length + 1;

    objects.push("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>");


    const kids = pageObjectIds.map(function(id) {

        return id + " 0 R";

    }).join(" ");


    objects[2] = "<< /Type /Pages /Kids [" + kids + "] /Count " + pages.length + " >>";


    pageObjectIds.forEach(function(objectId, index) {

        objects[objectId] =
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] " +
            "/Resources << /Font << /F1 " + regularFontId + " 0 R /F2 " +
            boldFontId + " 0 R >> >> /Contents " +
            contentObjectIds[index] + " 0 R >>";

    });


    let pdf = "%PDF-1.4\n%SuriTechPCBuilder\n";

    const offsets = [0];


    for (let index = 1; index < objects.length; index += 1) {

        offsets[index] = encoder.encode(pdf).length;

        pdf += index + " 0 obj\n" + objects[index] + "\nendobj\n";

    }


    const xrefOffset = encoder.encode(pdf).length;

    pdf += "xref\n0 " + objects.length + "\n";

    pdf += "0000000000 65535 f \n";


    for (let index = 1; index < objects.length; index += 1) {

        pdf += String(offsets[index]).padStart(10, "0") + " 00000 n \n";

    }


    pdf += "trailer\n<< /Size " + objects.length + " /Root 1 0 R >>\n";

    pdf += "startxref\n" + xrefOffset + "\n%%EOF";


    return encoder.encode(pdf);

}


function getFilename() {

    const slug = getBuildName()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-|-$/g, "")
        .slice(0, 60) || "custom-pc";

    return slug + "-build.pdf";

}


/* =========================================
   DOWNLOAD PDF
========================================= */

pdfButton.addEventListener("click", function() {

    if (currentBuildProducts.length === 0) {
        return;
    }

    const pdfBlob = new Blob([buildPdfBytes()], {
        type: "application/pdf"
    });

    const downloadUrl = URL.createObjectURL(pdfBlob);

    const link = document.createElement("a");

    link.href = downloadUrl;

    link.download = getFilename();

    document.body.appendChild(link);

    link.click();

    link.remove();

    window.setTimeout(function() {

        URL.revokeObjectURL(downloadUrl);

    }, 1000);

});


/* =========================================
   WHATSAPP SHARE
========================================= */

whatsappButton.addEventListener("click", function() {

    if (currentBuildProducts.length === 0) {
        return;
    }

    const whatsappUrl =
        "https://wa.me/?text=" + encodeURIComponent(getShareMessage());

    window.open(whatsappUrl, "_blank", "noopener,noreferrer");

});


/* =========================================
   PRINT BUILD
========================================= */

printButton.addEventListener("click", function() {

    if (currentBuildProducts.length === 0) {
        return;
    }

    updatePrintSheet();

    window.print();

});


buildNameInput.addEventListener("input", updatePrintSheet);


/* =========================================
   SELECT CHANGE
========================================= */

selects.forEach(function(select) {

    select.addEventListener("change", function() {

        // Clear old error when user selects a component
        buildError.textContent = "";

        buildError.classList.add("hidden");

        updateBuild();

    });

});


/* =========================================
   CLEAR SELECTION
========================================= */

clearButton.addEventListener("click", function() {

    selects.forEach(function(select) {

        select.value = "";

    });

    buildError.textContent = "";

    buildError.classList.add("hidden");

    updateBuild();

});


/* =========================================
   SAVE BUILD
========================================= */

saveButton.addEventListener("click", async function() {

    const components = [];

    selects.forEach(function(select) {

        if (select.value !== "") {

            components.push({
                product_id: Number(select.value),
                component_type: select.dataset.component,
                quantity: 1
            });

        }

    });


    // EMPTY COMPONENT VALIDATION

    if (components.length === 0) {

        buildError.textContent =
            "Please select at least one component before saving your PC build.";

        buildError.classList.remove("hidden");

        buildError.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

        return;

    }


    // HIDE PREVIOUS ERROR

    buildError.textContent = "";

    buildError.classList.add("hidden");


    const buildName =
        buildNameInput.value.trim() || "My Custom PC";


    <?php if (!$isLoggedIn): ?>

        const loginUrl = <?= json_encode(
            $storeBase . "/auth/login.php?redirect=build-pc.php"
        ) ?>;

        window.location.href = loginUrl;

        return;

    <?php endif; ?>


    const formData = new FormData();

    formData.append("build_name", buildName);

    formData.append("components", JSON.stringify(components));


    const originalText = saveButton.textContent;

    saveButton.disabled = true;

    saveButton.textContent = "Saving Build...";


    try {

        const response = await fetch(
            "partials-frontend/build-pc-save.php",
            {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            }
        );


        if (response.redirected) {

            window.location.href = response.url;

            return;

        }


        if (!response.ok) {

            throw new Error("Unable to save your PC build.");

        }


        const responseText = await response.text();


        if (responseText.includes("Unable to save PC build")) {

            throw new Error("Unable to save your PC build.");

        }


        window.location.href = "build-pc.php?saved=1";


    } catch (error) {

        console.error("Save build error:", error);

        buildError.textContent =
            "Unable to save your PC build. Please try again.";

        buildError.classList.remove("hidden");

        buildError.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

    } finally {

        saveButton.disabled = false;

        saveButton.textContent = originalText;

    }

});


/* =========================================
   INITIAL SUMMARY
========================================= */

updateBuild();


/* =========================================
   BACK TO TOP
========================================= */

(function() {

    const button = document.getElementById("homeBackToTop");

    if (!button) {
        return;
    }

    function updateButton() {

        button.classList.toggle(
            "is-visible",
            window.scrollY > 200
        );

    }

    window.addEventListener("scroll", updateButton, {
        passive: true
    });

    button.addEventListener("click", function() {

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });

    });

    updateButton();

})();

</script>