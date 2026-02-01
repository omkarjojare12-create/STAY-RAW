<?php
$page_title = "Dashboard";
require_once 'common/header.php';

// Fetch stats
$total_users = $conn->query("SELECT COUNT(id) as count FROM users")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(id) as count FROM orders")->fetch_assoc()['count'];
$total_products = $conn->query("SELECT COUNT(id) as count FROM products")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_amount) as sum FROM orders WHERE status = 'Delivered'")->fetch_assoc()['sum'];
$returned_orders = $conn->query("SELECT COUNT(id) as count FROM orders WHERE status = 'Returned'")->fetch_assoc()['count'];
$stock_notifications = $conn->query("SELECT COUNT(id) as count FROM stock_notifications WHERE notified_at IS NULL")->fetch_assoc()['count'];

// Data for Revenue Chart (Last 7 days)
$revenue_data = [];
$revenue_labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $revenue_labels[] = date('M d', strtotime($date));
    $query = "SELECT SUM(total_amount) as daily_sum FROM orders WHERE status = 'Delivered' AND DATE(created_at) = '$date'";
    $result = $conn->query($query)->fetch_assoc();
    $revenue_data[] = $result['daily_sum'] ?? 0;
}

// Data for Top Selling Products
$top_products_query = $conn->query("
    SELECT p.name, SUM(oi.quantity) as total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$top_products_labels = [];
$top_products_data = [];
while($row = $top_products_query->fetch_assoc()) {
    $top_products_labels[] = $row['name'];
    $top_products_data[] = $row['total_sold'];
}

?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
    <!-- Total Users Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Total Users</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_users; ?></p>
        </div>
        <div class="bg-blue-100 text-blue-500 p-3 rounded-full"><i class="fas fa-users fa-2x"></i></div>
    </div>
    <!-- Total Orders Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Total Orders</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_orders; ?></p>
        </div>
        <div class="bg-yellow-100 text-yellow-500 p-3 rounded-full"><i class="fas fa-shopping-cart fa-2x"></i></div>
    </div>
    <!-- Total Revenue Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Total Revenue</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo format_price($total_revenue ?? 0); ?></p>
        </div>
        <div class="bg-green-100 text-green-500 p-3 rounded-full"><i class="fas fa-rupee-sign fa-2x"></i></div>
    </div>
    <!-- Active Products Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Active Products</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_products; ?></p>
        </div>
        <div class="bg-indigo-100 text-indigo-500 p-3 rounded-full"><i class="fas fa-box-open fa-2x"></i></div>
    </div>
     <!-- Returned Orders Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Returned Orders</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $returned_orders; ?></p>
        </div>
        <div class="bg-purple-100 text-purple-500 p-3 rounded-full"><i class="fas fa-undo fa-2x"></i></div>
    </div>
    <!-- Stock Notifications Card -->
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500">Stock Notifications</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stock_notifications; ?></p>
        </div>
        <div class="bg-pink-100 text-pink-500 p-3 rounded-full"><i class="fas fa-bell fa-2x"></i></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
    <!-- Revenue Chart -->
    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">Revenue (Last 7 Days)</h2>
        <canvas id="revenueChart"></canvas>
    </div>
    <!-- Top Products Chart -->
    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">Top 5 Selling Products</h2>
        <canvas id="topProductsChart"></canvas>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($revenue_labels); ?>,
            datasets: [{
                label: 'Revenue',
                data: <?php echo json_encode($revenue_data); ?>,
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderColor: 'rgba(79, 70, 229, 1)',
                borderWidth: 2,
                tension: 0.3
            }]
        },
        options: { scales: { y: { beginAtZero: true } } }
    });

    // Top Products Chart
    const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
    new Chart(topProductsCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($top_products_labels); ?>,
            datasets: [{
                label: 'Units Sold',
                data: <?php echo json_encode($top_products_data); ?>,
                backgroundColor: 'rgba(219, 39, 119, 0.7)',
                borderColor: 'rgba(219, 39, 119, 1)',
                borderWidth: 1
            }]
        },
        options: { indexAxis: 'y', scales: { x: { beginAtZero: true } } }
    });
});
</script>

<?php
require_once 'common/bottom.php';
?>