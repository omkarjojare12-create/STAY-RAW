<?php
$page_title = "Orders";
require_once 'common/header.php';

$orders_result = $conn->query("
    SELECT 
        o.id, 
        o.total_amount, 
        o.status, 
        o.created_at, 
        COALESCE(u.name, o.guest_name, 'Guest') as user_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
");
?>
<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-xl font-semibold mb-4">All Orders</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-100">
                    <th class="p-3">Order ID</th>
                    <th class="p-3">User</th>
                    <th class="p-3">Amount</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Date</th>
                    <th class="p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($orders_result->num_rows > 0): ?>
                <?php while($order = $orders_result->fetch_assoc()): ?>
                <tr class="border-b">
                    <td class="p-3">#<?php echo $order['id']; ?></td>
                    <td class="p-3"><?php echo htmlspecialchars($order['user_name']); ?></td>
                    <td class="p-3"><?php echo format_price($order['total_amount']); ?></td>
                    <td class="p-3">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            <?php 
                                switch($order['status']){
                                    case 'Placed': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'Dispatched': echo 'bg-yellow-100 text-yellow-800'; break;
                                    case 'Delivered': echo 'bg-green-100 text-green-800'; break;
                                    case 'Cancelled': echo 'bg-red-100 text-red-800'; break;
                                    case 'Returned': echo 'bg-purple-100 text-purple-800'; break;
                                }
                            ?>">
                            <?php echo $order['status']; ?>
                        </span>
                    </td>
                    <td class="p-3"><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></td>
                    <td class="p-3">
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="text-indigo-500 hover:text-indigo-700">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" class="p-3 text-center text-gray-500">No orders found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'common/bottom.php'; ?>