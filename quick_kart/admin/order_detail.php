<?php
$page_title = "Order Details";
require_once '../common/config.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id == 0) {
    header('Location: order.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'update_status') {
        $status = $_POST['status'];
        
        $conn->begin_transaction();
        try {
            // For 'Returned' or 'Cancelled' status, handle restocking logic.
            if ($status === 'Returned' || $status === 'Cancelled') {
                // Lock the row to prevent race conditions, and check if stock has already been restored.
                $check_stmt = $conn->prepare("SELECT stock_restored_on_return FROM orders WHERE id = ? FOR UPDATE");
                $check_stmt->bind_param("i", $order_id);
                $check_stmt->execute();
                $order_data = $check_stmt->get_result()->fetch_assoc();
                $check_stmt->close();

                // Only restock if the order exists and it hasn't been restored before.
                if ($order_data && !$order_data['stock_restored_on_return']) {
                    $items_to_restock_stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    $items_to_restock_stmt->bind_param("i", $order_id);
                    $items_to_restock_stmt->execute();
                    $items_to_restock = $items_to_restock_stmt->get_result();
                    $items_to_restock_stmt->close();

                    $update_stock_stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                    while ($item = $items_to_restock->fetch_assoc()) {
                        $update_stock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                        $update_stock_stmt->execute();
                    }
                    $update_stock_stmt->close();

                    // Atomically update the status and mark that stock has been restored.
                    $mark_restored_stmt = $conn->prepare("UPDATE orders SET status = ?, stock_restored_on_return = 1 WHERE id = ?");
                    $mark_restored_stmt->bind_param("si", $status, $order_id);
                    $mark_restored_stmt->execute();
                    $mark_restored_stmt->close();
                } else {
                     // If stock was already restored, or order data not found, just update the status without restocking.
                    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
                    $stmt->bind_param("si", $status, $order_id);
                    $stmt->execute();
                    $stmt->close();
                }
            } else {
                 // For any other status (Placed, Dispatched, Delivered), just update the status.
                 // We do not modify the stock_restored_on_return flag here. This allows an admin to revert a
                 // cancellation/return, but the flag will correctly prevent a double-stocking if it's cancelled/returned again.
                $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $status, $order_id);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Status updated successfully!']);

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . $e->getMessage()]);
        }
    } elseif ($action === 'delete_order') {
        $conn->begin_transaction();
        try {
            // Check if stock needs to be restored
            $check_stmt = $conn->prepare("SELECT stock_restored_on_return FROM orders WHERE id = ? FOR UPDATE");
            $check_stmt->bind_param("i", $order_id);
            $check_stmt->execute();
            $order_data = $check_stmt->get_result()->fetch_assoc();
            $check_stmt->close();

            // Restock items if they haven't been restocked already
            if ($order_data && !$order_data['stock_restored_on_return']) {
                $items_stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                $items_stmt->bind_param("i", $order_id);
                $items_stmt->execute();
                $items_to_restock = $items_stmt->get_result();
                $items_stmt->close();

                $stock_stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                while ($item = $items_to_restock->fetch_assoc()) {
                    $stock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                    $stock_stmt->execute();
                }
                $stock_stmt->close();
            }

            // Delete the order (order_items are deleted by CASCADE)
            $delete_stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
            $delete_stmt->bind_param("i", $order_id);
            $delete_stmt->execute();
            
            if ($delete_stmt->affected_rows > 0) {
                 $conn->commit();
                 echo json_encode(['success' => true, 'message' => 'Order permanently deleted.']);
            } else {
                throw new Exception("Order not found or already deleted.");
            }
            $delete_stmt->close();

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to delete order: ' . $e->getMessage()]);
        }
    }
    exit;
}

require_once 'common/header.php';

// Fetch order details with a LEFT JOIN to accommodate guest orders
$order_stmt = $conn->prepare("
    SELECT o.*, u.name, u.email, u.phone 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "<div class='p-4'>Order not found.</div>";
    require_once 'common/bottom.php';
    exit;
}

// Fetch order items
$items_stmt = $conn->prepare("SELECT oi.*, p.name as product_name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items = $items_stmt->get_result();

$statuses = ['Placed', 'Dispatched', 'Delivered', 'Cancelled', 'Returned'];

// Determine customer details
$customer_name = $order['user_id'] ? $order['name'] : ($order['guest_name'] ?? 'Guest');
$customer_email = $order['user_id'] ? $order['email'] : ($order['guest_email'] ?? 'N/A');
$customer_phone = $order['user_id'] ? $order['phone'] : 'N/A';
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-xl font-semibold mb-4">Order #<?php echo $order['id']; ?> Items</h3>
            <div class="space-y-4">
                <?php while($item = $items->fetch_assoc()): ?>
                <div class="flex items-center space-x-4 border-b pb-4">
                    <img src="<?php echo $item['image'] ? '../uploads/'.$item['image'] : 'https://picsum.photos/100'; ?>" class="w-20 h-20 rounded object-cover">
                    <div class="flex-1">
                        <p class="font-semibold"><?php echo htmlspecialchars($item['product_name']); ?></p>
                        <?php if (!empty($item['size'])): ?>
                            <p class="text-sm text-gray-500 font-medium">Size: <?php echo htmlspecialchars($item['size']); ?></p>
                        <?php endif; ?>
                        <p class="text-sm text-gray-600">Qty: <?php echo $item['quantity']; ?> x <?php echo format_price($item['price']); ?></p>
                    </div>
                    <p class="font-bold"><?php echo format_price($item['quantity'] * $item['price']); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-right mt-4">
                <p class="text-lg font-bold">Total: <?php echo format_price($order['total_amount']); ?></p>
            </div>
        </div>
    </div>
    <div>
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-xl font-semibold mb-4">Customer & Shipping</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($customer_name); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($customer_email); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer_phone); ?></p>
            <p class="mt-2"><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-md mt-6">
            <h3 class="text-xl font-semibold mb-4">Update Status</h3>
            <select id="status-select" class="w-full p-2 border rounded-md">
                <?php foreach($statuses as $status): ?>
                <option value="<?php echo $status; ?>" <?php if($order['status'] == $status) echo 'selected'; ?>><?php echo $status; ?></option>
                <?php endforeach; ?>
            </select>
            <button id="update-status-btn" onclick="updateStatus()" class="w-full mt-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50">Update</button>
        </div>
        
        <!-- Danger Zone -->
        <div class="bg-white p-6 rounded-lg shadow-md mt-6 border-t-4 border-red-500">
            <h3 class="text-xl font-semibold mb-4 text-red-700">Danger Zone</h3>
            <p class="text-sm text-gray-600 mb-4">Deleting this order is permanent and cannot be undone. This will also restock the items from this order if they haven't been restocked already.</p>
            <button onclick="deleteOrder()" class="w-full mt-4 py-2 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700">
                <i class="fas fa-trash-alt"></i> Delete This Order
            </button>
        </div>
    </div>
</div>
<script>
async function updateStatus() {
    const statusSelect = document.getElementById('status-select');
    const updateBtn = document.getElementById('update-status-btn');
    const status = statusSelect.value;
    
    if (!confirm(`Are you sure you want to change the status to "${status}"?`)) return;

    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('status', status);

    const originalBtnText = updateBtn.innerHTML;
    updateBtn.disabled = true;
    updateBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Updating...`;

    try {
        const response = await fetch('order_detail.php?id=<?php echo $order_id; ?>', { method: 'POST', body: formData });
        const result = await response.json();
        
        alert(result.message);
        if (result.success) {
            location.reload();
        }
    } catch (error) {
        console.error('Update status failed:', error);
        alert('An error occurred while updating the status.');
    } finally {
        updateBtn.disabled = false;
        updateBtn.innerHTML = originalBtnText;
    }
}

async function deleteOrder() {
    if (!confirm('DANGER: This action is permanent and cannot be undone.\n\nAre you absolutely sure you want to delete this order?')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete_order');

    showLoader();

    try {
        const response = await fetch('order_detail.php?id=<?php echo $order_id; ?>', { method: 'POST', body: formData });
        const result = await response.json();
        
        hideLoader();
        alert(result.message);

        if (result.success) {
            window.location.href = 'order.php'; // Redirect to the orders list
        }
    } catch (error) {
        hideLoader();
        console.error('Delete order failed:', error);
        alert('An error occurred while deleting the order.');
    }
}
</script>
<?php require_once 'common/bottom.php'; ?>