<?php
$page_title = "My Orders";
require_once 'common/config.php';
if (!is_user_logged_in()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle AJAX request for returning an order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

    if ($action === 'return_order') {
        $conn->begin_transaction();
        try {
            // Security check: Lock the row, ensure it belongs to the user, and is eligible for return.
            $order_check_stmt = $conn->prepare("SELECT status, stock_restored_on_return FROM orders WHERE id = ? AND user_id = ? FOR UPDATE");
            $order_check_stmt->bind_param("ii", $order_id, $user_id);
            $order_check_stmt->execute();
            $order_data = $order_check_stmt->get_result()->fetch_assoc();
            $order_check_stmt->close();

            // Check eligibility
            if (!$order_data || $order_data['status'] !== 'Delivered' || $order_data['stock_restored_on_return']) {
                $conn->rollback(); // Rollback transaction before exiting
                echo json_encode(['success' => false, 'message' => 'This order is not eligible for return or has already been processed.']);
                exit;
            }

            // Get order items to restock
            $items_stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $items_stmt->bind_param("i", $order_id);
            $items_stmt->execute();
            $items_to_restock = $items_stmt->get_result();
            $items_stmt->close();

            // Update product stock for each item
            $stock_stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            while ($item = $items_to_restock->fetch_assoc()) {
                $stock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                $stock_stmt->execute();
            }
            $stock_stmt->close();

            // Atomically update order status and mark as stock restored
            $update_order_stmt = $conn->prepare("UPDATE orders SET status = 'Returned', stock_restored_on_return = 1 WHERE id = ?");
            $update_order_stmt->bind_param("i", $order_id);
            $update_order_stmt->execute();
            $update_order_stmt->close();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Return request processed successfully.']);

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Return processing error: " . $e->getMessage()); // Log error for admin
            echo json_encode(['success' => false, 'message' => 'An error occurred while processing your return. Please contact support.']);
        }
    } elseif ($action === 'archive_order') {
        $stmt = $conn->prepare("UPDATE orders SET is_archived = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $order_id, $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Order archived successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Could not archive order.']);
        }
        $stmt->close();
    }
    exit;
}


require_once 'common/header.php';
require_once 'common/sidebar.php';

// Fetch all non-archived orders for the user
$sql = "SELECT o.id, o.total_amount, o.status, o.created_at, 
               oi.quantity, p.name as product_name, p.image as product_image
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.user_id = ? AND o.is_archived = 0
        ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['id'];
    if (!isset($orders[$order_id])) {
        $orders[$order_id] = [
            'id' => $row['id'],
            'total_amount' => $row['total_amount'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }
    $orders[$order_id]['items'][] = [
        'name' => $row['product_name'],
        'image' => $row['product_image'],
        'quantity' => $row['quantity']
    ];
}

$active_orders = array_filter($orders, function($order) {
    return in_array($order['status'], ['Placed', 'Dispatched']);
});
$history_orders = array_filter($orders, function($order) {
    return in_array($order['status'], ['Delivered', 'Cancelled', 'Returned']);
});

function get_status_step($status) {
    switch (strtolower($status)) {
        case 'placed': return 1;
        case 'dispatched': return 2;
        case 'delivered': return 3;
        default: return 0;
    }
}
?>

<main class="container mx-auto p-4">
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-2xl font-bold text-gray-800">My Orders</h1>
        <a href="archived_orders.php" class="text-sm text-blue-600 hover:underline">
            View Archived Orders <i class="fas fa-archive ml-1"></i>
        </a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
        <strong class="font-bold">Success!</strong>
        <span class="block sm:inline">Your order has been placed successfully.</span>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="flex border-b border-gray-200">
        <button id="active-tab" class="px-4 py-2 font-semibold text-orange-500 border-b-2 border-orange-500 focus:outline-none">Active Orders</button>
        <button id="history-tab" class="px-4 py-2 font-semibold text-gray-500 focus:outline-none">Order History</button>
    </div>

    <div id="active-orders" class="space-y-4 mt-4">
        <?php if (empty($active_orders)): ?>
            <p class="text-center text-gray-500 py-8">No active orders.</p>
        <?php else: ?>
            <?php foreach($active_orders as $order): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-bold text-lg">Order #<?php echo $order['id']; ?></p>
                            <p class="text-sm text-gray-500">Placed on <?php echo date('d M Y', strtotime($order['created_at'])); ?></p>
                        </div>
                        <p class="font-bold text-lg text-gray-800"><?php echo format_price($order['total_amount']); ?></p>
                    </div>
                    <div class="mt-4 flex items-center space-x-2">
                         <img src="<?php echo htmlspecialchars($order['items'][0]['image'] ? 'uploads/' . $order['items'][0]['image'] : 'https://picsum.photos/50'); ?>" class="w-12 h-12 rounded-md object-cover">
                         <div>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['items'][0]['name']); ?></p>
                            <?php if(count($order['items']) > 1): ?>
                            <p class="text-sm text-gray-500">+<?php echo count($order['items']) - 1; ?> more item(s)</p>
                            <?php endif; ?>
                         </div>
                    </div>
                </div>
                <!-- Progress Tracker -->
                <?php $current_step = get_status_step($order['status']); ?>
                <div class="px-4 py-5 bg-gray-50 border-t">
                    <div class="relative flex justify-between items-center">
                        <div class="absolute left-0 top-1/2 w-full h-0.5 bg-gray-200 transform -translate-y-1/2"></div>
                        <div class="absolute left-0 top-1/2 h-0.5 bg-orange-500 transform -translate-y-1/2 transition-all duration-500" style="width: <?php echo ($current_step - 1) * 50; ?>%;"></div>
                        
                        <div class="relative z-10 text-center">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center mx-auto <?php echo $current_step >= 1 ? 'bg-orange-500 text-white' : 'bg-gray-200 text-gray-500'; ?>">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <p class="text-xs mt-1 font-semibold <?php echo $current_step >= 1 ? 'text-orange-600' : 'text-gray-500'; ?>">Placed</p>
                        </div>
                        <div class="relative z-10 text-center">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center mx-auto <?php echo $current_step >= 2 ? 'bg-orange-500 text-white' : 'bg-gray-200 text-gray-500'; ?>">
                                <i class="fas fa-truck"></i>
                            </div>
                            <p class="text-xs mt-1 font-semibold <?php echo $current_step >= 2 ? 'text-orange-600' : 'text-gray-500'; ?>">Dispatched</p>
                        </div>
                        <div class="relative z-10 text-center">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center mx-auto <?php echo $current_step >= 3 ? 'bg-orange-500 text-white' : 'bg-gray-200 text-gray-500'; ?>">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <p class="text-xs mt-1 font-semibold <?php echo $current_step >= 3 ? 'text-orange-600' : 'text-gray-500'; ?>">Delivered</p>
                        </div>
                    </div>
                </div>
                
                <?php if ($order['status'] === 'Dispatched'): ?>
                <div class="border-t p-4">
                    <h4 class="font-semibold text-gray-700 mb-2">Track Your Order</h4>
                    <div class="flex items-center justify-between">
                        <div>
                            <?php $tracking_number = 'QK' . $order['id'] . '-' . strtoupper(substr(md5($order['id']), 0, 6)); ?>
                            <p class="text-sm text-gray-500">Tracking Number:</p>
                            <p class="font-mono text-indigo-600 font-semibold"><?php echo $tracking_number; ?></p>
                        </div>
                        <a href="https://track.examplecarrier.com/?id=<?php echo $tracking_number; ?>" target="_blank" class="px-3 py-2 bg-gray-700 text-white text-sm rounded-md hover:bg-gray-800 transition-colors">
                            Track <i class="fas fa-external-link-alt ml-1"></i>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="history-orders" class="hidden space-y-4 mt-4">
       <?php if (empty($history_orders)): ?>
            <p class="text-center text-gray-500 py-8">No past orders.</p>
        <?php else: ?>
            <?php foreach($history_orders as $order): ?>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="font-bold">Order #<?php echo $order['id']; ?></p>
                        <p class="text-sm text-gray-500"><?php echo date('d M Y', strtotime($order['created_at'])); ?></p>
                    </div>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php 
                        switch($order['status']){
                            case 'Delivered': echo 'bg-green-100 text-green-800'; break;
                            case 'Cancelled': echo 'bg-red-100 text-red-800'; break;
                            case 'Returned': echo 'bg-purple-100 text-purple-800'; break;
                        }
                    ?>">
                        <?php echo $order['status']; ?>
                    </span>
                </div>
                <div class="mt-4 flex items-center space-x-2">
                    <img src="<?php echo htmlspecialchars($order['items'][0]['image'] ? 'uploads/' . $order['items'][0]['image'] : 'https://picsum.photos/50'); ?>" class="w-12 h-12 rounded-md object-cover">
                    <div>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['items'][0]['name']); ?></p>
                        <?php if(count($order['items']) > 1): ?>
                        <p class="text-sm text-gray-500">+<?php echo count($order['items']) - 1; ?> more item(s)</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-right mt-2 flex justify-end gap-2">
                    <?php if ($order['status'] === 'Delivered'): ?>
                        <button onclick="returnOrder(<?php echo $order['id']; ?>)" class="px-3 py-1 bg-gray-700 text-white text-sm rounded-md hover:bg-gray-800">
                            Return Order
                        </button>
                    <?php endif; ?>
                     <button onclick="archiveOrder(<?php echo $order['id']; ?>)" class="px-3 py-1 bg-gray-200 text-gray-700 text-sm rounded-md hover:bg-gray-300">
                        Archive
                    </button>
                </div>
                 <?php if ($order['status'] === 'Returned'): ?>
                <div class="border-t mt-4 pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">Return Status</h4>
                     <div class="relative flex justify-between items-center text-sm text-center">
                        <div class="absolute left-0 top-1/2 w-full h-0.5 bg-purple-200 transform -translate-y-1/2"></div>
                        <div class="absolute left-0 top-1/2 h-0.5 bg-purple-500 transform -translate-y-1/2" style="width: 100%;"></div>
                        <div class="relative z-10">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto bg-purple-500 text-white"><i class="fas fa-undo-alt"></i></div>
                            <p class="text-xs mt-1 font-semibold text-purple-600">Return Processed</p>
                        </div>
                         <div class="relative z-10">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto bg-purple-500 text-white"><i class="fas fa-box-check"></i></div>
                            <p class="text-xs mt-1 font-semibold text-purple-600">Item Inspected</p>
                        </div>
                        <div class="relative z-10">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto bg-purple-500 text-white"><i class="fas fa-hand-holding-usd"></i></div>
                            <p class="text-xs mt-1 font-semibold text-purple-600">Refund Completed</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <div class="text-center mt-8">
        <a href="return_policy.php" class="text-sm text-gray-600 hover:text-orange-500 underline">Read our Return Policy</a>
    </div>

</main>
<script>
    const activeTab = document.getElementById('active-tab');
    const historyTab = document.getElementById('history-tab');
    const activeOrders = document.getElementById('active-orders');
    const historyOrders = document.getElementById('history-orders');
    
    activeTab.addEventListener('click', () => {
        activeOrders.classList.remove('hidden');
        historyOrders.classList.add('hidden');
        activeTab.classList.add('text-orange-500', 'border-orange-500');
        historyTab.classList.remove('text-orange-500', 'border-orange-500');
        historyTab.classList.add('text-gray-500');
    });

    historyTab.addEventListener('click', () => {
        historyOrders.classList.remove('hidden');
        activeOrders.classList.add('hidden');
        historyTab.classList.add('text-orange-500', 'border-orange-500');
        activeTab.classList.remove('text-orange-500', 'border-orange-500');
        activeTab.classList.add('text-gray-500');
    });

    async function returnOrder(orderId) {
        if (!confirm('Are you sure you want to return this order?')) {
            return;
        }
        showLoader();
        const formData = new FormData();
        formData.append('action', 'return_order');
        formData.append('order_id', orderId);

        try {
            const response = await fetch('order.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            showToast(result.message, result.success);
            if (result.success) {
                setTimeout(() => location.reload(), 1500);
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('An unexpected error occurred.', false);
        } finally {
            hideLoader();
        }
    }
    
    async function archiveOrder(orderId) {
        if (!confirm('Archiving this order will hide it from your main list. You can view it in the archive. Continue?')) {
            return;
        }
        showLoader();
        const formData = new FormData();
        formData.append('action', 'archive_order');
        formData.append('order_id', orderId);

        try {
            const response = await fetch('order.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            showToast(result.message, result.success);
            if (result.success) {
                setTimeout(() => location.reload(), 1500);
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('An unexpected error occurred.', false);
        } finally {
            hideLoader();
        }
    }
</script>

<?php
require_once 'common/bottom.php';
?>