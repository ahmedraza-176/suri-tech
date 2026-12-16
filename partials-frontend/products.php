<?php

session_start();

require_once "config/connection.php";


/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$sort = $_GET['sort'] ?? 'latest';


/*
|--------------------------------------------------------------------------
| SORTING
|--------------------------------------------------------------------------
*/

$orderBy = "p.created_at DESC";

switch ($sort) {

    case 'price_low':
        $orderBy = "COALESCE(NULLIF(p.sale_price, 0), p.price) ASC";
        break;

    case 'price_high':
        $orderBy = "COALESCE(NULLIF(p.sale_price, 0), p.price) DESC";
        break;

    case 'name_az':
        $orderBy = "p.name ASC";
        break;

    case 'name_za':
        $orderBy = "p.name DESC";
        break;

    default:
        $orderBy = "p.created_at DESC";
        break;
}


/*
|--------------------------------------------------------------------------
| WHERE CONDITIONS
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];
$types = "";

$where[] = "p.status = 'available'";


/*
| Search
*/

if ($search !== '') {

    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}


/*
| Category
*/

if ($category_id > 0) {

    $where[] = "p.category_id = ?";

    $params[] = $category_id;

    $types .= "i";
}


/*
| Minimum Price
*/

if ($min_price !== '' && is_numeric($min_price)) {

    $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) >= ?";

    $params[] = (float)$min_price;

    $types .= "d";
}


/*
| Maximum Price
*/

if ($max_price !== '' && is_numeric($max_price)) {

    $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) <= ?";

    $params[] = (float)$max_price;

    $types .= "d";
}


$whereSQL = implode(" AND ", $where);


/*
|--------------------------------------------------------------------------
| PRODUCT QUERY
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
        p.condition_type,
        p.warranty,
        p.featured,
        c.name AS category_name,
        b.name AS brand_name,

        (
            SELECT pi.image
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.id ASC
            LIMIT 1
        ) AS product_image

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN brands b
        ON p.brand_id = b.id

    WHERE $whereSQL

    ORDER BY $orderBy
";


$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$products = [];

while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

mysqli_stmt_close($stmt);


/*
|--------------------------------------------------------------------------
| CATEGORIES
|--------------------------------------------------------------------------
*/

$categories = [];

$categoryQuery = "
    SELECT id, name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
";

$categoryResult = mysqli_query($conn, $categoryQuery);

if ($categoryResult) {

    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categories[] = $row;
    }
}


/*
|--------------------------------------------------------------------------
| PRODUCT COUNT
|--------------------------------------------------------------------------
*/

$productCount = count($products);

?>

<?php include "partials-frontend/partials/header.php"; ?>


<main class="bg-gray-50 min-h-screen">


    <!-- PAGE HEADER -->

    <section class="bg-white border-b border-gray-200">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                <div>

                    <h1 class="text-3xl font-bold text-gray-900">
                        All Products
                    </h1>

                    <p class="text-gray-500 mt-2">
                        Browse our latest products and find what you need.
                    </p>

                </div>


                <div class="text-sm text-gray-500">

                    <?php echo $productCount; ?>

                    <?php echo $productCount == 1 ? 'Product' : 'Products'; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- PRODUCTS SECTION -->

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">


            <!-- FILTER SIDEBAR -->

            <aside class="lg:col-span-1">


                <form method="GET"
                      action="products.php"
                      class="bg-white border border-gray-200 rounded-2xl p-5 sticky top-28">


                    <div class="flex items-center justify-between mb-6">

                        <h2 class="text-lg font-bold text-gray-900">
                            Filters
                        </h2>


                        <a href="products.php"
                           class="text-sm text-green-600 hover:text-green-700">

                            Clear

                        </a>

                    </div>


                    <!-- Search -->

                    <div class="mb-6">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Search
                        </label>

                        <input
                            type="text"
                            name="search"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Search products..."
                            class="w-full h-11 px-3 border border-gray-300 rounded-lg outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                        >

                    </div>


                    <!-- Category -->

                    <div class="mb-6">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Category
                        </label>

                        <select
                            name="category"
                            class="w-full h-11 px-3 border border-gray-300 rounded-lg outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100 bg-white"
                        >

                            <option value="0">
                                All Categories
                            </option>


                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?php echo (int)$category['id']; ?>"
                                    <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>
                                >

                                    <?php echo htmlspecialchars($category['name']); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Price -->

                    <div class="mb-6">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Price Range
                        </label>


                        <div class="grid grid-cols-2 gap-3">

                            <input
                                type="number"
                                name="min_price"
                                value="<?php echo htmlspecialchars($min_price); ?>"
                                placeholder="Min"
                                min="0"
                                class="w-full h-11 px-3 border border-gray-300 rounded-lg outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                            >


                            <input
                                type="number"
                                name="max_price"
                                value="<?php echo htmlspecialchars($max_price); ?>"
                                placeholder="Max"
                                min="0"
                                class="w-full h-11 px-3 border border-gray-300 rounded-lg outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100"
                            >

                        </div>

                    </div>


                    <button
                        type="submit"
                        class="w-full h-11 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition"
                    >

                        Apply Filters

                    </button>

                </form>

            </aside>


            <!-- PRODUCTS -->

            <div class="lg:col-span-3">


                <!-- TOP BAR -->

                <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">


                    <div class="text-sm text-gray-500">

                        Showing

                        <span class="font-semibold text-gray-900">
                            <?php echo $productCount; ?>
                        </span>

                        products

                    </div>


                    <form method="GET"
                          action="products.php"
                          class="flex items-center gap-2">


                        <?php if ($search !== ''): ?>

                            <input type="hidden"
                                   name="search"
                                   value="<?php echo htmlspecialchars($search); ?>">

                        <?php endif; ?>


                        <?php if ($category_id > 0): ?>

                            <input type="hidden"
                                   name="category"
                                   value="<?php echo $category_id; ?>">

                        <?php endif; ?>


                        <?php if ($min_price !== ''): ?>

                            <input type="hidden"
                                   name="min_price"
                                   value="<?php echo htmlspecialchars($min_price); ?>">

                        <?php endif; ?>


                        <?php if ($max_price !== ''): ?>

                            <input type="hidden"
                                   name="max_price"
                                   value="<?php echo htmlspecialchars($max_price); ?>">

                        <?php endif; ?>


                        <label class="text-sm text-gray-500">
                            Sort:
                        </label>


                        <select
                            name="sort"
                            onchange="this.form.submit()"
                            class="h-10 px-3 border border-gray-300 rounded-lg text-sm outline-none focus:border-green-500 bg-white"
                        >

                            <option value="latest"
                                <?php echo $sort === 'latest' ? 'selected' : ''; ?>>
                                Latest
                            </option>

                            <option value="price_low"
                                <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>
                                Price: Low to High
                            </option>

                            <option value="price_high"
                                <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>
                                Price: High to Low
                            </option>

                            <option value="name_az"
                                <?php echo $sort === 'name_az' ? 'selected' : ''; ?>>
                                Name: A to Z
                            </option>

                            <option value="name_za"
                                <?php echo $sort === 'name_za' ? 'selected' : ''; ?>>
                                Name: Z to A
                            </option>

                        </select>

                    </form>

                </div>


                <?php if (empty($products)): ?>


                    <!-- NO PRODUCTS -->

                    <div class="bg-white border border-gray-200 rounded-2xl p-12 text-center">

                        <div class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center">

                            <svg class="w-8 h-8 text-gray-400"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>

                            </svg>

                        </div>


                        <h2 class="text-xl font-bold text-gray-900 mt-5">
                            No products found
                        </h2>


                        <p class="text-gray-500 mt-2">
                            Try changing your search or filters.
                        </p>


                        <a href="products.php"
                           class="inline-block mt-6 px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium">

                            View All Products

                        </a>

                    </div>


                <?php else: ?>


                    <!-- PRODUCT GRID -->

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">


                        <?php foreach ($products as $product): ?>


                            <?php

                            $regularPrice = (float)$product['price'];

                            $salePrice = !empty($product['sale_price'])
                                ? (float)$product['sale_price']
                                : null;

                            $finalPrice = $salePrice !== null && $salePrice > 0
                                ? $salePrice
                                : $regularPrice;

                            $discount = 0;

                            if (
                                $salePrice !== null &&
                                $salePrice > 0 &&
                                $salePrice < $regularPrice
                            ) {
                                $discount = round(
                                    (($regularPrice - $salePrice) / $regularPrice) * 100
                                );
                            }

                            ?>


                            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden group hover:shadow-lg hover:-translate-y-1 transition duration-300">


                                <!-- IMAGE -->

                                <div class="relative h-64 bg-white flex items-center justify-center overflow-hidden">


                                    <?php if (!empty($product['product_image'])): ?>

                                        <img
                                            src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>"
                                            alt="<?php echo htmlspecialchars($product['name']); ?>"
                                            class="w-full h-full object-contain p-6 group-hover:scale-105 transition duration-300"
                                        >

                                    <?php else: ?>

                                        <div class="text-gray-400 text-sm">
                                            No Image
                                        </div>

                                    <?php endif; ?>


                                    <!-- Featured -->

                                    <?php if ($product['featured']): ?>

                                        <span class="absolute top-3 left-3 px-2.5 py-1 bg-green-600 text-white text-xs font-semibold rounded-full">

                                            Featured

                                        </span>

                                    <?php endif; ?>


                                    <!-- Discount -->

                                    <?php if ($discount > 0): ?>

                                        <span class="absolute top-3 right-3 px-2.5 py-1 bg-red-500 text-white text-xs font-semibold rounded-full">

                                            -<?php echo $discount; ?>%

                                        </span>

                                    <?php endif; ?>


                                    <!-- Wishlist -->

                                    <a href="wishlist.php?add=<?php echo (int)$product['id']; ?>"
                                       class="absolute bottom-3 right-3 w-10 h-10 bg-white border border-gray-200 shadow-sm rounded-full flex items-center justify-center text-gray-500 hover:text-red-500 hover:border-red-200 transition">

                                        <svg class="w-5 h-5"
                                             fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M20.8 8.8c0 5.5-8.8 10.2-8.8 10.2S3.2 14.3 3.2 8.8A4.8 4.8 0 018 4a5 5 0 014 2.2A5 5 0 0116 4a4.8 4.8 0 014.8 4.8z"/>

                                        </svg>

                                    </a>

                                </div>


                                <!-- INFO -->

                                <div class="p-5">


                                    <!-- Category / Brand -->

                                    <div class="flex items-center gap-2 mb-2">

                                        <?php if (!empty($product['brand_name'])): ?>

                                            <span class="text-xs text-green-600 font-medium">

                                                <?php echo htmlspecialchars($product['brand_name']); ?>

                                            </span>

                                            <span class="text-gray-300">
                                                •
                                            </span>

                                        <?php endif; ?>


                                        <span class="text-xs text-gray-500">

                                            <?php echo htmlspecialchars($product['category_name']); ?>

                                        </span>

                                    </div>


                                    <!-- Name -->

                                    <h2 class="font-semibold text-gray-900 line-clamp-2 min-h-[48px]">

                                        <?php echo htmlspecialchars($product['name']); ?>

                                    </h2>


                                    <!-- Condition -->

                                    <div class="mt-2">

                                        <span class="inline-block px-2 py-1 bg-gray-100 text-gray-600 text-xs rounded">

                                            <?php echo ucfirst(htmlspecialchars($product['condition_type'])); ?>

                                        </span>

                                        <?php if (!empty($product['warranty'])): ?>

                                            <span class="inline-block px-2 py-1 bg-blue-50 text-blue-600 text-xs rounded ml-1">

                                                <?php echo htmlspecialchars($product['warranty']); ?>

                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <!-- PRICE -->

                                    <div class="mt-4">

                                        <span class="text-xl font-bold text-gray-900">

                                            Rs.
                                            <?php echo number_format($finalPrice, 2); ?>

                                        </span>


                                        <?php if ($discount > 0): ?>

                                            <span class="text-sm text-gray-400 line-through ml-2">

                                                Rs.
                                                <?php echo number_format($regularPrice, 2); ?>

                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <!-- STOCK -->

                                    <div class="mt-2">

                                        <?php if ((int)$product['stock'] > 0): ?>

                                            <span class="text-xs text-green-600 font-medium">

                                                In Stock
                                                (<?php echo (int)$product['stock']; ?>)

                                            </span>

                                        <?php else: ?>

                                            <span class="text-xs text-red-500 font-medium">

                                                Out of Stock

                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <!-- BUTTONS -->

                                    <div class="grid grid-cols-2 gap-2 mt-5">


                                        <a href="product-details.php?slug=<?php echo urlencode($product['slug']); ?>"
                                           class="h-10 flex items-center justify-center border border-gray-300 hover:border-green-600 hover:text-green-600 text-gray-700 rounded-lg text-sm font-medium transition">

                                            View Details

                                        </a>


                                        <?php if ((int)$product['stock'] > 0): ?>

                                            <a href="cart.php?add=<?php echo (int)$product['id']; ?>"
                                               class="h-10 flex items-center justify-center bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition">

                                                Add to Cart

                                            </a>

                                        <?php else: ?>

                                            <button
                                                type="button"
                                                disabled
                                                class="h-10 bg-gray-200 text-gray-400 rounded-lg text-sm font-medium cursor-not-allowed">

                                                Sold Out

                                            </button>

                                        <?php endif; ?>


                                    </div>

                                </div>

                            </div>


                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


            </div>

        </div>

    </section>

</main>


<?php include "partials-frontend/partials/footer.php"; ?>