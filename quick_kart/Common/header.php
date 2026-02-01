<?php
$wishlist_count = 0;
if (is_user_logged_in()) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT COUNT(id) as count FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $wishlist_count = $result['count'];
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?php echo isset($page_title) ? $page_title : 'STAY RAW'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #1a1a1a;
            --primary-text: #333333;
            --accent-gold: #d4af37;
            --background-light: #f9f9f9;
            --border-color: #e5e5e5;
        }
        body {
            background-color: var(--background-light);
            font-family: 'Lato', sans-serif;
            color: var(--primary-text);
            -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        h1, h2, h3, h4, h5, h6, .font-heading {
            font-family: 'Poppins', sans-serif;
        }
        /* Custom scrollbar for webkit browsers */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Custom Swiper Styles */
        #banner-swiper {
            --swiper-pagination-color: var(--primary-dark);
            --swiper-pagination-bullet-inactive-color: #d1d5db; /* Tailwind gray-300 */
            --swiper-pagination-bullet-inactive-opacity: 1;
        }
    </style>
</head>
<body class="leading-normal tracking-normal">
    <div class="pb-24"> <!-- Padding bottom to avoid overlap with bottom nav -->
        <!-- Top Navigation -->
        <header class="bg-white shadow-sm sticky top-0 z-40 border-b border-gray-200">
            <div class="container mx-auto px-4 py-3 flex items-center gap-4">
                <!-- Hamburger and Logo -->
                <div class="flex items-center gap-4">
                    <button id="sidebar-toggle" aria-label="Open menu" class="focus:outline-none md:hidden p-2 text-gray-800">
                        <i class="fas fa-bars text-xl" aria-hidden="true"></i>
                    </button>
                    <div class="text-2xl font-bold tracking-wider text-gray-900 font-heading">
                        <a href="index.php">STAY RAW</a>
                    </div>
                </div>
                <!-- Search Bar -->
                <div class="flex-grow relative">
                    <form action="product.php" method="GET" class="relative flex-grow flex items-center">
                         <input type="search" id="live-search-input" name="search" placeholder="Search for products..." class="w-full py-2 pl-10 pr-4 text-gray-700 bg-gray-100 border-transparent rounded-full focus:outline-none focus:ring-2 focus:ring-gray-800 focus:border-transparent text-sm">
                         <button type="submit" aria-label="Search" class="absolute inset-y-0 left-0 px-3 text-gray-500"><i class="fas fa-search" aria-hidden="true"></i></button>
                    </form>
                    <div id="live-search-results" class="absolute top-full left-0 right-0 bg-white shadow-lg rounded-b-md hidden z-50"></div>
                </div>
                <!-- Icons -->
                <div class="flex items-center gap-5">
                    <a href="wishlist.php" aria-label="View your wishlist" class="relative text-gray-700 hover:text-gray-900">
                        <i class="fas fa-heart text-2xl" aria-hidden="true"></i>
                        <?php if ($wishlist_count > 0): ?>
                        <span class="absolute -top-1 -right-2 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center font-sans"><?php echo $wishlist_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="cart.php" aria-label="View your shopping cart" class="relative text-gray-700 hover:text-gray-900">
                        <i class="fas fa-shopping-bag text-2xl" aria-hidden="true"></i>
                        <?php $cart_item_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>
                        <span id="cart-item-count" class="absolute -top-1 -right-2 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center font-sans <?php if ($cart_item_count == 0) echo 'hidden'; ?>">
                            <?php echo $cart_item_count; ?></span>
                    </a>
                </div>
            </div>
        </header>