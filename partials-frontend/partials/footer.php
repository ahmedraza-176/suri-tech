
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
   SURI'S TECH - MODERN RESPONSIVE FOOTER
========================================= */

.frontend-footer,
.frontend-footer * {
    box-sizing: border-box;
}

.frontend-footer {
    --footer-blue: #2585f7;
    --footer-light: #60aaff;
    --footer-text: #a9bad2;

    width: 100%;
    position: relative;
    overflow: hidden;

    background:
        radial-gradient(
            circle at 10% 0%,
            rgba(37, 133, 247, .13),
            transparent 35%
        ),
        linear-gradient(
            145deg,
            #0b1d38 0%,
            #071326 55%,
            #050e1d 100%
        );

    color: var(--footer-text);
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    font-size: 14px;
    line-height: 1.7;
}

.frontend-footer a {
    color: inherit;
    text-decoration: none;
    -webkit-tap-highlight-color: transparent;
}

.frontend-footer a:focus-visible {
    outline: 2px solid var(--footer-light);
    outline-offset: 4px;
    border-radius: 5px;
}

/* =========================================
   CONTAINER
========================================= */

.sf-container {
    width: min(100% - 40px, 1320px);
    margin: 0 auto;
}

/* =========================================
   MAIN FOOTER GRID
========================================= */

.sf-main {
    display: grid;
    grid-template-columns: 1.3fr .85fr .95fr 1.25fr;
    gap: 42px;

    padding: 62px 0 48px;
}

.sf-main > div {
    min-width: 0;
}

/* =========================================
   LOGO
========================================= */

.frontend-footer .sf-main > div:first-child > a {
    display: inline-flex;
    align-items: center;
    justify-content: flex-start;
    max-width: 100%;
    line-height: 0;
}

.frontend-footer .sf-logo {
    display: block;
    width: 160px;
    height: 160px;
    max-width: 100%;

    object-fit: contain;
    object-position: left center;
}

/* =========================================
   ABOUT TEXT
========================================= */

.sf-about {
    max-width: 340px;
    margin: 12px 0 0;

    color: #9aadc7;
    font-size: 13px;
    line-height: 1.9;
}

/* =========================================
   SOCIAL ICONS
========================================= */

.sf-social {
    display: flex;
    flex-wrap: wrap;
    gap: 11px;
    margin-top: 23px;
}

.sf-social a {
    width: 42px;
    height: 42px;

    display: grid;
    place-items: center;

    border: 1px solid rgba(255,255,255,.13);
    border-radius: 13px;

    background: rgba(255,255,255,.055);
    color: #d5e3f7;

    transition:
        background .25s ease,
        border-color .25s ease,
        transform .25s ease,
        color .25s ease;
}

.sf-social a:hover {
    background: var(--footer-blue);
    border-color: var(--footer-blue);
    color: #fff;
    transform: translateY(-4px);
}

.sf-social svg {
    width: 18px;
    height: 18px;
}

/* =========================================
   SECTION HEADINGS
========================================= */

.sf-title {
    position: relative;

    margin: 0 0 24px;
    padding-bottom: 13px;

    color: #fff;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.sf-title::after {
    content: "";

    position: absolute;
    left: 0;
    bottom: 0;

    width: 36px;
    height: 3px;

    border-radius: 10px;
    background: linear-gradient(
        90deg,
        #1680ff,
        #62b4ff
    );
}

/* =========================================
   QUICK LINKS
========================================= */

.sf-links {
    display: flex;
    flex-direction: column;

    margin: 0;
    padding: 0;

    list-style: none;
}

.sf-links li {
    margin: 0;
    padding: 0;
}

.sf-links li + li {
    margin-top: 13px;
}

.sf-links a {
    display: inline-flex;
    align-items: center;
    gap: 10px;

    color: #9aadc7;
    font-size: 13px;
    line-height: 1.6;

    transition:
        color .2s ease,
        transform .2s ease;
}

.sf-links a::before {
    content: "";

    flex: 0 0 6px;
    width: 6px;
    height: 6px;

    border-radius: 50%;
    background: #45648e;

    transition:
        background .2s ease,
        transform .2s ease;
}

.sf-links a:hover {
    color: #fff;
    transform: translateX(4px);
}

.sf-links a:hover::before {
    background: var(--footer-light);
    transform: scale(1.2);
}

/* =========================================
   CONTACT SECTION
========================================= */

.sf-owner-name {
    margin: -10px 0 20px;

    color: #91a7c5;
    font-size: 12px;
    line-height: 1.7;
}

.sf-owner-name strong {
    color: #fff;
}

.sf-contact {
    display: flex;
    align-items: flex-start;
    gap: 13px;

    min-width: 0;
}

.sf-contact + .sf-contact {
    margin-top: 20px;
}

.sf-contact-icon {
    flex: 0 0 42px;
    width: 42px;
    height: 42px;

    display: grid;
    place-items: center;

    border: 1px solid rgba(69,151,255,.17);
    border-radius: 12px;

    background: rgba(37,133,247,.13);
    color: #66adff;
}

.sf-contact-icon svg {
    width: 18px;
    height: 18px;
}

.sf-contact small {
    display: block;
    margin-bottom: 3px;

    color: #8299b8;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .3px;
}

.sf-contact a,
.sf-contact p {
    display: inline-block;

    margin: 0;
    color: #e0eafa;

    font-size: 13px;
    line-height: 1.7;

    overflow-wrap: anywhere;
}

.sf-contact a:hover {
    color: #70b5ff;
}

/* =========================================
   WHATSAPP CONTACT LINKS
========================================= */

.sf-contact-action {
    display: inline-flex !important;
    align-items: center;

    margin-top: 7px !important;
    padding: 6px 11px;

    border: 1px solid rgba(70,163,255,.3);
    border-radius: 30px;

    background: rgba(37,133,247,.10);
    color: #83c0ff !important;

    font-size: 11px !important;
    font-weight: 700;

    transition: all .25s ease;
}

.sf-contact-action:hover {
    border-color: #2585f7;
    background: #2585f7;
    color: #fff !important;
}

/* =========================================
   GOOGLE MAP LINK
========================================= */

.sf-map-link {
    display: inline-flex !important;
    align-items: center;
    gap: 6px;

    margin-top: 9px !important;
    padding: 8px 13px;

    border: 1px solid rgba(90,166,255,.3);
    border-radius: 30px;

    background: rgba(21,114,232,.12);
    color: #72b6ff !important;

    font-size: 12px !important;
    font-weight: 700;

    transition: all .25s ease;
}

.sf-map-link:hover {
    background: #1572e8;
    border-color: #1572e8;
    color: #fff !important;
    transform: translateY(-2px);
}

/* =========================================
   BOTTOM FOOTER
========================================= */

.sf-bottom {
    border-top: 1px solid rgba(255,255,255,.09);
    background: rgba(0,0,0,.13);
}

.sf-bottom-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;

    padding: 22px 0;
}

.sf-bottom p {
    margin: 0;

    color: #8b9eb9;
    font-size: 12px;
}

/* =========================================
   PAYMENT METHODS
========================================= */

.sf-pay {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
}

.sf-pay > span:first-child {
    margin-right: 5px;
    color: #879bb7;
    font-size: 11px;
}

.sf-pay span + span {
    padding: 6px 12px;

    border: 1px solid rgba(255,255,255,.12);
    border-radius: 30px;

    background: rgba(255,255,255,.05);
    color: #d3e1f3;

    font-size: 11px;
    font-weight: 600;
}

/* =========================================
   FLOATING WHATSAPP BUTTON
========================================= */

.sf-whatsapp-float {
    position: fixed !important;
    right: 20px !important;
    bottom: calc(24px + env(safe-area-inset-bottom, 0px)) !important;

    z-index: 999 !important;

    width: 54px !important;
    height: 54px !important;

    display: grid !important;
    place-items: center !important;

    border: 2px solid rgba(255,255,255,.8);
    border-radius: 50%;

    background: #20b96b;
    color: #fff;

    box-shadow: 0 8px 25px rgba(32,185,107,.35);

    transition:
        transform .25s ease,
        box-shadow .25s ease;
}

.sf-whatsapp-float:hover {
    color: #fff;
    transform: translateY(-4px) scale(1.05);

    box-shadow: 0 12px 30px rgba(32,185,107,.48);
}

.sf-whatsapp-float svg {
    width: 27px;
    height: 27px;
    fill: currentColor;
}

/* =========================================
   TABLET
========================================= */

@media (max-width: 1050px) {

    .sf-main {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 42px 35px;

        padding: 50px 0 40px;
    }

    .frontend-footer .sf-logo {
        width: 150px;
        height: 150px;
    }

    .sf-about {
        max-width: 400px;
    }
}

/* =========================================
   MOBILE
========================================= */

@media (max-width: 650px) {

    .sf-container {
        width: calc(100% - 32px);
    }

    .sf-main {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 34px 20px;

        padding: 38px 0 34px;
    }

    /* STORE INFO FULL WIDTH */

    .sf-main > div:first-child {
        grid-column: 1 / -1;
    }

    .frontend-footer .sf-logo {
        width: 135px;
        height: 135px;
    }

    .sf-about {
        max-width: 100%;
        margin-top: 7px;

        font-size: 13px;
        line-height: 1.8;
    }

    /* SOCIAL */

    .sf-social {
        gap: 10px;
        margin-top: 17px;
    }

    .sf-social a {
        width: 42px;
        height: 42px;
        border-radius: 12px;
    }

    /* HEADINGS */

    .sf-title {
        margin-bottom: 19px;
        font-size: 15px;
    }

    /* LINKS */

    .sf-links li + li {
        margin-top: 12px;
    }

    .sf-links a {
        gap: 8px;
        font-size: 12px;
    }

    /* CONTACT FULL WIDTH */

    .sf-main > div:last-child {
        grid-column: 1 / -1;

        padding-top: 23px;
        border-top: 1px solid rgba(255,255,255,.08);
    }

    .sf-contact {
        gap: 12px;
    }

    .sf-contact + .sf-contact {
        margin-top: 18px;
    }

    .sf-contact-icon {
        flex-basis: 40px;
        width: 40px;
        height: 40px;
    }

    .sf-contact a,
    .sf-contact p {
        font-size: 13px;
    }

    /* BOTTOM */

    .sf-bottom-inner {
        flex-direction: column;
        text-align: center;
        gap: 14px;

        padding: 22px 0;
    }

    .sf-pay {
        justify-content: center;
    }

    .sf-whatsapp-float {
        right: 15px !important;
        bottom: calc(100px + env(safe-area-inset-bottom, 0px)) !important;

        width: 50px !important;
        height: 50px !important;
    }
}

/* =========================================
   SMALL MOBILE
========================================= */

@media (max-width: 380px) {

    .sf-container {
        width: calc(100% - 26px);
    }

    .sf-main {
        column-gap: 13px;
        row-gap: 30px;
    }

    .frontend-footer .sf-logo {
        width: 120px;
        height: 120px;
    }

    .sf-title {
        font-size: 14px;
    }

    .sf-links a {
        font-size: 11px;
    }

    .sf-contact {
        gap: 9px;
    }

    .sf-contact-icon {
        flex-basis: 36px;
        width: 36px;
        height: 36px;
    }

    .sf-pay span + span {
        padding: 5px 9px;
        font-size: 10px;
    }
}

/* =========================================
   ACCESSIBILITY - REDUCED MOTION
========================================= */

@media (prefers-reduced-motion: reduce) {

    .frontend-footer *,
    .sf-whatsapp-float {
        scroll-behavior: auto !important;
        animation: none !important;
        transition: none !important;
    }
}

/* =========================================
   PREVENT FOOTER OVERFLOW
========================================= */

.frontend-footer {
    overflow-wrap: break-word;
}

.frontend-footer img,
.frontend-footer svg {
    max-width: 100%;
}
.frontend-footer {
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
}
/* =========================================
   MOBILE FOOTER BOTTOM SPACING
========================================= */

@media (max-width: 768px) {

    .frontend-footer {
        margin-bottom: 0 !important;
        padding-bottom: 0 !important;
    }

    .sf-bottom {
        margin: 0 !important;
        padding: 14px 0 !important;
    }

    .sf-bottom-inner {
        width: calc(100% - 32px) !important;
        margin: 0 auto !important;
        padding: 0 !important;
        gap: 12px !important;
    }

    .sf-bottom p {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        visibility: visible !important;
        opacity: 1 !important;
        color: #8b9eb9 !important;
        font-size: 12px !important;
        text-align: center !important;
    }

    .sf-pay {
        margin: 0 !important;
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
                    <li>
    <a
        href="<?php echo $footerLoggedIn
            ? $footer_base . '/my-orders.php'
            : htmlspecialchars($footerLoginUrl . '?redirect=my-orders.php', ENT_QUOTES, 'UTF-8'); ?>"
        <?php if (!$footerLoggedIn): ?>
            data-auth-popup="login"
            data-auth-redirect="my-orders.php"
        <?php endif; ?>
    >
        Order History
    </a>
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
