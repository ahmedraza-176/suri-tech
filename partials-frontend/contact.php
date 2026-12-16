<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/../config/connection.php";
require_once __DIR__ . "/../includes/contact-phone.php";
require_once __DIR__ . "/../includes/store-contacts.php";

$storeBase = $storeBase ?? '';

$message = "";
$message_type = "";

$countryCodeOptions = [
    '+92' => 'Pakistan (+92)',
    '+1' => 'United States / Canada (+1)',
    '+44' => 'United Kingdom (+44)',
    '+971' => 'United Arab Emirates (+971)',
    '+966' => 'Saudi Arabia (+966)',
    '+91' => 'India (+91)',
    '+974' => 'Qatar (+974)',
    '+968' => 'Oman (+968)',
    '+973' => 'Bahrain (+973)',
    '+965' => 'Kuwait (+965)',
    '+61' => 'Australia (+61)',
    '+90' => 'Turkey (+90)',
    '+86' => 'China (+86)',
];
$countryCode = '+92';

$contactUser = null;

if (!empty($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    $userStmt = mysqli_prepare(
        $conn,
        "SELECT full_name, email, phone
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    if (!$userStmt) {
        error_log("Contact customer query prepare failed: " . mysqli_error($conn));
        $message = "We couldn't load your saved contact details. Please enter them manually.";
        $message_type = "error";
    } else {
        mysqli_stmt_bind_param($userStmt, "i", $userId);

        if (!mysqli_stmt_execute($userStmt)) {
            error_log("Contact customer query failed: " . mysqli_stmt_error($userStmt));
            $message = "We couldn't load your saved contact details. Please enter them manually.";
            $message_type = "error";
        } else {
            $userResult = mysqli_stmt_get_result($userStmt);
            if ($userResult) {
                $contactUser = mysqli_fetch_assoc($userResult) ?: null;
                if (!$contactUser) {
                    $message = "We couldn't load your saved contact details. Please enter them manually.";
                    $message_type = "error";
                }
            } else {
                error_log("Contact customer query result could not be read: " . mysqli_stmt_error($userStmt));
                $message = "We couldn't load your saved contact details. Please enter them manually.";
                $message_type = "error";
            }
        }

        mysqli_stmt_close($userStmt);
    }
}

$name = $contactUser['full_name'] ?? "";
$email = $contactUser['email'] ?? "";
$phone = $contactUser['phone'] ?? "";

if (strpos($phone, '+') === 0) {
    $savedPhoneDigits = preg_replace('/\D+/', '', $phone);

    foreach ($countryCodeOptions as $code => $label) {
        $codeDigits = substr($code, 1);
        if (strpos($savedPhoneDigits, $codeDigits) === 0) {
            $countryCode = $code;
            $phone = substr($savedPhoneDigits, strlen($codeDigits));
            if ($countryCode === '+92' && strpos($phone, '0') !== 0) {
                $phone = '0' . $phone;
            }
            break;
        }
    }
}

$subject = "";
$user_message = "";

/*
|--------------------------------------------------------------------------
| FORM SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $countryCode = trim((string) ($_POST["country_code"] ?? '+92'));
    $subject = trim($_POST["subject"] ?? "");
    $user_message = trim($_POST["message"] ?? "");
    $phoneForDatabase = "";

    if ($name === "" || $user_message === "") {

        $message = "Please enter your name and message.";
        $message_type = "error";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (!array_key_exists($countryCode, $countryCodeOptions)) {

        $message = "Please select a valid country calling code.";
        $message_type = "error";

    } else {

        $phoneForDatabase = normalizeContactPhoneNumber(
            $phone,
            $countryCode,
            array_keys($countryCodeOptions)
        );

        if ($phoneForDatabase === null) {
            $message = "Please enter a valid phone number for the selected country.";
            $message_type = "error";
        } else {
        $stmt = null;

        try {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO contact_messages
                (name, email, phone, subject, message)
                VALUES (?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                throw new mysqli_sql_exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $name,
                $email,
                $phoneForDatabase,
                $subject,
                $user_message
            );

            if (mysqli_stmt_execute($stmt)) {

                $message = "Your message has been sent successfully. We will contact you soon.";
                $message_type = "success";

                $name = "";
                $email = "";
                $phone = "";
                $countryCode = '+92';
                $subject = "";
                $user_message = "";

            } else {

                error_log("Contact message insert failed: " . mysqli_stmt_error($stmt));

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }

        } catch (mysqli_sql_exception $exception) {

            error_log("Contact message insert failed: " . $exception->getMessage());

            $message = "Unable to send your message right now. Please try again later.";
            $message_type = "error";

        } finally {

            if ($stmt instanceof mysqli_stmt) {
                mysqli_stmt_close($stmt);
            }
        }
        }
    }
}

?>

<!-- Font Awesome Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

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

/* =====================================
   LAYOUT + CARDS
===================================== */

.sell-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 315px;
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
.info-card { position: sticky; top: 20px; padding: 25px; }

.form-heading {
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

/* =====================================
   FORM
===================================== */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.form-group { min-width: 0; }
.form-group.full { grid-column: 1 / -1; }

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #35445a;
    font-size: 12px;
    font-weight: 750;
}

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

.phone-fields {
    display: grid;
    grid-template-columns: minmax(120px, .9fr) minmax(0, 1.1fr);
    gap: 8px;
}

.phone-fields .form-control {
    min-width: 0;
}

.phone-field-help {
    display: block;
    margin-top: 6px;
    color: #64748b;
    font-size: 11px;
}

textarea.form-control { min-height: 140px; resize: vertical; }

.submit-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 52px;
    margin-top: 23px;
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

.submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(23,105,224,.28);
}

/* =====================================
   SIDE CARD
===================================== */

.info-card h3 { margin: 0 0 22px; font-size: 18px; font-weight: 800; }

.contact-intro {
    margin: -12px 0 20px;
    color: #64748b;
    font-size: 12px;
    line-height: 1.6;
}

.step {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 21px;
}

.step-number {
    display: grid;
    place-items: center;
    flex: 0 0 33px;
    width: 33px;
    height: 33px;
    border-radius: 10px;
    background: #eaf2ff;
    color: #1769e0;
    font-size: 13px;
    font-weight: 800;
}

.step h4 { margin: 2px 0 5px; font-size: 13px; font-weight: 800; }
.step p { margin: 0; color: #738198; font-size: 12px; line-height: 1.7; }

.notice {
    padding: 14px;
    border: 1px solid #dce9fc;
    border-radius: 12px;
    background: #f2f7ff;
    color: #405b80;
    font-size: 12px;
    line-height: 1.8;
}

.notice strong { display: block; margin-bottom: 4px; color: #1769e0; font-size: 13px; }

.contact-people {
    display: grid;
    gap: 11px;
    margin: -7px 0 23px;
}

.contact-person {
    padding: 14px;
    border: 1px solid #e1e8f2;
    border-radius: 12px;
    background: #f8faff;
}

.contact-person-name {
    display: block;
    color: #1d2c43;
    font-size: 13px;
    font-weight: 800;
}

.contact-person-number {
    display: inline-block;
    margin-top: 4px;
    color: #50617a;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.contact-person-actions {
    display: flex;
    gap: 8px;
    margin-top: 11px;
}

.contact-person-actions a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 34px;
    padding: 0 11px;
    border: 1px solid #cfe0fb;
    border-radius: 8px;
    color: #1456bd;
    background: #fff;
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
}

.contact-person-actions a:hover {
    background: #eaf2ff;
}

/* =====================================
   ALERTS
===================================== */

.alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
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

/* =====================================
   ICON FIX (header icons ko affect nahi karega)
===================================== */

.contact-page i.fa-solid,
.contact-page i.fa-regular,
.contact-page i.fa-brands {
    display: inline-block !important;
    font-family: "Font Awesome 6 Free" !important;
    font-style: normal !important;
    font-weight: 900 !important;
    line-height: 1 !important;
    text-transform: none !important;
    letter-spacing: normal !important;
}

.contact-page i.fa-brands {
    font-family: "Font Awesome 6 Brands" !important;
    font-weight: 400 !important;
}

.contact-page .alert i { margin-top: 5px; }

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 850px) {
    .sell-layout { grid-template-columns: 1fr; }
    .info-card { position: static; order: 2; }
}

@media (max-width: 560px) {
    .sell-container { width: calc(100% - 22px); }
    .sell-hero { padding: 42px 0 35px; }
    .form-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: auto; }
    .info-card { padding: 20px; }
    .form-card { padding: 20px 16px; }
}

/* =====================================
   DARK MODE
===================================== */

body.store-dark-mode {
    background: #081426 !important;
    color: #e5edf8 !important;
}

body.store-dark-mode .sell-container { color: #e5edf8; }
body.store-dark-mode .sell-layout { background: transparent; }

body.store-dark-mode .form-card,
body.store-dark-mode .info-card {
    background: #10223b !important;
    border-color: #263b56 !important;
    color: #e5edf8 !important;
    box-shadow: 0 12px 38px rgba(0,0,0,.2);
}

body.store-dark-mode .form-heading h2,
body.store-dark-mode .info-card h3,
body.store-dark-mode .step h4 { color: #f1f5f9 !important; }

body.store-dark-mode .contact-intro { color: #a9b8cc; }

body.store-dark-mode .form-heading p,
body.store-dark-mode .step p { color: #a9b8cc !important; }

body.store-dark-mode .form-heading { border-color: #263b56 !important; }
body.store-dark-mode .form-group label { color: #dbeafe !important; }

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

body.store-dark-mode .step-number {
    background: #193b65 !important;
    color: #8fc0ff !important;
}

body.store-dark-mode .notice {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #c7dcf7 !important;
}

body.store-dark-mode .notice strong { color: #8fc0ff; }

body.store-dark-mode .contact-person {
    border-color: #344963;
    background: #0a192d;
}

body.store-dark-mode .contact-person-name {
    color: #f1f5f9;
}

body.store-dark-mode .contact-person-number {
    color: #c1cde0;
}

body.store-dark-mode .contact-person-actions a {
    border-color: #36567a;
    background: #142d4c;
    color: #a8ceff;
}

body.store-dark-mode .contact-person-actions a:hover {
    background: #1b3b62;
}

body.store-dark-mode .alert-error {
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


<?php include __DIR__ . "/partials/header.php"; ?>

<main class="contact-page">

    <!-- =====================================
         CONTACT HERO
    ====================================== -->

    <section class="sell-hero">
        <div class="sell-container">

            <span class="sell-badge">
                <i class="fa-solid fa-headset"></i>
                GET IN TOUCH
            </span>

            <h1 class="text-white">Contact Us</h1>

            <p>
                Have a question about our products, orders or services?
                Send us a message and our team will get back to you.
            </p>

        </div>
    </section>


    <!-- =====================================
         CONTACT SECTION
    ====================================== -->

    <div class="sell-container">

        <div class="sell-layout">


            <!-- =====================================
                 CONTACT FORM
            ====================================== -->

            <div class="form-card">

                <div class="form-heading">
                    <h2>
                        <i class="fa-solid fa-paper-plane" style="color:#1769e0; margin-right:8px;"></i>
                        Send Us a Message
                    </h2>
                    <p>Fill out the form below and we'll get back to you.</p>
                </div>


                <!-- SUCCESS / ERROR MESSAGE -->

                <?php if ($message !== ""): ?>

                    <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-error'; ?>">

                        <i class="<?php echo $message_type === 'success'
                            ? 'fa-solid fa-circle-check'
                            : 'fa-solid fa-circle-exclamation'; ?>"></i>

                        <span><?php echo htmlspecialchars($message); ?></span>

                    </div>

                <?php endif; ?>


                <form method="POST" action="contact.php">

                    <div class="form-grid">

                        <!-- NAME -->
                        <div class="form-group">
                            <label for="contactName">
                                <i class="fa-solid fa-user" style="color:#3b82f6; margin-right:4px;"></i>
                                Full Name
                            </label>
                            <input
                                type="text"
                                id="contactName"
                                name="name"
                                class="form-control"
                                value="<?php echo htmlspecialchars($name); ?>"
                                required
                                placeholder="Enter your name"
                            >
                        </div>

                        <!-- EMAIL -->
                        <div class="form-group">
                            <label for="contactEmail">
                                <i class="fa-solid fa-envelope" style="color:#3b82f6; margin-right:4px;"></i>
                                Email Address
                            </label>
                            <input
                                type="email"
                                id="contactEmail"
                                name="email"
                                class="form-control"
                                value="<?php echo htmlspecialchars($email); ?>"
                                placeholder="Enter your email"
                            >
                        </div>

                        <!-- PHONE -->
                        <div class="form-group">
                            <label for="contactCountryCode">
                                <i class="fa-solid fa-phone" style="color:#3b82f6; margin-right:4px;"></i>
                                Phone Number
                            </label>
                            <div class="phone-fields">
                                <select
                                    id="contactCountryCode"
                                    name="country_code"
                                    class="form-control"
                                    autocomplete="tel-country-code"
                                    aria-label="Country calling code"
                                >
                                    <?php foreach ($countryCodeOptions as $code => $label): ?>
                                        <option
                                            value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>"
                                            <?php echo $countryCode === $code ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input
                                    type="tel"
                                    id="contactPhone"
                                    name="phone"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="03XX XXXXXXX"
                                    autocomplete="tel-national"
                                    inputmode="tel"
                                    maxlength="24"
                                    aria-label="Phone number"
                                >
                            </div>
                            <small class="phone-field-help">Pakistan (+92) is selected by default. The country code is saved with the number.</small>
                        </div>

                        <!-- SUBJECT -->
                        <div class="form-group">
                            <label for="contactSubject">
                                <i class="fa-solid fa-tag" style="color:#3b82f6; margin-right:4px;"></i>
                                Subject
                            </label>
                            <input
                                type="text"
                                id="contactSubject"
                                name="subject"
                                class="form-control"
                                value="<?php echo htmlspecialchars($subject); ?>"
                                placeholder="Enter subject"
                            >
                        </div>

                        <!-- MESSAGE -->
                        <div class="form-group full">
                            <label for="contactMessage">
                                <i class="fa-solid fa-message" style="color:#3b82f6; margin-right:4px;"></i>
                                Message
                            </label>
                            <textarea
                                id="contactMessage"
                                name="message"
                                rows="6"
                                class="form-control"
                                required
                                placeholder="Write your message here..."
                            ><?php echo htmlspecialchars($user_message); ?></textarea>
                        </div>

                    </div>

                    <!-- SUBMIT BUTTON -->
                    <button type="submit" class="submit-btn">
                        <i class="fa-solid fa-paper-plane"></i>
                        Send Message
                    </button>

                </form>

            </div>


            <!-- =====================================
                 CONTACT INFORMATION
            ====================================== -->

            <aside class="info-card">

                <h3>How can we help?</h3>

                <p class="contact-intro">Choose either contact for a call or WhatsApp message.</p>
                <div class="contact-people" aria-label="Direct contact options">
                    <?php foreach ($storeContactOptions as $storeContact): ?>
                        <article class="contact-person">
                            <strong class="contact-person-name"><?php echo htmlspecialchars($storeContact['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <a class="contact-person-number" href="tel:<?php echo htmlspecialchars($storeContact['tel'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($storeContact['display'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <div class="contact-person-actions">
                                <a href="tel:<?php echo htmlspecialchars($storeContact['tel'], ENT_QUOTES, 'UTF-8'); ?>">Call</a>
                                <a href="https://wa.me/<?php echo htmlspecialchars($storeContact['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>?text=<?php
                                    echo rawurlencode('Hello ' . $storeContact['name'] . ', I need help with a product or order.');
                                ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="step">
                    <div class="step-number"><i class="fa-solid fa-envelope"></i></div>
                    <div>
                        <h4>Product questions</h4>
                        <p>Include the product name and what you would like to know.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number"><i class="fa-solid fa-phone"></i></div>
                    <div>
                        <h4>Order assistance</h4>
                        <p>Add your order number so we can understand the request.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number"><i class="fa-solid fa-location-dot"></i></div>
                    <div>
                        <h4>Other questions</h4>
                        <p>Use the form for feedback or anything else about the store.</p>
                    </div>
                </div>

                <div class="notice">
                    <strong><i class="fa-solid fa-headset"></i> A useful reply starts here</strong>
                    Add an email address or phone number in your message details if you would like a follow-up.
                </div>

            </aside>

        </div>

    </div>

</main>


<?php include __DIR__ . "/partials/footer.php"; ?>