<?php
require_once 'common/config.php';

// Redirect only if cart is empty. Login is now optional.
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$is_logged_in = is_user_logged_in();
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$user = [];

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = $_POST['address'] ?? '';
    
    if (empty($address)) {
        $error = "Shipping address is required.";
    } else {
        $conn->begin_transaction();
        try {
            // Guest details from form, if not logged in
            $guest_name = !$is_logged_in ? ($_POST['guest_name'] ?? '') : null;
            $guest_email = !$is_logged_in ? ($_POST['guest_email'] ?? '') : null;

            if (!$is_logged_in && (empty($guest_name) || empty($guest_email))) {
                throw new Exception("Name and email are required for guest checkout.");
            }

            // Calculate total amount from server side to prevent manipulation
            $total_amount = 0;
            $product_ids = [];
            foreach ($_SESSION['cart'] as $cart_item) {
                $product_ids[] = $cart_item['product_id'];
            }
            $product_ids = array_unique($product_ids);

            if (empty($product_ids)) {
                throw new Exception("Your cart appears to be empty.");
            }

            $ids_string = implode(',', array_map('intval', $product_ids));
            $sql = "SELECT id, price, stock FROM products WHERE id IN ($ids_string)";
            $result = $conn->query($sql);
            $products_in_db = [];
            while($row = $result->fetch_assoc()) {
                $products_in_db[$row['id']] = $row;
            }

            foreach ($_SESSION['cart'] as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                 if(!isset($products_in_db[$product_id]) || $products_in_db[$product_id]['stock'] < $quantity) {
                    throw new Exception("Product #$product_id is out of stock or does not exist.");
                }
                $total_amount += $products_in_db[$product_id]['price'] * $quantity;
            }

            // Calculate GST
            $gst_amount = $total_amount * 0.05;

            // Apply coupon if it exists and is valid
            $discount_amount = 0;
            $coupon_code = null;
            if (isset($_SESSION['coupon'])) {
                $coupon = $_SESSION['coupon'];
                $stmt_coupon = $conn->prepare("SELECT * FROM coupons WHERE id = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())");
                $stmt_coupon->bind_param("i", $coupon['id']);
                $stmt_coupon->execute();
                $valid_coupon = $stmt_coupon->get_result()->fetch_assoc();
                
                if ($valid_coupon) {
                    if ($valid_coupon['discount_type'] == 'percent') {
                        $discount_amount = ($total_amount * $valid_coupon['value']) / 100;
                    } else {
                        $discount_amount = $valid_coupon['value'];
                    }
                    $coupon_code = $valid_coupon['code'];
                }
                $stmt_coupon->close();
            }

            // Calculate final total
            $final_total = max(0, $total_amount - $discount_amount + $gst_amount);

            // Insert into orders table with final calculated amounts
            if ($is_logged_in) {
                $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, coupon_code, discount_amount, gst_amount) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssdd", $user_id, $final_total, $address, $coupon_code, $discount_amount, $gst_amount);
            } else {
                $stmt = $conn->prepare("INSERT INTO orders (user_id, guest_name, guest_email, total_amount, shipping_address, coupon_code, discount_amount, gst_amount) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdssdd", $guest_name, $guest_email, $final_total, $address, $coupon_code, $discount_amount, $gst_amount);
            }
            $stmt->execute();
            $order_id = $stmt->insert_id;
            $stmt->close();

            // Insert into order_items table and update stock
            $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, size) VALUES (?, ?, ?, ?, ?)");
            $stock_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($_SESSION['cart'] as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $size = $item['size'];
                $price = $products_in_db[$product_id]['price'];
                $item_stmt->bind_param("iiids", $order_id, $product_id, $quantity, $price, $size);
                $item_stmt->execute();

                $stock_stmt->bind_param("ii", $quantity, $product_id);
                $stock_stmt->execute();
            }
            $item_stmt->close();
            $stock_stmt->close();
            
            $conn->commit();

            // Clear the cart and coupon, then redirect
            unset($_SESSION['cart']);
            unset($_SESSION['coupon']);
            header('Location: order.php?success=1');
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Order placement failed: " . $e->getMessage();
        }
    }
}

// If logged in, fetch user details for autofill
if ($is_logged_in) {
    $stmt = $conn->prepare("SELECT name, phone, email, address FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$page_title = "Checkout";
require_once 'common/header.php';
require_once 'common/sidebar.php';
?>

<main class="container mx-auto p-4">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Checkout</h1>

    <form method="POST" class="bg-white p-6 rounded-lg shadow-md space-y-6">
        <?php if (isset($error)): ?>
            <div class="p-3 bg-red-100 text-red-700 rounded-md"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($is_logged_in): ?>
            <div>
                <h2 class="text-lg font-semibold mb-2">Shipping Information</h2>
                <div class="p-4 border rounded-md bg-gray-50 text-gray-700">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                </div>
            </div>
        <?php else: ?>
            <div>
                <div class="flex justify-between items-baseline">
                    <h2 class="text-lg font-semibold">Contact Information</h2>
                    <p class="text-sm">Already have an account? <a href="login.php" class="text-orange-500 font-medium hover:underline">Log In</a></p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                    <div>
                        <label for="guest_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                        <input type="text" id="guest_name" name="guest_name" required class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                    </div>
                    <div>
                        <label for="guest_email" class="block text-sm font-medium text-gray-700">Email Address</label>
                        <input type="email" id="guest_email" name="guest_email" required class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div>
            <label for="address" class="block text-sm font-medium text-gray-700">Shipping Address</label>
            <textarea id="address" name="address" rows="3" required class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500"><?php echo $is_logged_in ? htmlspecialchars($user['address']) : ''; ?></textarea>
        </div>

        <div>
            <h2 class="text-lg font-semibold mb-2">Payment Method</h2>
            <div class="p-4 border rounded-md bg-gray-50">
                <p class="font-semibold"><i class="fas fa-money-bill-wave"></i> Cash on Delivery (COD)</p>
                <p class="text-sm text-gray-600">Pay with cash upon delivery of your order.</p>
            </div>
        </div>
        
        <button type="submit" class="w-full bg-orange-500 text-white font-bold py-3 px-4 rounded-lg hover:bg-orange-600 transition-colors">
            Place Order
        </button>
    </form>
</main>

<?php
require_once 'common/bottom.php';
?>