
<?php
/*
|--------------------------------------------------------------------------
| ABOUT PAGE CONTENT - SURI'S TECH
|--------------------------------------------------------------------------
| File: partials-frontend/about.php
| Header and footer are included by root about.php.
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>

<style>
/* =====================================
   ABOUT PAGE BASE
===================================== */
body > main.about-page {
    margin: 0 !important;
    padding: 0 !important;
    top: 0 !important;
}
.about-page,
.about-page * {
    box-sizing: border-box;
}

body > main.about-page {
    display: block !important;
    position: relative !important;
    top: 0 !important;

    width: 100% !important;
    max-width: 100% !important;

    margin: 0 !important;
    padding: 0 !important;

    transform: none !important;
    overflow-x: clip;

    background: #f4f7fb;
    color: #17243a;
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
}

.about-page a {
    text-decoration: none;
    touch-action: manipulation;
}

/* =====================================
   CONTAINER
===================================== */

.about-page .sell-container {
    width: min(1160px, calc(100% - 32px));
    margin-left: auto;
    margin-right: auto;
}

/* =====================================
   HERO SECTION
===================================== */

body > main.about-page > .sell-hero {
    position: relative !important;
    display: block !important;

    width: 100% !important;

    margin: 0 !important;
    padding: 30px 0 46px !important;

    transform: none !important;
    overflow: hidden;

    background:
        radial-gradient(
            circle at 85% 15%,
            rgba(78,155,255,.25),
            transparent 300px
        ),
        linear-gradient(120deg, #071a35, #0d3b7a);

    color: #fff;
}

.about-page .sell-hero::after {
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

    pointer-events: none;
}

/* Hero container */

body > main.about-page > .sell-hero > .sell-container {
    position: relative !important;
    display: block !important;

    margin: 0 auto !important;
    padding: 0 !important;
}

/* Badge */

.about-page .sell-badge {
    position: relative !important;
    top: auto !important;
    left: auto !important;
    z-index: 1;

    display: inline-flex !important;
    align-items: center;
    gap: 8px;

    margin: 0 !important;
    padding: 8px 12px;

    transform: none !important;
    vertical-align: top;

    border: 1px solid rgba(255,255,255,.22);
    border-radius: 999px;

    background: rgba(255,255,255,.07);
    color: #c8e1ff;

    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
}

/* Hero heading */

.about-page .sell-hero h1 {
    position: relative;
    z-index: 1;

    margin: 20px 0 12px !important;

    color: #fff;
    font-size: clamp(32px, 5vw, 53px);
    line-height: 1.08;
    font-weight: 800;
    letter-spacing: -.055em;
}

/* Hero paragraph */

.about-page .sell-hero p {
    position: relative;
    z-index: 1;

    max-width: 680px;
    margin: 0;

    color: #d6e4f6;
    font-size: 15px;
    line-height: 1.85;
}

/* Hero button */

.about-page .about-hero-btn {
    position: relative;
    z-index: 1;

    display: inline-flex;
    align-items: center;
    gap: 8px;

    margin-top: 24px;
    padding: 12px 22px;

    border-radius: 11px;

    background: linear-gradient(120deg, #287df0, #1456bd);
    color: #fff;

    font-size: 14px;
    font-weight: 800;

    box-shadow: 0 8px 18px rgba(23,105,224,.3);
    transition: transform .2s, box-shadow .2s;
}

.about-page .about-hero-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(23,105,224,.4);
}

/* =====================================
   CONTENT LAYOUT
===================================== */

.about-page .sell-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 315px;

    align-items: start;
    gap: 25px;

    margin: 0;
    padding: 32px 0 65px;
}

/* Cards */

.about-page .form-card,
.about-page .info-card {
    background: #fff;
    border: 1px solid #e1e8f2;
    border-radius: 20px;
    box-shadow: 0 12px 38px rgba(22,48,86,.055);
}

.about-page .form-card {
    padding: clamp(20px, 3vw, 34px);
}

.about-page .info-card {
    position: sticky;
    top: 20px;
    padding: 25px;
}

/* =====================================
   FORM HEADING
===================================== */

.about-page .form-heading {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #edf1f7;
}

.about-page .form-heading h2 {
    margin: 0 0 8px;
    color: #17243a;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -.03em;
}

.about-page .form-heading p {
    margin: 0;
    color: #738198;
    font-size: 13px;
    line-height: 1.7;
}

/* =====================================
   INFO CARD
===================================== */

.about-page .info-card h3 {
    margin: 0 0 22px;
    color: #17243a;
    font-size: 18px;
    font-weight: 800;
}

/* Steps */

.about-page .step {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 21px;
}

.about-page .step-number {
    display: grid;
    place-items: center;

    flex: 0 0 33px;
    width: 33px;
    height: 33px;

    border-radius: 10px;
    background: #eaf2ff;
    color: #1769e0;

    font-size: 12px;
    font-weight: 800;
}

.about-page .step h4 {
    margin: 2px 0 5px;
    color: #17243a;
    font-size: 13px;
    font-weight: 800;
}

.about-page .step p {
    margin: 0;
    color: #738198;
    font-size: 12px;
    line-height: 1.7;
}

/* Notice */

.about-page .notice {
    padding: 14px;
    border: 1px solid #dce9fc;
    border-radius: 12px;
    background: #f2f7ff;
    color: #405b80;
    font-size: 12px;
    line-height: 1.8;
}

/* =====================================
   ABOUT VALUES
===================================== */

.about-page .about-values {
    display: grid;
    gap: 14px;
}

.about-page .about-value {
    display: flex;
    align-items: flex-start;
    gap: 14px;

    padding: 16px;

    border: 1px solid #e1e8f2;
    border-radius: 14px;

    background: #f8fbff;
    transition: transform .2s, box-shadow .2s;
}

.about-page .about-value:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px rgba(22,48,86,.08);
}

.about-page .about-value h3 {
    margin: 2px 0 6px;
    color: #17243a;
    font-size: 15px;
    font-weight: 800;
}

.about-page .about-value p {
    margin: 0;
    color: #738198;
    font-size: 13px;
    line-height: 1.75;
}

/* =====================================
   ABOUT LINKS
===================================== */

.about-page .about-links {
    display: grid;
    gap: 10px;
    margin-bottom: 20px;
}

.about-page .about-link {
    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 13px 15px;

    border: 1px solid #dce9fc;
    border-radius: 11px;

    background: #f2f7ff;
    color: #1769e0;

    font-size: 13px;
    font-weight: 800;

    transition: background .2s, transform .2s;
}

.about-page .about-link:hover {
    background: #e4efff;
    transform: translateX(3px);
}

/* =====================================
   ABOUT LOGO
===================================== */

.about-page .about-logo-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;

    padding: 18px;
    margin-bottom: 20px;

    border: 1px solid #e1e8f2;
    border-radius: 14px;

    background: #fff;
    text-align: center;
}

.about-page .about-logo-box img {
    display: block;
    max-width: 100%;
    max-height: 90px;
    object-fit: contain;
}

.about-page .about-logo-box span {
    color: #738198;
    font-size: 12px;
    font-weight: 600;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 850px) {
    .about-page .sell-layout {
        grid-template-columns: 1fr;
    }

    .about-page .info-card {
        position: static;
        order: 2;
    }
}

@media (max-width: 640px) {
    .about-page .sell-container {
        width: calc(100% - 22px);
    }

    .about-page .sell-hero {
        padding: 30px 0 35px !important;
    }

    .about-page .sell-hero h1 {
        font-size: clamp(30px, 8vw, 40px);
    }

    .about-page .sell-layout {
        gap: 18px;
        padding: 24px 0 45px;
    }

    .about-page .info-card {
        padding: 20px;
    }

    .about-page .form-card {
        padding: 20px 16px;
    }
}

/* =====================================
   DARK MODE
===================================== */

body.store-dark-mode .about-page {
    background: #081426 !important;
    color: #e5edf8 !important;
}

body.store-dark-mode .about-page .form-card,
body.store-dark-mode .about-page .info-card {
    background: #10223b !important;
    border-color: #263b56 !important;
    color: #e5edf8 !important;
    box-shadow: 0 12px 38px rgba(0,0,0,.2);
}

body.store-dark-mode .about-page .form-heading h2,
body.store-dark-mode .about-page .info-card h3,
body.store-dark-mode .about-page .step h4,
body.store-dark-mode .about-page .about-value h3 {
    color: #f1f5f9 !important;
}

body.store-dark-mode .about-page .form-heading p,
body.store-dark-mode .about-page .step p,
body.store-dark-mode .about-page .about-value p,
body.store-dark-mode .about-page .about-logo-box span {
    color: #a9b8cc !important;
}

body.store-dark-mode .about-page .form-heading {
    border-color: #263b56 !important;
}

body.store-dark-mode .about-page .step-number {
    background: #193b65 !important;
    color: #8fc0ff !important;
}

body.store-dark-mode .about-page .about-value,
body.store-dark-mode .about-page .about-logo-box {
    background: #0a192d !important;
    border-color: #344963 !important;
}

body.store-dark-mode .about-page .about-link {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #8fc0ff !important;
}

body.store-dark-mode .about-page .about-link:hover {
    background: #193b65 !important;
}

body.store-dark-mode .about-page .notice {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #c7dcf7 !important;
}
/* TEMPORARY ABOUT GAP TEST */

body > main.about-page {

    margin-top: -20px !important;
}

body > main.about-page > .sell-hero {
    padding-top: 30px !important;
}
</style>

<!-- =====================================
     ABOUT PAGE HTML
===================================== -->

<main class="about-page">

    <section class="sell-hero">

        <div class="sell-container">

            <span class="sell-badge">
                ABOUT SURIS TECH
            </span>

            <h1>
                Good tech should feel easy to choose.
            </h1>

            <p>
                We bring laptops, desktops, and everyday tech essentials
                together in one place, with clear product details to help
                you find what fits your needs.
            </p>

            <a
                class="about-hero-btn"
                href="<?php echo htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/products/index.php"
            >
                Explore the store
                <span aria-hidden="true">&rarr;</span>
            </a>

        </div>

    </section>

    <div class="sell-container">

        <div class="sell-layout">

            <div class="form-card">

                <div class="form-heading">

                    <h2>
                        A more straightforward way to shop tech.
                    </h2>

                    <p>
                        Browse the range, compare the details, and choose
                        the product that works for you.
                    </p>

                </div>

                <div class="about-values">

                    <article class="about-value">
                        <div class="step-number">01</div>
                        <div>
                            <h3>Useful choice</h3>
                            <p>
                                Explore laptops, desktops, and accessories
                                for work, study, and everyday setups.
                            </p>
                        </div>
                    </article>

                    <article class="about-value">
                        <div class="step-number">02</div>
                        <div>
                            <h3>Clear details</h3>
                            <p>
                                Product pages bring together pricing,
                                availability, condition, and warranty
                                details when provided.
                            </p>
                        </div>
                    </article>

                    <article class="about-value">
                        <div class="step-number">03</div>
                        <div>
                            <h3>Simple next steps</h3>
                            <p>
                                Save products to your wishlist, add
                                available items to your cart, and
                                continue to checkout.
                            </p>
                        </div>
                    </article>

                </div>

            </div>

            <aside class="info-card">

                <div class="about-logo-box">

                    <img
                        src="<?php echo htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/images/suristechlogo-Photoroom.png"
                        alt="Suris Tech logo"
                    >

                    <span>
                        Technology for your day.
                    </span>

                </div>

                <h3>Find your next upgrade</h3>

                <div class="about-links">

                    <a
                        class="about-link"
                        href="<?php echo htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/products/index.php?q=Laptop"
                    >
                        Laptops
                        <span aria-hidden="true">&nearr;</span>
                    </a>

                    <a
                        class="about-link"
                        href="<?php echo htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/products/index.php?q=Desktop"
                    >
                        Desktops
                        <span aria-hidden="true">&nearr;</span>
                    </a>

                    <a
                        class="about-link"
                        href="<?php echo htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8'); ?>/products/index.php?q=Accessory"
                    >
                        Accessories
                        <span aria-hidden="true">&nearr;</span>
                    </a>

                </div>

                <div class="notice">
                    Start with what you need.
                </div>

            </aside>

        </div>

    </div>

</main>
