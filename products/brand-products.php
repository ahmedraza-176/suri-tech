<?php

session_start();

require_once "../config/connection.php";
require_once __DIR__ . "/../partials-frontend/partials/product-rating.php";

$brand_id = (int) ($_GET['brand'] ?? 0);

if ($brand_id <= 0) {
    exit;
}


/*
|--------------------------------------------------------------------------
| FETCH BRAND NAME
|--------------------------------------------------------------------------
*/

$brand_stmt = mysqli_prepare(
    $conn,
    "SELECT id, name
     FROM brands
     WHERE id = ?
       AND status = 'active'
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $brand_stmt,
    "i",
    $brand_id
);

mysqli_stmt_execute($brand_stmt);

$brand_result = mysqli_stmt_get_result($brand_stmt);

$brand = mysqli_fetch_assoc($brand_result);

mysqli_stmt_close($brand_stmt);


if (!$brand) {
    exit;
}


/*
|--------------------------------------------------------------------------
| FETCH BRAND PRODUCTS
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id,
        p.name,
        p.slug,
        p.price,
        p.sale_price,
        p.stock,
        p.status,
        p.condition_type,
        p.warranty,

        c.name AS category_name,

        b.name AS brand_name,

        pi.image,

        COALESCE(review_stats.average_rating, 0) AS average_rating,
        COALESCE(review_stats.review_count, 0) AS review_count

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN brands b
        ON p.brand_id = b.id

    LEFT JOIN (
        SELECT
            product_id,
            AVG(rating) AS average_rating,
            COUNT(*) AS review_count
        FROM reviews
        WHERE status = 'approved'
        GROUP BY product_id
    ) review_stats
        ON review_stats.product_id = p.id

    LEFT JOIN product_images pi
        ON p.id = pi.product_id
        AND pi.is_primary = 1

    WHERE p.brand_id = ?

      AND p.status IN ('available', 'out_of_stock')

    ORDER BY p.id DESC

    LIMIT 8
";


$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $brand_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>


<div class="mb-8">

    <div class="flex items-end justify-between gap-4">

        <div>

            <p class="text-blue-600 text-sm font-semibold uppercase tracking-wide">
                Brand Collection
            </p>

            <h2 class="text-3xl font-bold text-slate-900 mt-2">

                <?php echo htmlspecialchars($brand['name']); ?>

            </h2>

            <p class="text-slate-500 mt-2">

                Showing products from
                <?php echo htmlspecialchars($brand['name']); ?>.

            </p>

        </div>


        <a
            href="<?php echo htmlspecialchars(
                rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\')
            ); ?>/products/index.php?brand=<?php echo (int) $brand['id']; ?>"
            class="hidden sm:block text-blue-600 hover:text-blue-700 font-semibold"
        >

            View All →

        </a>

    </div>

</div>


<?php if ($result && mysqli_num_rows($result) > 0): ?>


    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">


        <?php while ($product = mysqli_fetch_assoc($result)): ?>


            <?php

            $price = (float) $product['price'];

            $sale_price = !empty($product['sale_price'])
                ? (float) $product['sale_price']
                : 0;

            if ($sale_price >= $price) {
                $sale_price = 0;
            }

            $final_price = $sale_price > 0
                ? $sale_price
                : $price;

            $discount = 0;

            if ($sale_price > 0 && $price > $sale_price) {

                $discount = round(
                    (($price - $sale_price) / $price) * 100
                );

            }

            ?>


            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden hover:shadow-xl transition">


                <!-- IMAGE -->

                <a
                    href="products/detail.php?id=<?php echo (int) $product['id']; ?>"
                >

                    <div class="relative h-56 bg-slate-100 flex items-center justify-center">


                        <?php if (!empty($product['image'])): ?>

                            <img
                                src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                alt="<?php echo htmlspecialchars($product['name']); ?>"
                                class="w-full h-full object-contain p-5"
                            >

                        <?php else: ?>

                            <span class="text-5xl">
                                📦
                            </span>

                        <?php endif; ?>


                        <?php if ($discount > 0): ?>

                            <span class="absolute top-3 left-3 px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full">

                                -<?php echo $discount; ?>%

                            </span>

                        <?php endif; ?>


                    </div>

                </a>


                <!-- CONTENT -->

                <div class="p-5">


                    <?php if (!empty($product['category_name'])): ?>

                        <p class="text-xs text-slate-500 mb-1">

                            <?php echo htmlspecialchars(
                                $product['category_name']
                            ); ?>

                        </p>

                    <?php endif; ?>


                    <a
                        href="products/detail.php?id=<?php echo (int) $product['id']; ?>"
                    >

                        <h3 class="font-bold text-slate-900 hover:text-blue-600 line-clamp-2">

                            <?php echo htmlspecialchars(
                                $product['name']
                            ); ?>

                        </h3>

                    </a>


                    <?php

                    renderProductCardRating(
                        $product['average_rating'],
                        $product['review_count']
                    );

                    ?>


                    <!-- PRICE -->

                    <div class="mt-3">

                        <span class="text-xl font-bold text-blue-600">

                            Rs. <?php echo number_format($final_price); ?>

                        </span>


                        <?php if ($sale_price > 0 && $sale_price < $price): ?>

                            <span class="ml-2 text-sm text-slate-400 line-through">

                                Rs. <?php echo number_format($price); ?>

                            </span>

                        <?php endif; ?>

                    </div>


                    <!-- STOCK -->

                    <div class="mt-3">

                        <?php if (
                            $product['status'] === 'available'
                            &&
                            (int) $product['stock'] > 0
                        ): ?>

                            <span class="text-xs font-semibold text-green-600">

                                ✓ In Stock

                            </span>

                        <?php else: ?>

                            <span class="text-xs font-semibold text-red-600">

                                Out of Stock

                            </span>

                        <?php endif; ?>

                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 flex gap-2">


                        <a
                            href="products/detail.php?id=<?php echo (int) $product['id']; ?>"
                            class="flex-1 text-center px-3 py-2.5 rounded-lg border border-slate-300 hover:border-blue-500 hover:text-blue-600 text-sm font-semibold transition"
                        >

                            Details

                        </a>


                        <?php if (
                            $product['status'] === 'available'
                            &&
                            (int) $product['stock'] > 0
                        ): ?>

                            <a
                                href="../cart/add.php?product_id=<?php echo (int) $product['id']; ?>"
                                class="flex-1 text-center px-3 py-2.5 rounded-lg bg-slate-900 hover:bg-blue-600 text-white text-sm font-semibold transition"
                            >

                                Add to Cart

                            </a>

                        <?php else: ?>

                            <span
                                class="flex-1 text-center px-3 py-2.5 rounded-lg bg-slate-200 text-slate-400 text-sm font-semibold"
                            >

                                Sold Out

                            </span>

                        <?php endif; ?>


                    </div>


                </div>


            </div>


        <?php endwhile; ?>


    </div>


<?php else: ?>


    <div class="bg-white border border-slate-200 rounded-2xl p-12 text-center">

        <div class="text-5xl mb-4">
            📦
        </div>

        <h3 class="text-lg font-bold text-slate-800">

            No <?php echo htmlspecialchars($brand['name']); ?> Products

        </h3>

        <p class="text-slate-500 mt-2">

            There are currently no products available for this brand.

        </p>

    </div>


<?php endif; ?>


<?php

mysqli_stmt_close($stmt);

?>