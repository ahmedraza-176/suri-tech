
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$storeBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

if ($storeBase === '.' || $storeBase === '/') {
    $storeBase = '';
}

require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/store-contacts.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta name="description" content="Find answers about ordering, payments, delivery, returns, warranty, and customer reviews at Suri's Tech.">

    <meta name="theme-color" content="#ffffff">

    <title>Frequently Asked Questions | Suri's Tech</title>

    <link rel="stylesheet" href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/css/tailwind.css?v=20261203-2">

    <style>
        /* =====================================
           FAQ PAGE
        ===================================== */

        .faq-page {
            min-height: 60vh;
            padding: 48px 0 64px;
            background: var(--st-bg);
        }

        .faq-container {
            width: min(100% - 36px, 1000px);
            margin: 0 auto;
        }

        /* =====================================
           FAQ HERO
        ===================================== */

        .faq-hero {
            margin-bottom: 28px;
            padding: 38px;
            border-radius: 18px;
            background: linear-gradient(135deg, #0a1a33, #14509b);
            color: #fff;
        }

        .faq-hero h1 {
            margin: 0;
            color: #fff;
            font-size: clamp(28px, 5vw, 40px);
        }

        .faq-hero p {
            max-width: 700px;
            margin: 10px 0 0;
            color: #d7e6fb;
            font-size: 15px;
            line-height: 1.7;
        }

        /* =====================================
           FAQ GROUP
        ===================================== */

        .faq-group {
            margin-top: 20px;
            padding: 28px;
            border: 1px solid var(--st-border);
            border-radius: 16px;
            background: var(--st-white);
            box-shadow: var(--st-shadow-sm);
        }

        .faq-group h2 {
            margin: 0 0 14px;
            font-size: 21px;
            color: var(--st-ink);
        }

        /* =====================================
           FAQ ITEM
        ===================================== */

        .faq-item {
            border-top: 1px solid var(--st-border);
        }

        .faq-item summary {
            position: relative;
            padding: 17px 40px 17px 0;
            color: var(--st-ink);
            font-weight: 700;
            line-height: 1.5;
            cursor: pointer;
            list-style: none;
            transition: color .2s ease;
        }

        .faq-item summary::-webkit-details-marker {
            display: none;
        }

        .faq-item summary::marker {
            display: none;
            content: "";
        }

        /* PLUS ICON */

        .faq-item summary::after {
            content: "+";
            position: absolute;
            top: 50%;
            right: 2px;

            width: 26px;
            height: 26px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: var(--st-primary);
            font-size: 25px;
            font-weight: 400;
            line-height: 1;

            transform: translateY(-50%);
            transition: color .2s ease, transform .2s ease;
        }

        /* MINUS ICON */

        .faq-item[open] summary::after {
            content: "\2212";
            font-size: 25px;
        }

        /* HOVER */

        .faq-item summary:hover {
            color: var(--st-primary);
        }

        .faq-item summary:hover::after {
            color: var(--st-primary-dark);
        }

        /* =====================================
           FAQ ANSWER
        ===================================== */

        .faq-answer {
            padding: 0 28px 17px 0;
            color: var(--st-muted);
            line-height: 1.75;
        }

        .faq-answer p {
            margin: 0 0 10px;
        }

        .faq-answer p:last-child {
            margin-bottom: 0;
        }

        .faq-answer a {
            color: var(--st-primary);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .faq-answer a:hover {
            color: var(--st-primary-dark);
        }

        /* =====================================
           DARK MODE
        ===================================== */

        body.store-dark-mode .faq-page {
            background: #0c1424;
        }

        body.store-dark-mode .faq-hero {
            background: linear-gradient(135deg, #101827, #173b69);
        }

        body.store-dark-mode .faq-group {
            border-color: #26344a;
            background: #101827;
        }

        body.store-dark-mode .faq-group h2,
        body.store-dark-mode .faq-item summary {
            color: #f1f5f9;
        }

        body.store-dark-mode .faq-item {
            border-color: #293548;
        }

        body.store-dark-mode .faq-answer {
            color: #a9b8cc;
        }

        body.store-dark-mode .faq-item summary:hover {
            color: #60a5fa;
        }

        /* =====================================
           MOBILE
        ===================================== */

        @media (max-width: 600px) {

            .faq-page {
                padding: 28px 0 44px;
            }

            .faq-container {
                width: min(100% - 28px, 1000px);
            }

            .faq-hero {
                padding: 24px 20px;
                border-radius: 14px;
            }

            .faq-hero h1 {
                font-size: 29px;
            }

            .faq-hero p {
                font-size: 14px;
            }

            .faq-group {
                padding: 24px 20px;
                border-radius: 14px;
            }

            .faq-group h2 {
                font-size: 19px;
            }

            .faq-item summary {
                padding: 16px 36px 16px 0;
                font-size: 14px;
            }

            .faq-answer {
                padding-right: 5px;
                font-size: 14px;
            }
        }

    </style>
</head>

<body>

    <?php include __DIR__ . '/partials-frontend/partials/header.php'; ?>

    <main class="faq-page">

        <div class="faq-container">

            <!-- FAQ HERO -->

            <header class="faq-hero">

                <h1>Frequently Asked Questions</h1>

                <p>
                    Quick answers about shopping with Suri's Tech.
                    If you need more help, our team is ready to assist.
                </p>

            </header>

            <!-- ORDERS & PAYMENTS -->

            <section class="faq-group" aria-labelledby="faq-orders-heading">

                <h2 id="faq-orders-heading">Orders &amp; Payments</h2>

                <details class="faq-item">
                    <summary>How do I place an order?</summary>

                    <div class="faq-answer">
                        <p>
                            Choose an available product, add it to your cart,
                            and continue to checkout. Enter your contact and
                            delivery details, then select one of the payment
                            methods shown at checkout.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary>Which payment methods can I use?</summary>

                    <div class="faq-answer">
                        <p>
                            Payment options are shown during checkout.
                            Cash on Delivery and Bank Transfer are accepted;
                            follow the checkout instructions for the method
                            you select.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary>Can an order be cancelled?</summary>

                    <div class="faq-answer">
                        <p>
                            Orders may be cancelled or refused when necessary,
                            including if an item is unavailable, delivery
                            details cannot be verified, or a pricing or system
                            error occurs. See our
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/policies.php">
                                order and cancellation policy
                            </a>
                            for details.
                        </p>
                    </div>
                </details>

            </section>

            <!-- DELIVERY -->

            <section class="faq-group" aria-labelledby="faq-delivery-heading">

                <h2 id="faq-delivery-heading">Delivery</h2>

                <details class="faq-item">
                    <summary>How are delivery charges calculated?</summary>

                    <div class="faq-answer">
                        <p>
                            Delivery charges depend on the delivery city and
                            are calculated during checkout. The applicable
                            fee is shown before you place your order.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary>What should I do if my parcel arrives damaged?</summary>

                    <div class="faq-answer">
                        <p>
                            Report shipping damage within 24 hours of delivery.
                            Keep the packaging and provide a clear video
                            recorded while opening the package that shows its
                            condition and the damaged product. Contact us
                            through the
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/contact.php">
                                Contact Us page
                            </a>.
                        </p>
                    </div>
                </details>

            </section>

            <!-- RETURNS & WARRANTY -->

            <section class="faq-group" aria-labelledby="faq-returns-heading">

                <h2 id="faq-returns-heading">Returns &amp; Warranty</h2>

                <details class="faq-item">
                    <summary>Can I return or exchange a product?</summary>

                    <div class="faq-answer">
                        <p>
                            Contact us within 3 days of purchase. The item must
                            be sealed, unopened, and in its original packaging.
                            Opened, used, damaged, and backordered items are not
                            eligible. Read the full
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/policies.php">
                                Returns, Exchanges &amp; Warranty policy
                            </a>
                            before requesting a return.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary>How do I make a warranty claim?</summary>

                    <div class="faq-answer">
                        <p>
                            Warranty coverage depends on the manufacturer,
                            supplier, or distributor terms. Keep your original
                            invoice, as it is required for a claim. Approved
                            claims may take 3 to 6 weeks to process. See the
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/policies.php">
                                warranty policy
                            </a>
                            for exclusions and other conditions.
                        </p>
                    </div>
                </details>

            </section>

            <!-- PRODUCTS & REVIEWS -->

            <section class="faq-group" aria-labelledby="faq-products-heading">

                <h2 id="faq-products-heading">Products &amp; Reviews</h2>

                <details class="faq-item">
                    <summary>How can I check a product's availability and warranty?</summary>

                    <div class="faq-answer">
                        <p>
                            Check the product page for its current availability,
                            condition, and listed warranty details. If you need
                            clarification before ordering,
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/contact.php">
                                contact our team
                            </a>.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary>How can I leave a product or store review?</summary>

                    <div class="faq-answer">
                        <p>
                            Sign in, open the
                            <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/reviews/index.php">
                                Customer Reviews page
                            </a>,
                            and choose a product or leave the product field
                            blank to review your overall store experience.
                            Reviews are shown after admin approval.
                        </p>
                    </div>
                </details>

            </section>

            <!-- NEED MORE HELP -->

            <section class="faq-group" aria-labelledby="faq-help-heading">

                <h2 id="faq-help-heading">Need More Help?</h2>

                <div class="faq-answer">

                    <p>
                        Send us a message using the
                        <a href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/contact.php">
                            Contact Us page
                        </a>,
                        or choose either contact:
                    </p>

                    <p>
                        <a href="tel:<?= htmlspecialchars($storeContactOptions[0]['tel'], ENT_QUOTES, 'UTF-8'); ?>">
                            Call Mohsin Suri:
                            <?= htmlspecialchars($storeContactOptions[0]['display'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>

                        <br>

                        <a href="tel:<?= htmlspecialchars($storeContactOptions[1]['tel'], ENT_QUOTES, 'UTF-8'); ?>">
                            Call Pervez Suri:
                            <?= htmlspecialchars($storeContactOptions[1]['display'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </p>

                </div>

            </section>

        </div>

    </main>

    <?php include __DIR__ . '/partials-frontend/partials/footer.php'; ?>

</body>
</html>
