<?php
require_once 'common/config.php';

// Handle AJAX requests for toggling wishlist items
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_wishlist') {
    header('Content-Type: application/json');
    
    if (!is_user_logged_in()) {
        echo json_encode(['success' => false, 'login_required' => true, 'message' => 'You must be logged in to manage your wishlist.']);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $response = ['success' => false, 'message' => 'An error occurred.'];

    if ($product_id > 0) {
        // Check if item is already in wishlist
        $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Remove from wishlist
            $delete_stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
            $delete_stmt->bind_param("ii", $user_id, $product_id);
            if ($delete_stmt->execute()) {
                $response = ['success' => true, 'added' => false, 'message' => 'Removed from wishlist.'];
            }
        } else {
            // Add to wishlist
            $insert_stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $user_id, $product_id);
            if ($insert_stmt->execute()) {
                $response = ['success' => true, 'added' => true, 'message' => 'Added to wishlist!'];
            }
        }
    }
    echo json_encode($response);
    exit;
}

// Display Wishlist Page
$page_title = "My Wishlist";
require_once 'common/header.php';
require_once 'common/sidebar.php';

if (!is_user_logged_in()) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch wishlist items
$sql = "
    SELECT p.*, (w.id IS NOT NULL) as in_wishlist 
    FROM products p 
    JOIN wishlist w ON p.id = w.product_id 
    WHERE w.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlist_items = $stmt->get_result();

?>

<main class="container mx-auto p-4">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">My Wishlist</h1>

    <?php if ($wishlist_items->num_rows == 0): ?>
        <div class="text-center py-10 bg-white rounded-lg shadow">
            <i class="fas fa-heart-broken text-5xl text-gray-300"></i>
            <p class="mt-4 text-gray-500">Your wishlist is empty.</p>
            <a href="index.php" class="mt-4 inline-block bg-orange-500 text-white font-bold py-2 px-6 rounded-lg hover:bg-orange-600">Find Products</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <?php while($product = $wishlist_items->fetch_assoc()): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden transform hover:scale-105 transition-transform duration-200 relative">
                    <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                        <img src="<?php echo htmlspecialchars($product['image'] ? 'uploads/' . $product['image'] : 'https://picsum.photos/300/300'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-32 sm:h-40 object-cover">
                    </a>
                    <button onclick="toggleWishlist(this, <?php echo $product['id']; ?>)" class="absolute top-2 right-2 p-2 rounded-full bg-white bg-opacity-75 <?php echo $product['in_wishlist'] ? 'text-red-500' : 'text-gray-400'; ?> hover:text-red-500 focus:outline-none">
                        <i class="<?php echo $product['in_wishlist'] ? 'fas' : 'far'; ?> fa-heart"></i>
                    </button>
                    <div class="p-3">
                        <h3 class="text-sm sm:text-base font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="text-xs text-gray-500 mt-1 h-8 overflow-hidden"><?php echo htmlspecialchars($product['short_description']); ?></p>
                        <div class="my-2">
                           <?php echo render_stars($product['rating']); ?>
                        </div>
                        <p class="text-gray-800 font-bold mt-1"><?php echo format_price($product['price']); ?></p>
                         <button onclick="addToCart(<?php echo $product['id']; ?>, 1, this)" class="w-full mt-2 py-1 px-2 bg-gray-800 text-white text-xs sm:text-sm font-bold rounded-lg hover:bg-black transition-colors">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>

<?php
require_once 'common/bottom.php';
?>