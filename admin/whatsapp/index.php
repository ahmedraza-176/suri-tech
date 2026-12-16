<?php
require_once __DIR__ . '/../auth/admin-guard.php';



require_once "../../config/connection.php";

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin_id = (int) $_SESSION['admin_id'];

$message = '';
$message_type = '';

/*
|--------------------------------------------------------------------------
| GET CURRENT ADMIN WHATSAPP NUMBER
|--------------------------------------------------------------------------
*/

$admin_phone = '';

$stmt = mysqli_prepare(
    $conn,
    "SELECT phone
     FROM users
     WHERE id = ?
     AND role = 'admin'
     AND status = 'active'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ($admin) {
    $admin_phone = $admin['phone'] ?? '';
}


/*
|--------------------------------------------------------------------------
| UPDATE WHATSAPP NUMBER
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone = trim($_POST['phone'] ?? '');

    if ($phone === '') {

        $message = "Please enter WhatsApp number.";
        $message_type = "error";

    } else {

        /*
        |--------------------------------------------------------------------------
        | CLEAN NUMBER FOR VALIDATION
        |--------------------------------------------------------------------------
        */

        $clean_phone = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($clean_phone) < 10) {

            $message = "Please enter a valid WhatsApp number.";
            $message_type = "error";

        } else {

            /*
            |--------------------------------------------------------------------------
            | UPDATE ADMIN PHONE
            |--------------------------------------------------------------------------
            */

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET phone = ?
                 WHERE id = ?
                 AND role = 'admin'"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $phone,
                $admin_id
            );

            if (mysqli_stmt_execute($stmt)) {

                $admin_phone = $phone;

                $message = "WhatsApp number updated successfully.";
                $message_type = "success";

            } else {

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}


/*
|--------------------------------------------------------------------------
| CONVERT NUMBER TO WHATSAPP FORMAT
|--------------------------------------------------------------------------
|
| Example:
| 03333479269
|       ↓
| 923333479269
|
|--------------------------------------------------------------------------
*/

$whatsapp_number = preg_replace('/[^0-9]/', '', $admin_phone);


/*
|--------------------------------------------------------------------------
| PAKISTAN NUMBER FORMAT
|--------------------------------------------------------------------------
*/

if (substr($whatsapp_number, 0, 1) === '0') {

    $whatsapp_number = '92' . substr($whatsapp_number, 1);

}


/*
|--------------------------------------------------------------------------
| HANDLE 0092 FORMAT
|--------------------------------------------------------------------------
*/

if (substr($whatsapp_number, 0, 4) === '0092') {

    $whatsapp_number = substr($whatsapp_number, 2);

}


/*
|--------------------------------------------------------------------------
| WHATSAPP MESSAGE
|--------------------------------------------------------------------------
*/

$whatsapp_message =
    "Assalam o Alaikum,\n\n" .
    "I am interested in your products.\n\n" .
    "Please provide more details.";


/*
|--------------------------------------------------------------------------
| WHATSAPP URL
|--------------------------------------------------------------------------
*/

$whatsapp_url = '';

if ($whatsapp_number !== '') {

    $whatsapp_url =
        "https://wa.me/" .
        $whatsapp_number .
        "?text=" .
        rawurlencode($whatsapp_message);

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>WhatsApp Settings | Admin</title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css?v=20261203"
    >

</head>


<body>


<?php require_once "../partials/menu.php"; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<main class="admin-main">

    <div class="page-content">


        <!-- =================================================
             PAGE HEADER
        ================================================== -->

        <div class="page-header">

            <div>

                <h1>
                    WhatsApp Settings
                </h1>

                <p>
                    Manage the WhatsApp number used by your online store.
                </p>

            </div>

        </div>


        <!-- =================================================
             ALERT MESSAGE
        ================================================== -->

        <?php if ($message !== ''): ?>

            <div
                class="alert <?php echo $message_type === 'success'
                    ? 'alert-success'
                    : 'alert-error'; ?>"
            >

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             WHATSAPP SETTINGS CARD
        ================================================== -->

        <div class="admin-card">


            <!-- =================================================
                 CARD HEADER
            ================================================== -->

            <div class="card-header">

                <div>

                    <h2>
                        WhatsApp Number
                    </h2>

                    <p>
                        This number will be used for customer WhatsApp inquiries.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 FORM
            ================================================== -->

            <form method="POST">


                <div class="form-section">


                    <div class="form-section-title">

                        <h2>
                            WhatsApp Contact
                        </h2>

                        <p>
                            Enter the WhatsApp number customers should contact.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- PHONE -->

                        <div class="form-group">

                            <label for="phone">

                                WhatsApp Number

                                <span>*</span>

                            </label>


                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                value="<?php echo htmlspecialchars($admin_phone); ?>"
                                placeholder="03333479269"
                                autocomplete="tel"
                                required
                            >


                            <small>
                                Example: 03333479269
                            </small>

                        </div>


                    </div>


                </div>


                <!-- =================================================
                     FORM ACTIONS
                ================================================== -->

                <div class="form-actions">

                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        Save WhatsApp Number

                    </button>

                </div>


            </form>


            <!-- =================================================
                 WHATSAPP PREVIEW
            ================================================== -->

            <?php if ($whatsapp_number !== ''): ?>


                <div class="form-section">


                    <div class="form-section-title">

                        <h2>
                            WhatsApp Preview
                        </h2>

                        <p>
                            Check the saved WhatsApp number and test the connection.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- SAVED NUMBER -->

                        <div class="form-group">

                            <label>
                                Saved Number
                            </label>

                            <input
                                type="text"
                                value="<?php echo htmlspecialchars($admin_phone); ?>"
                                readonly
                            >

                        </div>


                        <!-- INTERNATIONAL NUMBER -->

                        <div class="form-group">

                            <label>
                                WhatsApp Format
                            </label>

                            <input
                                type="text"
                                value="<?php echo htmlspecialchars($whatsapp_number); ?>"
                                readonly
                            >

                            <small>
                                International format used for the WhatsApp link.
                            </small>

                        </div>


                    </div>


                    <!-- TEST BUTTON -->

                    <div style="margin-top: 20px;">

                        <a
                            href="<?php echo htmlspecialchars(
                                $whatsapp_url,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-success"
                        >

                            Open WhatsApp

                        </a>

                    </div>


                </div>


            <?php else: ?>


                <!-- =================================================
                     NO NUMBER
                ================================================== -->

                <div class="admin-empty">

                    <div class="admin-empty-icon">
                        💬
                    </div>

                    <h3>
                        WhatsApp Number Not Set
                    </h3>

                    <p>
                        Add your WhatsApp number above to enable WhatsApp contact.
                    </p>

                </div>


            <?php endif; ?>


        </div>


    </div>

</main>


</body>

</html>