
<?php

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/store-contacts.php';

$storeBase = $storeBase ?? '';

$footerLoggedIn = isset($_SESSION['user_id']);
$footerLoginUrl = $storeBase . '/auth/login.php';

/* WHATSAPP NUMBER */
$footer_whatsapp_number = $storeContactOptions[0]['whatsapp'];

/* WHATSAPP MESSAGE */
$footer_whatsapp_message =
    "Assalam o Alaikum,\n\n" .
    "I am interested in your products.\n\n" .
    "Please provide more details.";

$footer_whatsapp_url =
    "https://wa.me/" .
    $footer_whatsapp_number .
    "?text=" .
    rawurlencode($footer_whatsapp_message);

$footer_base = htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8');
$footer_wa = htmlspecialchars($footer_whatsapp_url, ENT_QUOTES, 'UTF-8');

?>

<style>

/* =========================================
   SURIS TECH FOOTER
========================================= */
.sf-whatsapp-float {
    position: fixed !important;
    bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;
}
.frontend-footer,
.frontend-footer * {
    box-sizing: border-box;
}

.frontend-footer {
    width: 100%;
    max-width: 100%;
    position: relative;

    background: linear-gradient(180deg, #0a1a33 0%, #071326 100%);
    color: #b7c4d8;

    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    font-size: 14px;
    line-height: 1.6;
}

.frontend-footer a {
    color: inherit;
    text-decoration: none;
    transition: all .25s ease;
}

.frontend-footer :focus-visible {
    outline: 2px solid #4b9bff;
    outline-offset: 2px;
}

/* CONTAINER */

.sf-container {
    width: min(100% - 40px, 1320px);
    margin: 0 auto;
}

/* MAIN FOOTER */

.sf-main {
    display: grid;
    grid-template-columns: 1.35fr 1fr 1fr 1.3fr;
    gap: 44px;
    padding: 64px 0 44px;
}

/* =========================================
   LOGO - PROFESSIONAL PC SIZE
========================================= */

.frontend-footer .sf-main > div:first-child > a {
    display: inline-flex;
    align-items: center;
    justify-content: flex-start;
    width: auto;
    max-width: 100%;
    margin: 0;
    padding: 0;
    line-height: 0;
}

.frontend-footer .sf-logo {
    display: block;
    width: 250px;
    max-width: 100%;
    height: 85px;

    object-fit: contain;
    object-position: left center;

    margin: 0;
    padding: 0;
}

/* ABOUT */

.sf-about {
    max-width: 340px;
    margin: 12px 0 0;
    color: #93a6c0;
}

/* SOCIAL */

.sf-social {
    display: flex;
    gap: 10px;
    margin-top: 24px;
}

.sf-social a {
    width: 40px;
    height: 40px;

    display: grid;
    place-items: center;

    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;

    background: rgba(255,255,255,.05);
    color: #c9d6e8;

    transition: all .25s ease;
}

.sf-social a:hover {
    background: #1572e8;
    border-color: #1572e8;
    color: #fff;
    transform: translateY(-3px);
}

/* HEADINGS */

.sf-title {
    margin: 0 0 20px;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: -.01em;
}

.sf-title::after {
    content: "";
    display: block;
    width: 32px;
    height: 3px;
    margin-top: 10px;
    border-radius: 3px;
    background: #1572e8;
}

/* LINKS */

.sf-links {
    margin: 0;
    padding: 0;
    list-style: none;
}

.sf-links li + li {
    margin-top: 12px;
}

.sf-links a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #93a6c0;
}

.sf-links a::before {
    content: "";
    width: 5px;
    height: 5px;
    flex: 0 0 5px;
    border-radius: 50%;
    background: #2c4670;
    transition: all .25s ease;
}

.sf-links a:hover {
    color: #fff;
}

.sf-links a:hover::before {
    background: #4b9bff;
    transform: translateX(3px);
}

/* CONTACT */

.sf-contact {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.sf-owner-name {
    margin: -8px 0 16px;
    color: #93a6c0;
    font-size: 13px;
    line-height: 1.5;
}

.sf-owner-name strong {
    color: #e1e9f5;
}

.sf-contact + .sf-contact {
    margin-top: 18px;
}

.sf-contact-icon {
    flex: 0 0 40px;
    width: 40px;
    height: 40px;

    display: grid;
    place-items: center;

    border-radius: 10px;
    background: rgba(21,114,232,.16);
    color: #5aa6ff;
}

.sf-contact-whatsapp-icon {
    border-radius: 50%;
}

.sf-contact small {
    display: block;
    color: #6f84a3;
    font-size: 12px;
}

.sf-contact a,
.sf-contact p {
    display: inline-block;
    margin: 2px 0 0;
    color: #e1e9f5;
    font-size: 14px;
}

.sf-contact a:hover {
    color: #5aa6ff;
}

.sf-map-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 6px;
    padding: 7px 12px;
    border: 1px solid rgba(90,166,255,.28);
    border-radius: 999px;
    background: rgba(21,114,232,.12);
    color: #5aa6ff !important;
    font-weight: 600;
    line-height: 1.2;
    transition: background .2s ease, border-color .2s ease, color .2s ease, transform .2s ease;
}

.sf-map-link:hover {
    border-color: rgba(90,166,255,.55);
    background: rgba(21,114,232,.22);
    color: #8cc1ff !important;
    transform: translateY(-1px);
}

.sf-contact-action {
    display: inline-flex !important;
    align-items: center;
    margin-top: 7px !important;
    padding: 5px 10px;
    border: 1px solid rgba(90,166,255,.3);
    border-radius: 999px;
    color: #8fc2ff !important;
    font-size: 12px !important;
    font-weight: 700;
}

.sf-contact-action:hover {
    background: rgba(21,114,232,.16);
}

/* BOTTOM FOOTER */

.sf-bottom {
    border-top: 1px solid rgba(255,255,255,.1);
}

.sf-bottom-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 22px 0;
}

.sf-bottom p {
    margin: 0;
    color: #7388a8;
    font-size: 13px;
}

/* PAYMENT METHODS */

.sf-pay {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
}

.sf-pay > span:first-child {
    margin-right: 6px;
    color: #6f84a3;
    font-size: 12px;
}

.sf-pay span + span {
    padding: 5px 12px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 999px;
    background: rgba(255,255,255,.05);
    color: #c9d6e8;
    font-size: 12px;
    font-weight: 600;
}

/* =========================================
   WHATSAPP FLOAT BUTTON
========================================= */

.sf-whatsapp-float {
    position: fixed !important;
    z-index: 999 !important;

    right: 14px !important;
    bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;

    width: 50px !important;
    height: 50px !important;

    display: grid !important;
    place-items: center !important;

    border-radius: 50%;
    color: #fff;
    background: #20b96b;

    box-shadow: 0 9px 24px #148c4f47;
    transition: all .25s ease;
}

.sf-whatsapp-float:hover {
    color: #fff;
    transform: translateY(-4px) scale(1.04);
    box-shadow: 0 13px 30px #148c4f5c;
}

.sf-whatsapp-float svg {
    width: 28px;
    height: 28px;
    fill: currentColor;
}

/* =========================================
   TABLET
========================================= */

@media (max-width: 1000px) {

    .sf-main {
        grid-template-columns: 1fr 1fr;
        gap: 40px 32px;
        padding: 48px 0 32px;
    }

    .frontend-footer .sf-logo {
        width: 230px;
        height: 78px;
    }
}

/* =========================================
   MOBILE
========================================= */

@media (max-width: 560px) {

    .sf-container {
        width: calc(100% - 30px);
    }

    .sf-main {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 35px 20px;
        padding: 40px 0 32px;
    }

    /* STORE INFORMATION FULL WIDTH */

    .sf-main > div:first-child {
        grid-column: 1 / -1;
    }

    /* MOBILE LOGO */

    .frontend-footer .sf-logo {
        width: 220px;
        max-width: 100%;
        height: 76px;
    }

    .sf-about {
        max-width: 340px;
        margin-top: 10px;
        font-size: 14px;
        line-height: 1.7;
    }

    /* SOCIAL */

    .sf-social {
        gap: 10px;
        margin-top: 20px;
    }

    .sf-social a {
        width: 40px;
        height: 40px;
    }

    /* HEADINGS */

    .sf-title {
        font-size: 16px;
        margin-bottom: 18px;
    }

    /* LINKS */

    .sf-links li + li {
        margin-top: 12px;
    }

    .sf-links a {
        font-size: 13px;
    }

    /* CONTACT */

    .sf-contact {
        gap: 10px;
    }

    .sf-contact-icon {
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
    }

    .sf-contact a,
    .sf-contact p {
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    /* BOTTOM */

    .sf-bottom-inner {
        flex-direction: column;
        text-align: center;
        gap: 16px;
        padding: 22px 0;
    }

    .sf-pay {
        justify-content: center;
        gap: 8px;
    }
}

/* =========================================
   SMALL MOBILE
========================================= */

@media (max-width: 360px) {

    .sf-main {
        column-gap: 12px;
    }

    .frontend-footer .sf-logo {
        width: 190px;
        max-width: 100%;
        height: 68px;
    }

    .sf-contact {
        gap: 7px;
    }
}

/* REDUCED MOTION */

@media (prefers-reduced-motion: reduce) {

    .frontend-footer *,
    .sf-whatsapp-float {
        transition: none !important;
    }
}

/* MOBILE TEXT ZOOM */

html,
body {
    -webkit-text-size-adjust: 100%;
}

button,
a {
    touch-action: manipulation;
}

/* LARGE FOOTER LOGO - PC */
.frontend-footer .sf-logo {
    display: block;
    width: 160px;
    height: 160px;
    max-width: 100%;
    object-fit: contain;
    object-position: left center;
    margin: 0;
    padding: 0;
}

/* TABLET */
@media (max-width: 1000px) {
    .frontend-footer .sf-logo {
        width: 145px;
        height: 145px;
    }
}

/* MOBILE */
@media (max-width: 560px) {
    .frontend-footer .sf-logo {
        width: 135px;
        height: 135px;
    }
}

/* SMALL MOBILE */
@media (max-width: 360px) {
    .frontend-footer .sf-logo {
        width: 120px;
        height: 120px;
    }
}

@media (max-width: 768px) {
    .sf-whatsapp-float {
        bottom: calc(102px + env(safe-area-inset-bottom, 0px)) !important;
    }
}
/* =========================================
   REMOVE EXTRA WHITE SPACE AFTER FOOTER
========================================= */

html,
body {
    margin: 0 !important;
    padding: 0 !important;
    width: 100%;
    min-height: 100%;
    overflow-x: hidden;
}

.frontend-footer {
    display: block;
    width: 100%;
    max-width: 100%;
    margin: 0 !important;
    padding-bottom: 0 !important;
}

/* Remove unwanted bottom spacing */
.frontend-footer:last-child {
    margin-bottom: 0 !important;
}

/* Prevent horizontal overflow on all devices */
@media (max-width: 768px) {
    html,
    body {
        overflow-x: clip;
    }

    .frontend-footer {
        margin-bottom: 0 !important;
    }
}
</style>


<footer class="frontend-footer">

    <div class="sf-container">

        <div class="sf-main">

            <!-- STORE INFO -->

            <div>

                <a href="<?php echo $footer_base; ?>/index.php"
                   aria-label="Suri's Tech Home">

                    <img
                        src="<?php echo $footer_base; ?>/images/suristechlogo-Photoroom.png"
                        alt="Suris Tech"
                        class="sf-logo"
                    >

                </a>

                <p class="sf-about">
                    Shop quality products at competitive prices.
                    Enjoy a simple, secure and reliable online
                    shopping experience.
                </p>

                <div class="sf-social">

                    <a
                        href="https://www.facebook.com/computer.suris/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Facebook"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M14 8h3V4h-3c-3.31 0-6 2.69-6 6v2H5v4h3v8h4v-8h3l1-4h-4v-2c0-1.1.9-2 2-2z"></path>
                        </svg>
                    </a>

                    <a
                        href="https://www.instagram.com/suristech1/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Instagram"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                            <circle cx="12" cy="12" r="4"></circle>
                            <circle cx="17.5" cy="6.5" r="0.5" fill="currentColor"></circle>
                        </svg>
                    </a>

                    <a
                        href="<?php echo $footer_wa; ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="WhatsApp"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 11.5a8.38 8.38 0 0 1-9 8.5 8.5 8.5 0 0 1-4.3-1.2L3 20l1.3-4.5A8.5 8.5 0 1 1 21 11.5z"></path>
                            <path d="M8 9.5c.3 1.7 2.2 3.8 4 4.3.6.2 1.3-.1 1.7-.7l.4-.6"></path>
                        </svg>
                    </a>

                </div>

            </div>


            <!-- QUICK LINKS -->

            <div>

                <h3 class="sf-title">Quick Links</h3>

                <ul class="sf-links">

                    <li>
                        <a href="<?php echo $footer_base; ?>/index.php">Home</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/about.php">About Us</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/products/index.php">All Products</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/reviews/index.php">Customer Reviews</a>
                    </li>

                    <li>
                        <a
                            href="<?php echo $footer_base; ?>/cart/index.php"
                        >Shopping Cart</a>
                    </li>

                    <li>
                        <a
                            href="<?php echo $footerLoggedIn
                                ? $footer_base . '/accounts/index.php'
                                : htmlspecialchars($footerLoginUrl . '?redirect=accounts/index.php', ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (!$footerLoggedIn): ?>
                                data-auth-popup="login"
                                data-auth-redirect="accounts/index.php"
                            <?php endif; ?>
                        >My Account</a>
                    </li>

                </ul>

            </div>


            <!-- CUSTOMER SERVICE -->

            <div>

                <h3 class="sf-title">Customer Service</h3>

                <ul class="sf-links">

                    <li>
                        <a href="<?php echo $footer_base; ?>/contact.php">Contact Us</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/faq.php">FAQ</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/checkout/details.php">Checkout</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/build-pc.php">Build Your PC</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/sell-device.php">Sell Your Device</a>
                    </li>

                    <li>
                        <a href="<?php echo $footer_base; ?>/policies.php">Returns &amp; Warranty</a>
                    </li>

                </ul>

            </div>


            <!-- CONTACT -->

            <div>

                <h3 class="sf-title">Contact Us</h3>
                <p class="sf-owner-name">Choose either contact for a quick response.</p>

                <div class="sf-contact">

                    <div class="sf-contact-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </div>

                    <div>
                        <small>Call <?php echo htmlspecialchars($storeContactOptions[0]['name'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <a
                            href="tel:<?php echo htmlspecialchars($storeContactOptions[0]['tel'], ENT_QUOTES, 'UTF-8'); ?>"
                        ><?php echo htmlspecialchars($storeContactOptions[0]['display'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <a
                            class="sf-contact-action"
                            href="https://wa.me/<?php echo htmlspecialchars($storeContactOptions[0]['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>?text=<?php echo rawurlencode('Hello ' . $storeContactOptions[0]['name'] . ', I need help with a product or order.'); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >WhatsApp Mohsin</a>
                    </div>

                </div>

                <div class="sf-contact">

                    <div class="sf-contact-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </div>

                    <div>
                        <small>Call <?php echo htmlspecialchars($storeContactOptions[1]['name'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <a
                            href="tel:<?php echo htmlspecialchars($storeContactOptions[1]['tel'], ENT_QUOTES, 'UTF-8'); ?>"
                        ><?php echo htmlspecialchars($storeContactOptions[1]['display'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <a
                            class="sf-contact-action"
                            href="https://wa.me/<?php echo htmlspecialchars($storeContactOptions[1]['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>?text=<?php echo rawurlencode('Hello ' . $storeContactOptions[1]['name'] . ', I need help with a product or order.'); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >WhatsApp Pervez</a>
                    </div>

                </div>


                <div class="sf-contact">

                    <div class="sf-contact-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                            <polyline points="3,7 12,13 21,7"></polyline>
                        </svg>
                    </div>

                    <div>
                        <small>Email</small>
                        <a href="<?php echo $footer_base; ?>/contact.php">Send us a message</a>
                    </div>

                </div>

<div class="sf-contact">

    <div class="sf-contact-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z"></path>
            <circle cx="12" cy="10" r="2.5"></circle>
        </svg>
    </div>

    <div>
        <small>Location</small>

        <p>
            Sasi Arcade,<br>
            1st Floor, Shop No. 70,<br>
            Karachi, Pakistan, 75500
        </p>

        <a
            href="https://www.google.com/maps/search/?api=1&query=Sasi+Arcade+1st+Floor+Shop+No+70+Karachi+Pakistan+75500"
            target="_blank"
            rel="noopener noreferrer"
            class="sf-map-link"
        >View on Map →</a>

    </div>

</div>
            </div>

        </div>

    </div>


    <!-- BOTTOM FOOTER -->

    <div class="sf-bottom">

        <div class="sf-container sf-bottom-inner">

            <p>
                © <?php echo date("Y"); ?> Suri's Tech.
                All rights reserved.
            </p>

            <div class="sf-pay">

                <span>We Accept</span>
                <span>Cash on Delivery</span>
                <span>Bank Transfer</span>

            </div>

        </div>

    </div>

</footer>

<!-- FLOATING WHATSAPP BUTTON -->

<a
    href="<?php echo $footer_wa; ?>"
    class="sf-whatsapp-float"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Contact Mohsin Suri on WhatsApp"
    title="Chat with Mohsin Suri on WhatsApp"
>

    <svg viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16.04 3C8.88 3 3.06 8.76 3.06 15.85c0 2.26.6 4.47 1.73 6.42L3 29l6.95-1.8a13.1 13.1 0 0 0 6.09 1.5h.01c7.16 0 12.98-5.76 12.98-12.85A12.75 12.75 0 0 0 16.04 3Zm0 23.5c-1.91 0-3.79-.51-5.43-1.48l-.39-.23-4.12 1.07 1.1-3.99-.26-.41a10.6 10.6 0 0 1-1.64-5.61c0-5.87 4.82-10.65 10.75-10.65 2.87 0 5.57 1.11 7.6 3.13a10.48 10.48 0 0 1 3.15 7.52c0 5.87-4.82 10.65-10.76 10.65Zm5.9-7.98c-.32-.16-1.89-.92-2.18-1.02-.29-.11-.5-.16-.71.16-.21.32-.82 1.02-1 1.23-.18.21-.37.24-.69.08-.32-.16-1.35-.49-2.57-1.55-.95-.84-1.59-1.87-1.78-2.19-.18-.32-.02-.49.14-.65.14-.14.32-.37.48-.55.16-.18.21-.32.32-.53.11-.21.05-.4-.03-.55-.08-.16-.71-1.71-.97-2.34-.26-.61-.52-.53-.71-.54h-.61c-.21 0-.55.08-.84.4-.29.32-1.1 1.07-1.1 2.62s1.13 3.04 1.29 3.25c.16.21 2.22 3.36 5.37 4.71.75.32 1.33.51 1.78.65.75.24 1.43.21 1.97.13.6-.09 1.89-.77 2.16-1.52.26-.75.26-1.39.18-1.52-.08-.13-.29-.21-.61-.37Z"/>
    </svg>

</a>

<script
    src="<?= $footer_base ?>/js/password-visibility.js"
    defer
></script>
