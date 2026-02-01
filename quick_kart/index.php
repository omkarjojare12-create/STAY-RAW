<?php
$page_title = "STAY RAW - Home";
require_once 'common/config.php';
require_once 'common/header.php';
require_once 'common/sidebar.php';

// Fetch active banners
$banners_result = $conn->query("SELECT * FROM promotional_banners WHERE is_active = 1 ORDER BY created_at DESC");

// Fetch categories
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");

$user_id = is_user_logged_in() ? $_SESSION['user_id'] : 0;

// Fetch "Deals of the Day"
$deals_sql = "
    SELECT p.*, (w.id IS NOT NULL) as in_wishlist
    FROM products p
    LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = ?
    WHERE p.deal_price IS NOT NULL AND p.deal_ends_at > NOW()
    ORDER BY p.deal_ends_at ASC LIMIT 4
";
$deal_stmt = $conn->prepare($deals_sql);
$deal_stmt->bind_param("i", $user_id);
$deal_stmt->execute();
$deals_result = $deal_stmt->get_result();


// Fetch featured products with wishlist status
$product_sql = "
    SELECT p.*, (w.id IS NOT NULL) as in_wishlist
    FROM products p
    LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = ?
    ORDER BY p.created_at DESC LIMIT 8
";
$stmt = $conn->prepare($product_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$products_result = $stmt->get_result();
?>

<main class="container mx-auto px-4">
    <!-- Promotional Banner Carousel -->
    <?php if($banners_result->num_rows > 0): ?>
    <section id="banner-swiper" class="swiper my-4 relative">
        <div class="swiper-wrapper">
            <?php while($banner = $banners_result->fetch_assoc()): ?>
            <div class="swiper-slide">
                <a href="<?php echo htmlspecialchars($banner['link_url']); ?>">
                    <img src="<?php echo 'uploads/' . htmlspecialchars($banner['image_path']); ?>" alt="Promotional Banner" class="w-full h-48 md:h-64 object-cover rounded-lg">
                </a>
            </div>
            <?php endwhile; ?>
        </div>
        <div class="swiper-pagination"></div>
    </section>
    <?php endif; ?>

    <!-- Categories Section -->
    <section class="bg-white p-4 rounded-lg shadow-sm">
        <h2 class="text-xl font-semibold text-gray-800 mb-4 font-heading">Shop by Category</h2>
        <div class="flex space-x-6 overflow-x-auto pb-2 no-scrollbar">
            <?php if ($categories_result->num_rows > 0): ?>
                <?php while($cat = $categories_result->fetch_assoc()): ?>
                    <a href="product.php?cat_id=<?php echo $cat['id']; ?>" class="flex-shrink-0 text-center w-24 group">
                        <div class="w-20 h-20 mx-auto bg-gray-100 rounded-full flex items-center justify-center transition-transform duration-300 group-hover:scale-110">
                             <img src="<?php echo htmlspecialchars($cat['image'] ? 'uploads/' . $cat['image'] : 'https://picsum.photos/100'); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" class="w-16 h-16 object-contain">
                        </div>
                        <p class="mt-2 text-sm font-medium text-gray-700 truncate group-hover:text-gray-900"><?php echo htmlspecialchars($cat['name']); ?></p>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No categories found.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Deals of the Day Section -->
    <?php if($deals_result->num_rows > 0): ?>
    <section class="bg-white p-4 rounded-lg shadow-sm mt-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4 font-heading">Deals of the Day</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php while($deal = $deals_result->fetch_assoc()): ?>
            <div class="bg-white rounded-lg border border-gray-200 overflow-hidden group">
                <a href="product_detail.php?id=<?php echo $deal['id']; ?>" class="block">
                    <img src="<?php echo htmlspecialchars($deal['image'] ? 'uploads/' . $deal['image'] : 'https://picsum.photos/300/300'); ?>" alt="<?php echo htmlspecialchars($deal['name']); ?>" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                    <div class="p-3">
                        <h3 class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($deal['name']); ?></h3>
                        <p class="text-black font-semibold mt-1 flex items-baseline flex-wrap">
                            <?php echo format_price($deal['deal_price']); ?> 
                            <span class="text-gray-500 line-through text-xs ml-2"><?php echo format_price($deal['price']); ?></span>
                        </p>
                        <?php echo render_discount_percentage($deal['price'], $deal['deal_price']); ?>
                        <div class="text-xs text-red-600 font-semibold mt-1 countdown" data-end-time="<?php echo $deal['deal_ends_at']; ?>"></div>
                    </div>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recently Viewed Section -->
    <section id="recently-viewed-container" class="bg-white p-4 rounded-lg shadow-sm mt-6" style="display: none;">
        <h2 class="text-xl font-semibold text-gray-800 mb-4 font-heading">Recently Viewed</h2>
        <div class="flex space-x-4 overflow-x-auto pb-2 no-scrollbar recently-viewed-grid">
            <!-- Items will be injected here by JavaScript -->
        </div>
    </section>

    <!-- Featured Products Section -->
    <section class="mt-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4 font-heading">Featured Products</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php if ($products_result->num_rows > 0): ?>
                <?php while($product = $products_result->fetch_assoc()): ?>
                    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden relative group">
                        <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="block">
                            <img src="<?php echo htmlspecialchars($product['image'] ? 'uploads/' . $product['image'] : 'https://picsum.photos/300/300'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-48 object-cover transition-transform duration-300 group-hover:scale-105">
                            <div class="p-3">
                                <p class="font-semibold text-gray-500 text-xs uppercase tracking-wider h-4 mb-1"><?php echo htmlspecialchars($product['brand']); ?></p>
                                <h3 class="font-semibold text-gray-800 truncate h-6"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="mt-2 h-5">
                                    <?php echo render_stars($product['rating'], $product['rating_count']); ?>
                                </div>
                                <div class="mt-2">
                                    <?php
                                        $is_deal_active = !empty($product['deal_price']) && $product['deal_price'] < $product['price'] && (empty($product['deal_ends_at']) || strtotime($product['deal_ends_at']) > time());
                                    ?>
                                    <p>
                                        <span class="font-bold text-lg text-black"><?php echo format_price($is_deal_active ? $product['deal_price'] : $product['price']); ?></span>
                                        <?php if ($is_deal_active): ?>
                                            <span class="text-gray-500 line-through text-sm ml-1"><?php echo format_price($product['price']); ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <?php echo render_discount_percentage($product['price'], $is_deal_active ? $product['deal_price'] : null); ?>
                                </div>
                            </div>
                        </a>
                        <button onclick="toggleWishlist(this, <?php echo $product['id']; ?>)" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/80 flex items-center justify-center text-gray-500 focus:outline-none hover:text-red-500 transition-colors <?php echo $product['in_wishlist'] ? 'text-red-500' : ''; ?>">
                            <i class="<?php echo $product['in_wishlist'] ? 'fas' : 'far'; ?> fa-heart"></i>
                        </button>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No products found.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Banner Carousel
        new Swiper('#banner-swiper', {
            loop: true,
            autoplay: {
                delay: 4000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
        });

        // Countdown Timers
        const countdowns = document.querySelectorAll('.countdown');
        countdowns.forEach(countdown => {
            const endTime = new Date(countdown.dataset.endTime).getTime();
            
            const updateTimer = () => {
                const now = new Date().getTime();
                const distance = endTime - now;

                if (distance < 0) {
                    countdown.innerHTML = "Deal Expired";
                    return;
                }
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                countdown.innerHTML = `Ends in ${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            };
            
            updateTimer();
            setInterval(updateTimer, 1000);
        });

        // Render Recently Viewed Items
        renderRecentlyViewed('recently-viewed-container');
    });
</script>

<?php
require_once 'common/bottom.php';
?>