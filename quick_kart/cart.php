<?php
require_once 'common/config.php';

// Handle AJAX requests for cart modifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $response = ['success' => false, 'message' => 'An error occurred.'];

    switch ($_POST['action']) {
        case 'add_to_cart':
            $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            $size = isset($_POST['size']) ? trim($_POST['size']) : '';
            $cart_item_id = $product_id . (empty($size) ? '' : '_' . $size);

            if ($product_id > 0 && $quantity > 0) {
                $stmt = $conn->prepare("SELECT stock, sizes FROM products WHERE id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();

                if (!empty($product['sizes']) && empty($size)) {
                     $response['message'] = 'Please select a size for this product.';
                     break;
                }

                $current_qty_in_cart = $_SESSION['cart'][$cart_item_id]['quantity'] ?? 0;
                if ($product && ($product['stock'] >= $quantity + $current_qty_in_cart)) {
                    $_SESSION['cart'][$cart_item_id] = [
                        'product_id' => $product_id,
                        'quantity' => $current_qty_in_cart + $quantity,
                        'size' => $size
                    ];
                    $response = ['success' => true, 'message' => 'Product added to cart!', 'cart_item_count' => count($_SESSION['cart'])];
                } else {
                    $response['message'] = 'Not enough stock available.';
                }
            }
            break;

        case 'update_cart':
            $cart_item_id = $_POST['cart_item_id'] ?? '';
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
            
            if (!empty($cart_item_id) && isset($_SESSION['cart'][$cart_item_id])) {
                if ($quantity > 0) {
                    $product_id = $_SESSION['cart'][$cart_item_id]['product_id'];
                    $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
                    $stmt->bind_param("i", $product_id);
                    $stmt->execute();
                    $product = $stmt->get_result()->fetch_assoc();
                    if($product && $product['stock'] >= $quantity) {
                        $_SESSION['cart'][$cart_item_id]['quantity'] = $quantity;
                        $response = ['success' => true];
                    } else {
                        $response['message'] = 'Not enough stock available.';
                    }
                } else { // Quantity is 0 or less, so remove
                    unset($_SESSION['cart'][$cart_item_id]);
                    $response = ['success' => true];
                }
            }
            break;

        case 'remove_from_cart':
            $cart_item_id = $_POST['cart_item_id'] ?? '';
            if (!empty($cart_item_id) && isset($_SESSION['cart'][$cart_item_id])) {
                unset($_SESSION['cart'][$cart_item_id]);
                $response = ['success' => true, 'message' => 'Product removed from cart.'];
            }
            break;
        
        case 'apply_coupon':
            $code = trim($_POST['code'] ?? '');
            if (empty($code)) {
                unset($_SESSION['coupon']);
                $response = ['success' => true, 'message' => 'Coupon removed.'];
            } else {
                $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())");
                $stmt->bind_param("s", $code);
                $stmt->execute();
                $coupon = $stmt->get_result()->fetch_assoc();
                if ($coupon) {
                    $_SESSION['coupon'] = $coupon;
                    $response = ['success' => true, 'message' => 'Coupon applied successfully!'];
                } else {
                    unset($_SESSION['coupon']);
                    $response = ['success' => false, 'message' => 'Invalid or expired coupon code.'];
                }
            }
            break;
    }
    echo json_encode($response);
    exit;
}

$page_title = "My Cart";
require_once 'common/header.php';
require_once 'common/sidebar.php';

$cart_items = [];
$total_price = 0;
$products_from_db = [];

if (!empty($_SESSION['cart'])) {
    $product_ids = [];
    foreach ($_SESSION['cart'] as $cart_item) {
        $product_ids[] = $cart_item['product_id'];
    }
    $product_ids = array_unique($product_ids);

    if (!empty($product_ids)) {
        $ids_string = implode(',', array_map('intval', $product_ids));
        $sql = "SELECT id, name, price, image, stock FROM products WHERE id IN ($ids_string)";
        $result = $conn->query($sql);
        while ($product = $result->fetch_assoc()) {
            $products_from_db[$product['id']] = $product;
        }

        foreach ($_SESSION['cart'] as $cart_item_id => $item) {
            $product_id = $item['product_id'];
            if (isset($products_from_db[$product_id])) {
                $product = $products_from_db[$product_id];
                $quantity = $item['quantity'];
                $subtotal = $product['price'] * $quantity;
                $total_price += $subtotal;
                
                $cart_items[] = [
                    'cart_item_id' => $cart_item_id,
                    'id' => $product_id,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'],
                    'stock' => $product['stock'],
                    'quantity' => $quantity,
                    'size' => $item['size'],
                    'subtotal' => $subtotal
                ];
            }
        }
    }
}


// Calculate GST
$gst_amount = $total_price * 0.05;

// Calculate discount
$discount_amount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];
    if ($coupon['discount_type'] == 'percent') {
        $discount_amount = ($total_price * $coupon['value']) / 100;
    } else {
        $discount_amount = $coupon['value'];
    }
}

// Calculate final total
$final_total = max(0, $total_price - $discount_amount + $gst_amount);

?>

<main class="container mx-auto p-2" id="cart-container">
    <h1 class="text-xl font-semibold text-gray-800 mb-2 px-2">My Cart</h1>
    
    <?php if (empty($cart_items)): ?>
        <div class="text-center py-20 bg-white">
            <img src="https://rukminim2.flixcart.com/www/800/800/promos/16/05/2019/d438a32e-765a-4d8b-b4a6-520b560971e8.png?q=90" class="w-40 h-40 mx-auto">
            <p class="mt-4 text-lg font-semibold text-gray-700">Your cart is empty!</p>
            <p class="text-sm text-gray-500">Add items to it now.</p>
            <a href="index.php" class="mt-6 inline-block bg-[#2874f0] text-white font-bold py-3 px-10 rounded-sm shadow-md">Shop Now</a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-sm shadow-sm">
            <ul class="divide-y divide-gray-200">
                <?php foreach ($cart_items as $item): ?>
                    <li class="p-4 flex items-start space-x-4" id="item-<?php echo $item['cart_item_id']; ?>">
                        <img src="<?php echo htmlspecialchars($item['image'] ? 'uploads/' . $item['image'] : 'https://picsum.photos/100'); ?>" class="w-20 h-20 rounded-sm object-cover">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-800 leading-tight"><?php echo htmlspecialchars($item['name']); ?></p>
                            <?php if (!empty($item['size'])): ?>
                                <p class="text-sm text-gray-500">Size: <?php echo htmlspecialchars($item['size']); ?></p>
                            <?php endif; ?>
                            <p class="text-lg font-bold text-gray-900 mt-1"><?php echo format_price($item['price']); ?></p>
                            <div class="flex items-center mt-3">
                                <div class="flex items-center border rounded-md">
                                    <button onclick="updateCart('<?php echo $item['cart_item_id']; ?>', <?php echo $item['quantity'] - 1; ?>)" class="px-2 h-8 w-8 text-xl">-</button>
                                    <input type="number" value="<?php echo $item['quantity']; ?>" class="w-12 h-8 text-center border-l border-r" readonly>
                                    <button onclick="updateCart('<?php echo $item['cart_item_id']; ?>', <?php echo $item['quantity'] + 1; ?>)" class="px-2 h-8 w-8 text-xl">+</button>
                                </div>
                                <button onclick="removeFromCart('<?php echo $item['cart_item_id']; ?>')" class="ml-4 font-semibold text-gray-700 hover:text-red-600">REMOVE</button>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="mt-4 bg-white rounded-sm shadow-sm p-4">
            <h2 class="text-lg font-semibold text-gray-600 mb-2">Apply Coupon</h2>
            <div class="flex">
                <input type="text" id="coupon-code" placeholder="Enter Coupon Code" class="flex-grow p-2 border rounded-l-md" value="<?php echo isset($_SESSION['coupon']) ? $_SESSION['coupon']['code'] : ''; ?>">
                <button onclick="applyCoupon()" class="px-4 py-2 bg-gray-700 text-white font-semibold rounded-r-md">APPLY</button>
            </div>
            <p id="coupon-message" class="text-sm mt-2"></p>
        </div>
        
        <div class="mt-4 bg-white rounded-sm shadow-sm p-4 border-t">
            <h2 class="text-lg font-semibold text-gray-600 mb-2">Price Details</h2>
            <div class="space-y-2">
                <div class="flex justify-between items-center"><p>Price (<?php echo count($cart_items); ?> items)</p><p><?php echo format_price($total_price); ?></p></div>
                <div class="flex justify-between items-center text-green-600"><p>Discount</p><p>- <?php echo format_price($discount_amount); ?></p></div>
                <div class="flex justify-between items-center"><p>GST (5%)</p><p>+ <?php echo format_price($gst_amount); ?></p></div>
                <div class="flex justify-between items-center"><p>Delivery Charges</p><p class="text-green-600">FREE</p></div>
                <hr>
                <div class="flex justify-between items-center font-bold text-lg"><p>Total Amount</p><p><?php echo format_price($final_total); ?></p></div>
            </div>
        </div>
        
        <div class="fixed bottom-0 left-0 right-0 bg-white shadow-[0_-2px_10px_rgba(0,0,0,0.1)] p-2 z-20 border-t">
             <div class="container mx-auto flex items-center justify-between">
                <div class="font-bold text-lg"><?php echo format_price($final_total); ?></div>
                <a href="checkout.php" class="w-1/2 bg-[#ff9f00] text-white text-center font-bold py-3 px-4 rounded-sm hover:bg-yellow-600">Place Order</a>
             </div>
        </div>
    <?php endif; ?>
</main>
<script>
    async function updateCart(cartItemId, quantity) {
        showLoader();
        const formData = new FormData();
        formData.append('action', 'update_cart');
        formData.append('cart_item_id', cartItemId);
        formData.append('quantity', quantity);
        try {
            const response = await fetch('cart.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { location.reload(); } else { showToast(result.message, false); hideLoader(); }
        } catch(e) { console.error(e); hideLoader(); }
    }
    
    async function removeFromCart(cartItemId) {
        if (!confirm('Are you sure you want to remove this item?')) return;
        showLoader();
        const formData = new FormData();
        formData.append('action', 'remove_from_cart');
        formData.append('cart_item_id', cartItemId);
        try {
            const response = await fetch('cart.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { location.reload(); } else { showToast(result.message, false); hideLoader(); }
        } catch(e) { console.error(e); hideLoader(); }
    }

    async function applyCoupon() {
        showLoader();
        const code = document.getElementById('coupon-code').value;
        const formData = new FormData();
        formData.append('action', 'apply_coupon');
        formData.append('code', code);
        try {
            const response = await fetch('cart.php', { method: 'POST', body: formData });
            const result = await response.json();
            const msgEl = document.getElementById('coupon-message');
            msgEl.textContent = result.message;
            msgEl.className = 'text-sm mt-2 ' + (result.success ? 'text-green-600' : 'text-red-600');
            if (result.success) setTimeout(() => location.reload(), 500);
        } catch(e) {
            console.error(e);
        } finally {
            hideLoader();
        }
    }
</script>
<?php
$hide_bottom_nav = true; // Hide default nav as we have a custom sticky footer
require_once 'common/bottom.php';
?>