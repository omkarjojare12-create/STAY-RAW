<!-- Sidebar -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden md:hidden"></div>
<aside id="sidebar" class="fixed top-0 left-0 w-64 h-full bg-white shadow-xl z-50 transform -translate-x-full transition-transform duration-300 ease-in-out md:hidden">
    <div class="p-4 bg-white border-b">
        <h2 class="text-2xl font-bold text-gray-800">STAY RAW</h2>
    </div>
    <nav class="mt-4">
        <a href="index.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-home w-6 text-center text-gray-500"></i>
            <span class="ml-3">Home</span>
        </a>
        <a href="product.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-store w-6 text-center text-gray-500"></i>
            <span class="ml-3">All Products</span>
        </a>
        <a href="wishlist.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-heart w-6 text-center text-gray-500"></i>
            <span class="ml-3">Wishlist</span>
        </a>
        <a href="order.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-box w-6 text-center text-gray-500"></i>
            <span class="ml-3">My Orders</span>
        </a>
        <a href="cart.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-shopping-cart w-6 text-center text-gray-500"></i>
            <span class="ml-3">My Cart</span>
        </a>
        <a href="profile.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-user-circle w-6 text-center text-gray-500"></i>
            <span class="ml-3">Profile</span>
        </a>
        <hr class="my-2">
        <?php if (is_admin_logged_in()): ?>
        <a href="admin/index.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-user-shield w-6 text-center text-gray-500"></i>
            <span class="ml-3">Admin Panel</span>
        </a>
        <hr class="my-2">
        <?php endif; ?>
        <?php if (is_user_logged_in()): ?>
        <a href="profile.php?action=logout" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-sign-out-alt w-6 text-center text-gray-500"></i>
            <span class="ml-3">Logout</span>
        </a>
        <?php else: ?>
        <a href="login.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-gray-100">
            <i class="fas fa-sign-in-alt w-6 text-center text-gray-500"></i>
            <span class="ml-3">Login / Sign Up</span>
        </a>
        <?php endif; ?>
    </nav>
</aside>