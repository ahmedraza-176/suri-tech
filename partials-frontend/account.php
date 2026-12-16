    <?php

session_start();

require_once "config/connection.php";

// Login required
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| GET USER
|--------------------------------------------------------------------------
*/

$userQuery = "
    SELECT id, full_name, email, phone, address, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
";

$userStmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);


// User not found
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| ORDER COUNT
|--------------------------------------------------------------------------
*/

$orderCount = 0;

$orderQuery = "
    SELECT COUNT(*) AS total_orders
    FROM orders
    WHERE user_id = ?
";

$orderStmt = mysqli_prepare($conn, $orderQuery);
mysqli_stmt_bind_param($orderStmt, "i", $user_id);
mysqli_stmt_execute($orderStmt);

$orderResult = mysqli_stmt_get_result($orderStmt);
$orderData = mysqli_fetch_assoc($orderResult);

$orderCount = (int) ($orderData['total_orders'] ?? 0);

mysqli_stmt_close($orderStmt);


/*
|--------------------------------------------------------------------------
| WISHLIST COUNT
|--------------------------------------------------------------------------
*/

$wishlistCount = 0;

$wishlistQuery = "
    SELECT COUNT(*) AS total_wishlist
    FROM wishlist
    WHERE user_id = ?
";

$wishlistStmt = mysqli_prepare($conn, $wishlistQuery);
mysqli_stmt_bind_param($wishlistStmt, "i", $user_id);
mysqli_stmt_execute($wishlistStmt);

$wishlistResult = mysqli_stmt_get_result($wishlistStmt);
$wishlistData = mysqli_fetch_assoc($wishlistResult);

$wishlistCount = (int) ($wishlistData['total_wishlist'] ?? 0);

mysqli_stmt_close($wishlistStmt);


/*
|--------------------------------------------------------------------------
| CART COUNT
|--------------------------------------------------------------------------
*/

$cartCount = 0;

$cartQuery = "
    SELECT COALESCE(SUM(quantity), 0) AS total_items
    FROM cart
    WHERE user_id = ?
";

$cartStmt = mysqli_prepare($conn, $cartQuery);
mysqli_stmt_bind_param($cartStmt, "i", $user_id);
mysqli_stmt_execute($cartStmt);

$cartResult = mysqli_stmt_get_result($cartStmt);
$cartData = mysqli_fetch_assoc($cartResult);

$cartCount = (int) ($cartData['total_items'] ?? 0);

mysqli_stmt_close($cartStmt);


/*
|--------------------------------------------------------------------------
| RECENT ORDERS
|--------------------------------------------------------------------------
*/

$recentOrders = [];

$recentOrderQuery = "
    SELECT
        id,
        order_number,
        total_amount,
        payment_method,
        payment_status,
        order_status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 5
";

$recentOrderStmt = mysqli_prepare($conn, $recentOrderQuery);
mysqli_stmt_bind_param($recentOrderStmt, "i", $user_id);
mysqli_stmt_execute($recentOrderStmt);

$recentOrderResult = mysqli_stmt_get_result($recentOrderStmt);

while ($row = mysqli_fetch_assoc($recentOrderResult)) {
    $recentOrders[] = $row;
}

mysqli_stmt_close($recentOrderStmt);


/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function orderStatusClass($status)
{
    switch ($status) {

        case 'delivered':
            return 'bg-green-100 text-green-700';

        case 'shipped':
            return 'bg-blue-100 text-blue-700';

        case 'processing':
            return 'bg-yellow-100 text-yellow-700';

        case 'confirmed':
            return 'bg-indigo-100 text-indigo-700';

        case 'cancelled':
            return 'bg-red-100 text-red-700';

        default:
            return 'bg-gray-100 text-gray-700';
    }
}


function paymentStatusClass($status)
{
    switch ($status) {

        case 'paid':
            return 'bg-green-100 text-green-700';

        case 'failed':
            return 'bg-red-100 text-red-700';

        case 'refunded':
            return 'bg-purple-100 text-purple-700';

        default:
            return 'bg-yellow-100 text-yellow-700';
    }
}

?>
<!-- 
<?php include "partials-frontend/partials/header.php"; ?> -->


<main class="bg-gray-50 min-h-screen">


    <!-- Page Header -->

    <section class="bg-white border-b border-gray-200">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <h1 class="text-3xl font-bold text-gray-900">
                My Account
            </h1>

            <p class="text-gray-500 mt-2">
                Manage your account, orders and personal information.
            </p>

        </div>

    </section>


    <!-- Account Content -->

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">


            <!-- SIDEBAR -->

            <aside>

                <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">


                    <!-- Profile -->

                    <div class="p-6 border-b border-gray-200">

                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">

                            <span class="text-2xl font-bold text-green-600">

                                <?php
                                echo strtoupper(
                                    substr($user['full_name'], 0, 1)
                                );
                                ?>

                            </span>

                        </div>


                        <h2 class="font-bold text-gray-900 text-lg">

                            <?php echo htmlspecialchars($user['full_name']); ?>

                        </h2>


                        <p class="text-sm text-gray-500 mt-1 break-all">

                            <?php echo htmlspecialchars($user['email']); ?>

                        </p>

                    </div>


                    <!-- Navigation -->

                    <nav class="p-3">


                        <a href="account.php"
                           class="flex items-center gap-3 px-4 py-3 rounded-lg bg-green-50 text-green-700 font-medium">

                            <svg class="w-5 h-5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M3 12l9-9 9 9M5 10v10h14V10"/>

                            </svg>

                            Dashboard

                        </a>


                        <a href="orders.php"
                           class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-50 transition mt-1">

                            <span class="flex items-center gap-3">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 5H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2h-4M9 5a3 3 0 006 0M9 5h6"/>

                                </svg>

                                My Orders

                            </span>


                            <span class="text-xs bg-gray-100 px-2 py-1 rounded-full">

                                <?php echo $orderCount; ?>

                            </span>

                        </a>


                        <a href="wishlist.php"
                           class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-50 transition mt-1">

                            <span class="flex items-center gap-3">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M20.8 8.8c0 5.5-8.8 10.2-8.8 10.2S3.2 14.3 3.2 8.8A4.8 4.8 0 018 4a5 5 0 014 2.2A5 5 0 0116 4a4.8 4.8 0 014.8 4.8z"/>

                                </svg>

                                Wishlist

                            </span>


                            <span class="text-xs bg-gray-100 px-2 py-1 rounded-full">

                                <?php echo $wishlistCount; ?>

                            </span>

                        </a>


                        <a href="cart.php"
                           class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-50 transition mt-1">

                            <span class="flex items-center gap-3">

                                <svg class="w-5 h-5"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9h14l-2-9M10 21h4"/>

                                </svg>

                                Shopping Cart

                            </span>


                            <span class="text-xs bg-gray-100 px-2 py-1 rounded-full">

                                <?php echo $cartCount; ?>

                            </span>

                        </a>


                        <div class="border-t border-gray-100 my-3"></div>


                        <a href="logout.php"
                           class="flex items-center gap-3 px-4 py-3 rounded-lg text-red-600 hover:bg-red-50 transition">

                            <svg class="w-5 h-5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1"/>

                            </svg>

                            Logout

                        </a>

                    </nav>

                </div>

            </aside>


            <!-- MAIN -->

            <div class="lg:col-span-3 space-y-8">


                <!-- Welcome -->

                <div class="bg-green-600 rounded-2xl p-6 sm:p-8 text-white">

                    <p class="text-green-100 text-sm">
                        Welcome back
                    </p>

                    <h2 class="text-2xl sm:text-3xl font-bold mt-1">

                        <?php echo htmlspecialchars($user['full_name']); ?>

                    </h2>

                    <p class="text-green-100 mt-2">
                        Manage your orders and account information from here.
                    </p>

                </div>


                <!-- Stats -->

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">


                    <div class="bg-white border border-gray-200 rounded-2xl p-6">

                        <div class="w-11 h-11 bg-green-100 rounded-lg flex items-center justify-center mb-4">

                            <svg class="w-6 h-6 text-green-600"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2h-4M9 5a3 3 0 006 0M9 5h6"/>

                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Total Orders
                        </p>

                        <p class="text-2xl font-bold text-gray-900 mt-1">

                            <?php echo $orderCount; ?>

                        </p>

                    </div>


                    <div class="bg-white border border-gray-200 rounded-2xl p-6">

                        <div class="w-11 h-11 bg-pink-100 rounded-lg flex items-center justify-center mb-4">

                            <svg class="w-6 h-6 text-pink-600"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M20.8 8.8c0 5.5-8.8 10.2-8.8 10.2S3.2 14.3 3.2 8.8A4.8 4.8 0 018 4a5 5 0 014 2.2A5 5 0 0116 4a4.8 4.8 0 014.8 4.8z"/>

                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Wishlist
                        </p>

                        <p class="text-2xl font-bold text-gray-900 mt-1">

                            <?php echo $wishlistCount; ?>

                        </p>

                    </div>


                    <div class="bg-white border border-gray-200 rounded-2xl p-6">

                        <div class="w-11 h-11 bg-blue-100 rounded-lg flex items-center justify-center mb-4">

                            <svg class="w-6 h-6 text-blue-600"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9h14l-2-9M10 21h4"/>

                            </svg>

                        </div>

                        <p class="text-sm text-gray-500">
                            Cart Items
                        </p>

                        <p class="text-2xl font-bold text-gray-900 mt-1">

                            <?php echo $cartCount; ?>

                        </p>

                    </div>

                </div>


                <!-- Personal Information -->

                <div class="bg-white border border-gray-200 rounded-2xl">

                    <div class="p-6 border-b border-gray-200">

                        <h2 class="text-xl font-bold text-gray-900">
                            Personal Information
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            Your account information.
                        </p>

                    </div>


                    <div class="p-6">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">


                            <div>

                                <p class="text-sm text-gray-500">
                                    Full Name
                                </p>

                                <p class="font-medium text-gray-900 mt-1">

                                    <?php echo htmlspecialchars($user['full_name']); ?>

                                </p>

                            </div>


                            <div>

                                <p class="text-sm text-gray-500">
                                    Email
                                </p>

                                <p class="font-medium text-gray-900 mt-1 break-all">

                                    <?php echo htmlspecialchars($user['email']); ?>

                                </p>

                            </div>


                            <div>

                                <p class="text-sm text-gray-500">
                                    Phone
                                </p>

                                <p class="font-medium text-gray-900 mt-1">

                                    <?php
                                    echo !empty($user['phone'])
                                        ? htmlspecialchars($user['phone'])
                                        : 'Not added';
                                    ?>

                                </p>

                            </div>


                            <div>

                                <p class="text-sm text-gray-500">
                                    Address
                                </p>

                                <p class="font-medium text-gray-900 mt-1">

                                    <?php
                                    echo !empty($user['address'])
                                        ? htmlspecialchars($user['address'])
                                        : 'Not added';
                                    ?>

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Recent Orders -->

                <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">

                    <div class="p-6 border-b border-gray-200 flex items-center justify-between">

                        <div>

                            <h2 class="text-xl font-bold text-gray-900">
                                Recent Orders
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Your latest orders.
                            </p>

                        </div>


                        <?php if ($orderCount > 0): ?>

                            <a href="orders.php"
                               class="text-sm font-medium text-green-600 hover:text-green-700">

                                View All

                            </a>

                        <?php endif; ?>

                    </div>


                    <?php if (empty($recentOrders)): ?>

                        <div class="p-10 text-center">

                            <div class="w-14 h-14 mx-auto bg-gray-100 rounded-full flex items-center justify-center">

                                <svg class="w-7 h-7 text-gray-400"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 5H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2h-4M9 5a3 3 0 006 0M9 5h6"/>

                                </svg>

                            </div>

                            <h3 class="font-semibold text-gray-900 mt-4">
                                No orders yet
                            </h3>

                            <p class="text-sm text-gray-500 mt-1">
                                Your orders will appear here.
                            </p>

                            <a href="products.php"
                               class="inline-block mt-5 px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium">

                                Start Shopping

                            </a>

                        </div>

                    <?php else: ?>

                        <div class="overflow-x-auto">

                            <table class="w-full min-w-[700px]">

                                <thead class="bg-gray-50">

                                    <tr>

                                        <th class="text-left px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                                            Order
                                        </th>

                                        <th class="text-left px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                                            Date
                                        </th>

                                        <th class="text-left px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                                            Total
                                        </th>

                                        <th class="text-left px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                                            Payment
                                        </th>

                                        <th class="text-left px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                                            Status
                                        </th>

                                    </tr>

                                </thead>


                                <tbody class="divide-y divide-gray-100">

                                    <?php foreach ($recentOrders as $order): ?>

                                        <tr class="hover:bg-gray-50">


                                            <td class="px-6 py-4">

                                                <span class="font-semibold text-gray-900">

                                                    #<?php echo htmlspecialchars($order['order_number']); ?>

                                                </span>

                                            </td>


                                            <td class="px-6 py-4 text-sm text-gray-600">

                                                <?php
                                                echo date(
                                                    "d M Y",
                                                    strtotime($order['created_at'])
                                                );
                                                ?>

                                            </td>


                                            <td class="px-6 py-4 font-semibold text-gray-900">

                                                Rs.
                                                <?php echo number_format($order['total_amount'], 2); ?>

                                            </td>


                                            <td class="px-6 py-4">

                                                <span class="text-xs font-medium px-2.5 py-1 rounded-full <?php echo paymentStatusClass($order['payment_status']); ?>">

                                                    <?php echo ucfirst($order['payment_status']); ?>

                                                </span>

                                            </td>


                                            <td class="px-6 py-4">

                                                <span class="text-xs font-medium px-2.5 py-1 rounded-full <?php echo orderStatusClass($order['order_status']); ?>">

                                                    <?php echo ucfirst($order['order_status']); ?>

                                                </span>

                                            </td>


                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>

</main>


<?php include "partials-frontend/partials/footer.php"; ?>