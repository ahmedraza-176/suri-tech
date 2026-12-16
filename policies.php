<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$storeBase = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);

if ($storeBase === '/' || $storeBase === '.') {
    $storeBase = '';
}

require_once __DIR__ . '/config/connection.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Read Suri's Tech return, exchange, warranty, order cancellation, and Cash on Delivery policies.">
    <meta name="theme-color" content="#ffffff">
    <title>Returns, Exchanges &amp; Warranty | Suri's Tech</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/css/tailwind.css?v=20261203-2">
    <style>
        .policy-page {
            min-height: 60vh;
            padding: 48px 0 64px;
            background: var(--st-bg);
        }

        .policy-container {
            width: min(100% - 36px, 1000px);
            margin: 0 auto;
        }

        .policy-hero {
            margin-bottom: 28px;
            padding: 38px;
            border-radius: 18px;
            background: linear-gradient(135deg, #0a1a33, #14509b);
            color: #fff;
        }

        .policy-hero p {
            max-width: 700px;
            margin: 10px 0 0;
            color: #d7e6fb;
            font-size: 15px;
        }

        .policy-hero h1 {
            margin: 0;
            color: #fff;
            font-size: clamp(28px, 5vw, 40px);
        }

        .policy-card {
            margin-top: 20px;
            padding: 30px;
            border: 1px solid var(--st-border);
            border-radius: 16px;
            background: var(--st-white);
            box-shadow: var(--st-shadow-sm);
        }

        .policy-card h2 {
            margin: 0 0 20px;
            font-size: 23px;
        }

        .policy-card h3 {
            margin: 24px 0 8px;
            font-size: 16px;
        }

        .policy-card h3:first-of-type {
            margin-top: 0;
        }

        .policy-card p {
            margin: 0 0 12px;
            color: var(--st-muted);
            line-height: 1.75;
        }

        .policy-card ul {
            margin: 0 0 16px;
            padding-left: 22px;
            color: var(--st-muted);
        }

        .policy-card li {
            margin: 8px 0;
            padding-left: 3px;
            line-height: 1.7;
        }

        .policy-card a {
            color: var(--st-primary);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .policy-card a:hover {
            color: var(--st-primary-dark);
        }

        @media (max-width: 600px) {
            .policy-page {
                padding: 28px 0 44px;
            }

            .policy-hero,
            .policy-card {
                padding: 24px 20px;
            }

            .policy-card h2 {
                font-size: 21px;
            }
        }

        body.store-dark-mode .policy-page {
            background: #0c1424;
        }

        body.store-dark-mode .policy-card {
            border-color: #26344a;
            background: #101827;
        }

        body.store-dark-mode .policy-card h2,
        body.store-dark-mode .policy-card h3 {
            color: #f1f5f9;
        }

        body.store-dark-mode .policy-card p,
        body.store-dark-mode .policy-card ul {
            color: #a9b8cc;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/partials-frontend/partials/header.php'; ?>

    <main class="policy-page">
        <div class="policy-container">
            <header class="policy-hero">
                <h1>Returns, Exchanges &amp; Warranty</h1>
                <p>Please review these terms before placing an order or making a claim with Suri's Tech.</p>
            </header>

            <section class="policy-card" aria-labelledby="returns-heading">
                <h2 id="returns-heading">Return &amp; Exchange Policy</h2>
                <p>We strive to provide high-quality computer parts and accessories. Returns and exchange requests are subject to the following conditions.</p>

                <h3>Eligibility</h3>
                <ul>
                    <li>Contact us within 3 days of the purchase date to request a return or exchange.</li>
                    <li>The product must be sealed, unopened, and in its original packaging.</li>
                    <li>Opened, used, or damaged products cannot be returned or exchanged.</li>
                </ul>

                <h3>Non-returnable items and shipping damage</h3>
                <ul>
                    <li>Opened or unsealed products are not eligible for return or exchange.</li>
                    <li>Backordered items requested on order are final sale and cannot be returned or exchanged.</li>
                    <li>Report products damaged during shipping within 24 hours of delivery. Include a clear video recorded while opening the package that shows the package and product condition.</li>
                </ul>

                <h3>How to request a return or exchange</h3>
                <ol>
                    <li><a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/contact.php">Contact Suri's Tech</a> within 3 days of purchase.</li>
                    <li>Provide your order number and proof of purchase.</li>
                    <li>If approved, we will provide instructions for returning the item.</li>
                </ol>
                <p>The customer is responsible for return shipping costs. Once the item is received and inspected, an approved refund will be issued using the original payment method. Refunds are available only when the item meets the return conditions. Shipping fees are non-refundable.</p>
            </section>

            <section class="policy-card" aria-labelledby="warranty-heading">
                <h2 id="warranty-heading">Warranty Policy</h2>
                <p>Warranty service is provided according to the applicable manufacturer, supplier, or distributor terms. Suri's Tech acts as a reseller/vendor.</p>

                <h3>General warranty terms</h3>
                <ul>
                    <li>Warranty covers manufacturing defects within the specified warranty period.</li>
                    <li>If your invoice says â€œWarranty Card Issued,â€ make sure you receive the card with your invoice. Our support team may be unable to process the claim without it.</li>
                    <li>The original invoice is required for all warranty claims. Claims without a valid invoice may be declined.</li>
                    <li>The warranty period starts when the invoice is generated. Please check your product before leaving the store; issues found afterward are handled as normal warranty claims.</li>
                </ul>

                <h3>Important conditions and exclusions</h3>
                <ul>
                    <li>A claim may be rejected if the product is broken, burned, or rusted due to environmental conditions; is submitted in poor condition or without its original protective packaging; or has a damaged or tampered warranty sticker or serial number.</li>
                    <li>Accidental damage, electrical surges, and software-related issues are not covered.</li>
                    <li>Power adapters, cables, printer cartridges/toners, and additional accessories are not covered under warranty.</li>
                    <li>LCD/LED warranty does not cover screen defects such as dead pixels or dots.</li>
                </ul>

                <h3>Warranty claim process</h3>
                <ul>
                    <li>If a claim is approved, the manufacturer, supplier, or distributor decides whether to repair or replace the product.</li>
                    <li>Warranty processing may take 3 to 6 weeks.</li>
                    <li>If a product is discontinued, the manufacturer may offer an upgrade for an additional charge. If the customer declines, a partial refund may be issued.</li>
                    <li>Some products have a limited warranty: the first year is free, while additional years require paid service.</li>
                </ul>

                <h3>Special cases and service hours</h3>
                <ul>
                    <li><strong>International warranty:</strong> Customers must register the product with the manufacturer and handle the claim directly.</li>
                    <li><strong>Used hardware:</strong> Used hardware comes with a checking warranty only. Inspect it before purchase.</li>
                    <li><strong>Custom PCs:</strong> Warranty is void if the PC case is opened or components are added or removed without prior approval from our service center.</li>
                    <li><strong>Warranty service hours:</strong> Monday to Friday, 11:30 AM to 6:30 PM. <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/contact.php">Contact our support team</a> for assistance.</li>
                </ul>
            </section>

            <section class="policy-card" aria-labelledby="orders-heading">
                <h2 id="orders-heading">Order Cancellation &amp; Cash on Delivery</h2>
                <p>Suri's Tech may cancel, refuse, or limit an order placed through our website, online platforms, or other sales channels when reasonably necessary. This may happen at any stage of order processing, including after confirmation.</p>
                <p>Reasons may include product unavailability or inventory discrepancies; incomplete, inaccurate, or unverifiable delivery information; a history of rejected or unaccepted Cash on Delivery orders; suspicious or high-risk activity; or pricing, technical, or system errors.</p>
                <p>If an order is cancelled before payment or shipment, no compensation or damages are payable. If payment has already been received, the customer is eligible for a refund in accordance with the Refund Policy.</p>
                <p>By placing an order, the customer acknowledges and agrees to these terms. These terms are governed by the laws of the Islamic Republic of Pakistan. Courts in Karachi, Sindh, including the relevant Consumer Courts, shall have jurisdiction over disputes related to our products or services.</p>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/partials-frontend/partials/footer.php'; ?>
</body>
</html>

