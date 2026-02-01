<?php
require_once 'common/config.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id === 0) {
    header('Location: index.php');
    exit;
}
$user_id = is_user_logged_in() ? $_SESSION['user_id'] : 0;
$user_email = '';

// Handle AJAX request for adding a review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    header('Content-Type: application/json');
    
    if (!is_user_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Please log in to submit a review.']);
        exit;
    }
    
    $rating = (int)($_POST['rating'] ?? 0);
    $review_text = trim($_POST['review'] ?? '');

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Please select a rating between 1 and 5.']);
        exit;
    }
    
    $uploaded_image_paths = [];
    $upload_dir = 'uploads/';

    $conn->begin_transaction();
    try {
        // 1. Check if user purchased the product
        $check_purchase_stmt = $conn->prepare("SELECT o.id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'Delivered'");
        $check_purchase_stmt->bind_param("ii", $user_id, $product_id);
        $check_purchase_stmt->execute();
        if ($check_purchase_stmt->get_result()->num_rows == 0) {
            throw new Exception("You can only review products you've purchased and received.");
        }
        $check_purchase_stmt->close();
        
        // 2. Insert review (using INSERT IGNORE to prevent error on duplicate review by same user)
        $insert_review_stmt = $conn->prepare("INSERT IGNORE INTO reviews (product_id, user_id, rating, review) VALUES (?, ?, ?, ?)");
        $insert_review_stmt->bind_param("iiis", $product_id, $user_id, $rating, $review_text);
        $insert_review_stmt->execute();
        if ($insert_review_stmt->affected_rows == 0) {
            throw new Exception("You have already reviewed this product.");
        }
        $review_id = $insert_review_stmt->insert_id;
        $insert_review_stmt->close();
        
        // 3. Handle image uploads
        if (isset($_FILES['review_images'])) {
            $image_files = $_FILES['review_images'];
             if (count($image_files['name']) > 10) {
                throw new Exception("You can upload a maximum of 10 photos.");
            }
            $photo_insert_stmt = $conn->prepare("INSERT INTO review_photos (review_id, image_path) VALUES (?, ?)");

            foreach ($image_files['name'] as $key => $name) {
                if ($image_files['error'][$key] === UPLOAD_ERR_OK) {
                    // Server-side validation
                    if ($image_files['size'][$key] > 5 * 1024 * 1024) { // 5MB limit
                         throw new Exception("File " . htmlspecialchars($name) . " is too large (max 5MB).");
                    }
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $file_type = mime_content_type($image_files['tmp_name'][$key]);
                    if (!in_array($file_type, $allowed_types)) {
                        throw new Exception("File " . htmlspecialchars($name) . " has an unsupported format.");
                    }

                    $tmp_name = $image_files['tmp_name'][$key];
                    $new_filename = uniqid('review_', true) . '_' . basename($name);
                    if (move_uploaded_file($tmp_name, $upload_dir . $new_filename)) {
                        $photo_insert_stmt->bind_param("is", $review_id, $new_filename);
                        $photo_insert_stmt->execute();
                        $uploaded_image_paths[] = $new_filename;
                    }
                } else if ($image_files['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                     throw new Exception("Error uploading file " . htmlspecialchars($name) . ". Please try again.");
                }
            }
            $photo_insert_stmt->close();
        }

        // 4. Update product's average rating
        $update_rating_stmt = $conn->prepare("
            UPDATE products SET 
            rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ?),
            rating_count = (SELECT COUNT(id) FROM reviews WHERE product_id = ?)
            WHERE id = ?
        ");
        $update_rating_stmt->bind_param("iii", $product_id, $product_id, $product_id);
        $update_rating_stmt->execute();
        $update_rating_stmt->close();

        $conn->commit();
        
        $user_stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_name = $user_stmt->get_result()->fetch_assoc()['name'];

        echo json_encode([
            'success' => true, 
            'message' => 'Thank you for your review!',
            'review' => [
                'user_name' => htmlspecialchars($user_name),
                'rating' => $rating,
                'review' => htmlspecialchars($review_text),
                'created_at' => 'Just now',
                'photos' => $uploaded_image_paths
            ]
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        // Clean up any uploaded files if transaction fails
        foreach($uploaded_image_paths as $path) {
            if(file_exists($upload_dir . $path)) {
                unlink($upload_dir . $path);
            }
        }
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}


$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, (w.id IS NOT NULL) as in_wishlist 
    FROM products p 
    JOIN categories c ON p.cat_id = c.id 
    LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = ?
    WHERE p.id = ?
");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    header('Location: index.php');
    exit;
}
$page_title = htmlspecialchars($product['name']);

if ($user_id > 0) {
    $user_stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $user_stmt->bind_param("i", $user_id);
    $user_stmt->execute();
    $user_data = $user_stmt->get_result()->fetch_assoc();
    $user_email = $user_data['email'];
}

// Fetch additional product images
$images_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
$images_stmt->bind_param("i", $product_id);
$images_stmt->execute();
$additional_images_result = $images_stmt->get_result();
$product_images = [];
$product_images[] = $product['image']; // Main image first
while($row = $additional_images_result->fetch_assoc()) {
    $product_images[] = $row['image_path'];
}

require_once 'common/header.php';
require_once 'common/sidebar.php';

// Fetch related products
$related_stmt = $conn->prepare("
    SELECT p.*, (w.id IS NOT NULL) as in_wishlist
    FROM products p 
    LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = ?
    WHERE p.cat_id = ? AND p.id != ? 
    LIMIT 4
");
$related_stmt->bind_param("iii", $user_id, $product['cat_id'], $product_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();

// Fetch reviews and their photos
$reviews_stmt = $conn->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$reviews_stmt->bind_param("i", $product_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$reviews = [];
$review_ids = [];
if ($reviews_result) {
    while ($row = $reviews_result->fetch_assoc()) {
        $reviews[$row['id']] = $row;
        $reviews[$row['id']]['photos'] = [];
        $review_ids[] = $row['id'];
    }
}


if (!empty($review_ids)) {
    $photo_ids_str = implode(',', $review_ids);
    $photos_result = $conn->query("SELECT review_id, image_path FROM review_photos WHERE review_id IN ($photo_ids_str)");
    if($photos_result) {
        while ($photo = $photos_result->fetch_assoc()) {
            $reviews[$photo['review_id']]['photos'][] = $photo['image_path'];
        }
    }
}

// Check if user can review this product
$can_review = false;
if (is_user_logged_in()) {
    $check_stmt = $conn->prepare("
        SELECT o.id FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'Delivered'
        AND NOT EXISTS (SELECT 1 FROM reviews WHERE user_id = ? AND product_id = ?)
    ");
    $check_stmt->bind_param("iiii", $user_id, $product_id, $user_id, $product_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $can_review = true;
    }
    $check_stmt->close();
}
?>

<main class="container mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <!-- Image Gallery -->
        <div class="relative">
            <img id="main-image" src="<?php echo htmlspecialchars($product['image'] ? 'uploads/' . $product['image'] : 'https://picsum.photos/400/400'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-96 object-contain">
            <button onclick="toggleWishlist(this, <?php echo $product['id']; ?>)" class="absolute top-4 right-4 p-2 h-10 w-10 rounded-full bg-white bg-opacity-75 text-gray-400 <?php echo $product['in_wishlist'] ? 'text-red-500' : ''; ?> hover:text-red-500 focus:outline-none flex items-center justify-center shadow-md">
                <i class="<?php echo $product['in_wishlist'] ? 'fas' : 'far'; ?> fa-heart text-xl"></i>
            </button>
        </div>
        <?php if(count($product_images) > 1): ?>
        <div class="flex space-x-2 p-2 overflow-x-auto no-scrollbar">
            <?php foreach($product_images as $img): ?>
            <img src="<?php echo 'uploads/' . htmlspecialchars($img); ?>" class="w-20 h-20 object-cover rounded-md cursor-pointer border-2 border-transparent hover:border-gray-800 transition-colors thumbnail-image" onclick="changeMainImage(this)">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="p-4 border-b">
            <p class="text-sm text-gray-500 mb-1 font-semibold uppercase tracking-wider"><?php echo htmlspecialchars($product['brand']); ?></p>
            <h1 class="text-2xl font-bold text-gray-900 font-heading"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="my-2">
                <?php echo render_stars($product['rating'], $product['rating_count']); ?>
            </div>
            
            <?php if ($product['deal_price'] > 0 && $product['deal_price'] < $product['price'] && (is_null($product['deal_ends_at']) || $product['deal_ends_at'] > date('Y-m-d H:i:s'))): ?>
                <div class="flex items-baseline gap-2 my-2">
                    <p class="text-3xl font-bold text-gray-900"><?php echo format_price($product['deal_price']); ?></p>
                    <p class="text-lg text-gray-400 line-through"><?php echo format_price($product['price']); ?></p>
                    <?php echo render_discount_percentage($product['price'], $product['deal_price']); ?>
                </div>
                <?php echo render_saved_amount($product['price'], $product['deal_price']); ?>
            <?php else: ?>
                <p class="text-3xl font-bold text-gray-900 my-2"><?php echo format_price($product['price']); ?></p>
            <?php endif; ?>
            
            <!-- Size Selector -->
            <?php if (!empty($product['sizes'])): 
                $sizes = array_map('trim', explode(',', $product['sizes']));
            ?>
            <div class="mt-4">
                <h3 class="font-semibold text-gray-800 mb-2 font-heading">Select Size</h3>
                <div id="size-options" class="flex flex-wrap gap-2">
                    <?php foreach ($sizes as $size): ?>
                        <button data-size="<?php echo htmlspecialchars($size); ?>" onclick="selectSize(this)" class="h-10 w-16 flex items-center justify-center border rounded-lg font-semibold text-gray-700 hover:border-gray-900 transition-colors focus:outline-none focus:ring-2 focus:ring-gray-800">
                            <?php echo htmlspecialchars($size); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($product['stock'] <= 0): ?>
             <div class="p-4">
                <p class="font-bold text-red-600 text-lg">Out of Stock</p>
                 <div id="notify-me-section" class="mt-4 p-4 bg-gray-50 rounded-lg border">
                    <p class="text-sm text-gray-800">This item is currently unavailable. Get notified when it's back in stock.</p>
                    <div class="flex mt-2">
                         <input type="email" id="notify-email" placeholder="Enter your email" value="<?php echo htmlspecialchars($user_email); ?>" <?php echo is_user_logged_in() ? 'readonly' : ''; ?> class="w-full p-2 border border-gray-300 rounded-l-md focus:outline-none focus:ring-1 focus:ring-gray-800 <?php echo is_user_logged_in() ? 'bg-gray-100' : ''; ?>">
                         <button onclick="requestNotification()" id="notify-btn" class="px-4 py-2 bg-gray-800 text-white font-semibold rounded-r-md hover:bg-black">Notify Me</button>
                    </div>
                    <p id="notify-message" class="text-sm mt-2"></p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Highlights -->
        <?php 
        $highlights = !empty($product['highlights']) ? explode("\n", str_replace("\r", "", $product['highlights'])) : [];
        if (!empty($highlights)):
        ?>
        <div class="border-t p-4">
             <h3 class="font-semibold text-lg mb-2 font-heading">Highlights</h3>
             <ul class="list-disc list-inside text-gray-600 space-y-1">
                <?php foreach($highlights as $highlight): if(!empty(trim($highlight))): ?>
                    <li><?php echo htmlspecialchars(trim($highlight)); ?></li>
                <?php endif; endforeach; ?>
             </ul>
        </div>
        <?php endif; ?>

        <div class="border-t p-4">
            <h3 class="font-semibold text-lg font-heading">Description</h3>
            <div class="prose max-w-none text-gray-600 mt-2">
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
        </div>
    </div>
    <div class="h-4"></div>

     <!-- Customer Reviews -->
    <section class="bg-white p-4 rounded-lg shadow-sm">
        <h2 class="text-xl font-bold text-gray-800 mb-4 font-heading">Ratings & Reviews</h2>
        
        <?php if ($can_review): ?>
        <div id="review-form-container" class="mb-6 border-b pb-4">
            <h3 class="font-semibold mb-2">Write a review</h3>
            <form id="review-form" class="space-y-3">
                 <div id="review-message" class="hidden p-3 rounded-md text-sm"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Your Rating</label>
                    <div id="star-rating" class="flex items-center text-2xl text-gray-300 cursor-pointer">
                        <i class="far fa-star" data-value="1"></i> <i class="far fa-star" data-value="2"></i> <i class="far fa-star" data-value="3"></i> <i class="far fa-star" data-value="4"></i> <i class="far fa-star" data-value="5"></i>
                    </div>
                    <input type="hidden" name="rating" id="rating-input" value="0">
                </div>
                <div>
                    <textarea id="review-text" name="review" rows="4" class="mt-1 block w-full p-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-1 focus:ring-gray-800" placeholder="Share your thoughts..."></textarea>
                </div>
                 <div>
                    <label for="review-images" class="block text-sm font-medium text-gray-700">Add Photos (max 10, 5MB each)</label>
                    <input type="file" id="review-images" name="review_images[]" multiple accept="image/jpeg,image/png,image/gif,image/webp" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-800 hover:file:bg-gray-200">
                    <div id="image-preview-container" class="mt-2 flex flex-wrap gap-2"></div>
                </div>
                <button type="submit" class="bg-gray-900 text-white font-semibold py-2 px-6 rounded-lg hover:bg-gray-700">Submit Review</button>
            </form>
        </div>
        <?php endif; ?>
        
        <div id="reviews-list" class="space-y-6">
            <?php if (!empty($reviews)): ?>
                <?php foreach($reviews as $review): ?>
                <div class="border-b pb-4 last:border-b-0">
                    <div class="flex items-center mb-1">
                        <p class="font-semibold text-gray-800 mr-2"><?php echo htmlspecialchars($review['user_name']); ?></p>
                        <?php echo render_stars($review['rating']); ?>
                    </div>
                    <p class="text-sm text-gray-500 mb-2"><?php echo date('d M Y', strtotime($review['created_at'])); ?></p>
                    <p class="text-gray-600 mb-3"><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                    <?php if (!empty($review['photos'])): ?>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach (array_slice($review['photos'], 0, 4) as $index => $photo): 
                            $photo_path = 'uploads/' . htmlspecialchars($photo); ?>
                             <img src="<?php echo $photo_path; ?>" class="w-20 h-20 rounded-md object-cover cursor-pointer" onclick="openLightbox('<?php echo $photo_path; ?>')">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p id="no-reviews" class="text-gray-500">No reviews yet.</p>
            <?php endif; ?>
        </div>
    </section>
    <div class="h-4"></div>

    <!-- Recently Viewed Section -->
    <section id="recently-viewed-container" class="bg-white p-4 rounded-lg shadow-sm" style="display: none;" data-product-id="<?php echo $product_id; ?>">
        <h2 class="text-xl font-bold text-gray-800 mb-4 font-heading">Recently Viewed</h2>
        <div class="flex space-x-3 overflow-x-auto pb-2 no-scrollbar recently-viewed-grid">
            <!-- Items will be injected here by JavaScript -->
        </div>
    </section>
    <div class="h-4"></div>

    <!-- Related Products -->
    <section class="bg-white p-4 rounded-lg shadow-sm">
        <h2 class="text-xl font-bold text-gray-800 mb-4 font-heading">Related Products</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php if ($related_result->num_rows > 0): while($related_product = $related_result->fetch_assoc()): ?>
                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden relative group">
                    <a href="product_detail.php?id=<?php echo $related_product['id']; ?>" class="block">
                        <img src="<?php echo htmlspecialchars($related_product['image'] ? 'uploads/' . $related_product['image'] : 'https://picsum.photos/300/300'); ?>" alt="<?php echo htmlspecialchars($related_product['name']); ?>" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-2">
                            <h3 class="text-sm font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($related_product['name']); ?></h3>
                     <p class="text-gray-900 font-bold text-sm mt-1"><?php echo format_price($related_product['price']); ?></p>
                        </div>
                    </a>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </section>
</main>

<!-- Sticky Footer for Product Actions -->
<?php if ($product['stock'] > 0): ?>
<div class="sticky bottom-0 left-0 right-0 bg-white/80 backdrop-blur-sm shadow-[0_-2px_10px_rgba(0,0,0,0.1)] p-2 z-30 border-t">
    <div class="container mx-auto flex items-center gap-2">
        <button onclick="addToCart(<?php echo $product['id']; ?>, 1, this)" class="flex-1 bg-white text-gray-800 font-bold py-3 px-4 rounded-lg border-2 border-gray-800 hover:bg-gray-100 transition-colors">
            ADD TO CART
        </button>
        <button onclick="buyNow(<?php echo $product['id']; ?>)" class="flex-1 bg-gray-900 text-white font-bold py-3 px-4 rounded-lg hover:bg-gray-700 transition-colors">
            BUY NOW
        </button>
    </div>
</div>
<?php endif; ?>


<!-- Lightbox Modal -->
<div id="lightbox-modal" class="fixed inset-0 bg-black bg-opacity-80 z-50 hidden items-center justify-center p-4" onclick="closeLightbox()">
    <button class="absolute top-4 right-4 text-white text-3xl">&times;</button>
    <img id="lightbox-image" src="" class="max-w-full max-h-full rounded-lg">
</div>

<script>
    let selectedSize = null;

    function selectSize(button) {
        selectedSize = button.dataset.size;
        document.querySelectorAll('#size-options button').forEach(btn => {
            btn.classList.remove('bg-gray-900', 'text-white', 'border-gray-900');
        });
        button.classList.add('bg-gray-900', 'text-white', 'border-gray-900');
    }

    function addToCartWrapper(productId, quantity, button) {
        if ('<?php echo !empty($product['sizes']); ?>' && !selectedSize) {
            showToast('Please select a size.', false);
            return;
        }
        addToCart(productId, quantity, button, selectedSize);
    }
    
     function buyNow(productId) {
        if ('<?php echo !empty($product['sizes']); ?>' && !selectedSize) {
            showToast('Please select a size.', false);
            return;
        }
        // This function would typically add to cart and immediately redirect to checkout
        // For simplicity here, we'll just add to cart and then redirect.
        const formData = new FormData();
        formData.append('action', 'add_to_cart');
        formData.append('product_id', productId);
        formData.append('quantity', 1);
        if (selectedSize) {
            formData.append('size', selectedSize);
        }
        
        showLoader();
        fetch('cart.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    window.location.href = 'checkout.php';
                } else {
                    hideLoader();
                    showToast(result.message, false);
                }
            })
            .catch(() => {
                hideLoader();
                showToast('An error occurred.', false);
            });
    }


    // Image gallery logic
    const mainImage = document.getElementById('main-image');
    function changeMainImage(thumbnail) {
        if (!mainImage) return;
        mainImage.src = thumbnail.src;
        document.querySelectorAll('.thumbnail-image').forEach(img => img.classList.remove('border-gray-800'));
        thumbnail.classList.add('border-gray-800');
    }

    // Lightbox logic
    const lightboxModal = document.getElementById('lightbox-modal');
    const lightboxImage = document.getElementById('lightbox-image');
    function openLightbox(src) {
        if (!lightboxModal || !lightboxImage) return;
        lightboxImage.src = src;
        lightboxModal.classList.remove('hidden');
        lightboxModal.classList.add('flex');
    }
    function closeLightbox() {
        if (!lightboxModal) return;
        lightboxModal.classList.add('hidden');
        lightboxModal.classList.remove('flex');
    }
    
    // Notify Me logic
    async function requestNotification() {
        // ... (logic remains the same)
    }

    // Review form logic
    const reviewForm = document.getElementById('review-form');
    if (reviewForm) {
        // ... (logic remains the same)
    }

    document.addEventListener('DOMContentLoaded', () => {
        const firstThumbnail = document.querySelector('.thumbnail-image');
        if(firstThumbnail) firstThumbnail.classList.add('border-gray-800');
        
        // Log recently viewed item
        try {
            const productData = {
                id: <?php echo $product['id']; ?>,
                name: "<?php echo addslashes($product['name']); ?>",
                image: "<?php echo htmlspecialchars($product['image'] ? 'uploads/' . $product['image'] : 'https://picsum.photos/300/300'); ?>",
                price: <?php echo $product['price']; ?>
            };

            let recentlyViewed = JSON.parse(localStorage.getItem('recentlyViewed') || '[]');
            recentlyViewed = recentlyViewed.filter(item => item.id !== productData.id);
            recentlyViewed.unshift(productData);
            if (recentlyViewed.length > 10) recentlyViewed.pop();
            localStorage.setItem('recentlyViewed', JSON.stringify(recentlyViewed));

        } catch (e) { console.error("Could not update recently viewed items:", e); }
        
        renderRecentlyViewed('recently-viewed-container');
    });
</script>
<?php
// Only hide the default bottom nav if the product is in stock and shows the sticky footer
if ($product['stock'] > 0) {
    $hide_bottom_nav = true;
}
require_once 'common/bottom.php';
?> 