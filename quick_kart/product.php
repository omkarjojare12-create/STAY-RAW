<?php
$page_title = "Products";
require_once 'common/config.php';
require_once 'common/header.php';
require_once 'common/sidebar.php';

// --- GET PARAMS ---
$cat_id = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$user_id = is_user_logged_in() ? $_SESSION['user_id'] : 0;

// --- FILTER PARAMS ---
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$brands = isset($_GET['brands']) && is_array($_GET['brands']) ? $_GET['brands'] : [];
$min_rating = isset($_GET['min_rating']) && is_numeric($_GET['min_rating']) ? (int)$_GET['min_rating'] : null;


// --- BUILD SQL QUERY ---
$sql = "SELECT p.*, c.name as category_name, (w.id IS NOT NULL) as in_wishlist 
        FROM products p 
        JOIN categories c ON p.cat_id = c.id
        LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = ?";
$where_clauses = [];
$params = [$user_id];
$types = 'i';

if ($cat_id > 0) {
    $where_clauses[] = "p.cat_id = ?";
    $params[] = $cat_id;
    $types .= 'i';
}
if (!empty($search)) {
    $where_clauses[] = "(p.name LIKE ? OR p.short_description LIKE ? OR c.name LIKE ?)";
    $search_term = "%" . $search . "%";
    array_push($params, $search_term, $search_term, $search_term);
    $types .= 'sss';
}
if ($min_price !== null && $min_price >= 0) {
    $where_clauses[] = "p.price >= ?";
    $params[] = $min_price;
    $types .= 'd';
}
if ($max_price !== null && $max_price > 0) {
    $where_clauses[] = "p.price <= ?";
    $params[] = $max_price;
    $types .= 'd';
}
if (!empty($brands)) {
    $placeholders = implode(',', array_fill(0, count($brands), '?'));
    $where_clauses[] = "p.brand IN ($placeholders)";
    foreach ($brands as $brand) {
        $params[] = $brand;
        $types .= 's';
    }
}
if ($min_rating !== null && $min_rating > 0) {
    $where_clauses[] = "p.rating >= ?";
    $params[] = $min_rating;
    $types .= 'i';
}
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

// --- SORTING ---
switch ($sort) {
    case 'price_asc': $sql .= " ORDER BY p.price ASC"; break;
    case 'price_desc': $sql .= " ORDER BY p.price DESC"; break;
    default: $sql .= " ORDER BY p.created_at DESC"; break;
}

// --- EXECUTE QUERY ---
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products_result = $stmt->get_result();

// --- DYNAMIC PAGE HEADING ---
$page_heading = 'All Products';
if (!empty($search)) {
    $page_heading = "Results for '" . htmlspecialchars($search) . "'";
} elseif ($cat_id > 0) {
    $cat_stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
    $cat_stmt->bind_param("i", $cat_id);
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result()->fetch_assoc();
    $page_heading = $cat_result ? $cat_result['name'] : 'Products';
}
$page_title = $page_heading;

// --- FETCH BRANDS FOR FILTER PANEL ---
$brands_sql = "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != ''";
if ($cat_id > 0) { $brands_sql .= " AND cat_id = " . $cat_id; }
$brands_sql .= " ORDER BY brand ASC";
$brands_for_filter = $conn->query($brands_sql);
?>

<main class="container mx-auto">
    <div class="bg-white p-2 shadow-sm flex justify-between items-center mb-2 sticky top-[56px] z-20">
        <h1 class="text-md font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($page_heading); ?></h1>
        <div class="flex items-center gap-4">
            <form id="sortForm" method="GET" class="flex items-center">
                <input type="hidden" name="cat_id" value="<?php echo $cat_id; ?>">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <!-- Filter params need to be carried over on sort -->
                <?php if ($min_price !== null) { echo '<input type="hidden" name="min_price" value="' . htmlspecialchars($min_price) . '">'; } ?>
                <?php if ($max_price !== null) { echo '<input type="hidden" name="max_price" value="' . htmlspecialchars($max_price) . '">'; } ?>
                <?php if ($min_rating !== null) { echo '<input type="hidden" name="min_rating" value="' . htmlspecialchars($min_rating) . '">'; } ?>
                <?php foreach ($brands as $brand) { echo '<input type="hidden" name="brands[]" value="' . htmlspecialchars($brand) . '">'; } ?>
                <select name="sort" onchange="document.getElementById('sortForm').submit()" class="border-0 text-sm focus:outline-none focus:ring-0">
                    <option value="newest" <?php if($sort == 'newest') echo 'selected'; ?>>Sort: Newest</option>
                    <option value="price_asc" <?php if($sort == 'price_asc') echo 'selected'; ?>>Price: Low-High</option>
                    <option value="price_desc" <?php if($sort == 'price_desc') echo 'selected'; ?>>Price: High-Low</option>
                </select>
            </form>
            <button id="filter-toggle" class="p-2 text-gray-700">
                <i class="fas fa-filter"></i> <span class="hidden sm:inline">Filter</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 p-2">
        <?php if ($products_result->num_rows > 0): ?>
            <?php while($product = $products_result->fetch_assoc()): ?>
                <div class="bg-white rounded-md border border-gray-200 overflow-hidden relative">
                    <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="block">
                        <img src="<?php echo htmlspecialchars($product['image'] ? 'uploads/' . $product['image'] : 'https://picsum.photos/300/300'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-40 object-cover">
                        <div class="p-3">
                            <p class="font-semibold text-gray-700 text-sm truncate h-5 mb-1"><?php echo htmlspecialchars($product['brand']); ?></p>
                            <?php echo render_stars($product['rating'], $product['rating_count']); ?>
                            <div class="mt-2">
                                <?php
                                    $is_deal_active = !empty($product['deal_price']) && $product['deal_price'] < $product['price'] && (empty($product['deal_ends_at']) || strtotime($product['deal_ends_at']) > time());
                                ?>
                                <p>
                                    <span class="font-bold text-black"><?php echo format_price($is_deal_active ? $product['deal_price'] : $product['price']); ?></span>
                                    <?php if ($is_deal_active): ?>
                                        <span class="text-gray-500 line-through text-sm ml-1"><?php echo format_price($product['price']); ?></span>
                                    <?php endif; ?>
                                </p>
                                <?php echo render_discount_percentage($product['price'], $is_deal_active ? $product['deal_price'] : null); ?>
                            </div>
                        </div>
                    </a>
                    <button onclick="toggleWishlist(this, <?php echo $product['id']; ?>)" class="absolute top-2 right-2 w-8 h-8 rounded-full bg-black bg-opacity-30 flex items-center justify-center text-white focus:outline-none <?php echo $product['in_wishlist'] ? 'text-red-500' : ''; ?>">
                        <i class="<?php echo $product['in_wishlist'] ? 'fas' : 'far'; ?> fa-heart"></i>
                    </button>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="col-span-full text-center text-gray-500 py-10">
                No products found. Try adjusting your filters.
            </p>
        <?php endif; ?>
    </div>
</main>

<!-- Filter Panel -->
<div id="filter-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden"></div>
<aside id="filter-panel" class="fixed inset-y-0 right-0 w-80 max-w-full bg-white shadow-lg z-40 transform translate-x-full transition-transform duration-300 ease-in-out">
    <form method="GET" class="flex flex-col h-full">
        <!-- Hidden fields to preserve state -->
        <input type="hidden" name="cat_id" value="<?php echo $cat_id; ?>">
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">

        <div class="p-4 border-b flex justify-between items-center">
            <h2 class="text-lg font-semibold">Filters</h2>
            <button type="button" id="filter-close" class="text-gray-600 hover:text-gray-900">&times;</button>
        </div>

        <div class="flex-grow p-4 overflow-y-auto">
            <!-- Price Filter -->
            <div class="mb-6">
                <h3 class="font-semibold mb-2">Price Range</h3>
                <div class="flex items-center gap-2">
                    <input type="number" name="min_price" placeholder="Min" value="<?php echo htmlspecialchars($min_price ?? ''); ?>" class="w-full p-2 border rounded-md">
                    <span class="text-gray-500">to</span>
                    <input type="number" name="max_price" placeholder="Max" value="<?php echo htmlspecialchars($max_price ?? ''); ?>" class="w-full p-2 border rounded-md">
                </div>
            </div>
            <!-- Brand Filter -->
            <?php if ($brands_for_filter && $brands_for_filter->num_rows > 0): ?>
            <div class="mb-6">
                <h3 class="font-semibold mb-2">Brands</h3>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    <?php while($brand_row = $brands_for_filter->fetch_assoc()): ?>
                    <label class="flex items-center"><input type="checkbox" name="brands[]" value="<?php echo htmlspecialchars($brand_row['brand']); ?>" <?php if(in_array($brand_row['brand'], $brands)) echo 'checked'; ?> class="h-4 w-4 rounded border-gray-300 text-orange-500 focus:ring-orange-500"> <span class="ml-2 text-sm text-gray-600"><?php echo htmlspecialchars($brand_row['brand']); ?></span></label>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
            <!-- Rating Filter -->
            <div class="mb-6">
                <h3 class="font-semibold mb-2">Customer Rating</h3>
                <div class="space-y-2">
                    <label class="flex items-center"><input type="radio" name="min_rating" value="4" <?php if($min_rating == 4) echo 'checked'; ?> class="h-4 w-4 border-gray-300 text-orange-500 focus:ring-orange-500"> <span class="ml-2 text-sm text-gray-600">4â˜… & above</span></label>
                    <label class="flex items-center"><input type="radio" name="min_rating" value="3" <?php if($min_rating == 3) echo 'checked'; ?> class="h-4 w-4 border-gray-300 text-orange-500 focus:ring-orange-500"> <span class="ml-2 text-sm text-gray-600">3â˜… & above</span></label>
                </div>
            </div>
        </div>

        <div class="p-4 border-t flex gap-2">
            <a href="product.php?cat_id=<?php echo $cat_id; ?>&search=<?php echo htmlspecialchars($search); ?>" class="w-1/2 text-center py-2 px-4 border border-gray-300 rounded-md text-gray-700">Clear</a>
            <button type="submit" class="w-1/2 py-2 px-4 bg-orange-500 text-white rounded-md hover:bg-orange-600">Apply</button>
        </div>
    </form>
</aside>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterToggle = document.getElementById('filter-toggle');
    const filterPanel = document.getElementById('filter-panel');
    const filterOverlay = document.getElementById('filter-overlay');
    const filterClose = document.getElementById('filter-close');

    function openFilters() {
        filterPanel.classList.remove('translate-x-full');
        filterOverlay.classList.remove('hidden');
    }
    function closeFilters() {
        filterPanel.classList.add('translate-x-full');
        filterOverlay.classList.add('hidden');
    }

    filterToggle.addEventListener('click', openFilters);
    filterClose.addEventListener('click', closeFilters);
    filterOverlay.addEventListener('click', closeFilters);
});
</script>

<?php require_once 'common/bottom.php'; ?>