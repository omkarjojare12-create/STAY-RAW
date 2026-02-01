    </div> <!-- End main content wrapper -->

    <!-- Bottom Navigation -->
    <?php if (!isset($hide_bottom_nav) || !$hide_bottom_nav): 
        $current_page = basename($_SERVER['PHP_SELF']);
        $active_class = 'text-gray-900';
        $inactive_class = 'text-gray-500';
    ?>
    <nav class="fixed bottom-0 left-0 right-0 bg-white/80 backdrop-blur-sm shadow-lg z-30 border-t border-gray-200">
        <div class="flex justify-around max-w-lg mx-auto">
            <a href="index.php" class="flex-1 text-center py-2 transition-colors <?php echo $current_page == 'index.php' ? $active_class : $inactive_class; ?>">
                <i class="fas fa-home text-xl"></i>
                <span class="block text-xs font-medium font-heading">Home</span>
            </a>
             <a href="wishlist.php" class="flex-1 text-center py-2 transition-colors <?php echo $current_page == 'wishlist.php' ? $active_class : $inactive_class; ?>">
                <i class="fas fa-heart text-xl"></i>
                <span class="block text-xs font-medium font-heading">Wishlist</span>
            </a>
            <a href="order.php" class="flex-1 text-center py-2 transition-colors <?php echo $current_page == 'order.php' ? $active_class : $inactive_class; ?>">
                <i class="fas fa-box-open text-xl"></i>
                <span class="block text-xs font-medium font-heading">Orders</span>
            </a>
            <a href="cart.php" class="flex-1 text-center py-2 transition-colors <?php echo $current_page == 'cart.php' ? $active_class : $inactive_class; ?>">
                 <i class="fas fa-shopping-bag text-xl"></i>
                <span class="block text-xs font-medium font-heading">Cart</span>
            </a>
            <a href="profile.php" class="flex-1 text-center py-2 transition-colors <?php echo $current_page == 'profile.php' ? $active_class : $inactive_class; ?>">
                <i class="fas fa-user-circle text-xl"></i>
                <span class="block text-xs font-medium font-heading">Profile</span>
            </a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Loading Modal -->
    <div id="loading-modal" class="fixed inset-0 bg-black bg-opacity-30 z-50 hidden items-center justify-center">
        <div class="p-5 rounded-lg flex items-center justify-center flex-col">
            <div class="loader ease-linear rounded-full border-4 border-t-4 border-gray-200 h-12 w-12"></div>
            <style>.loader { border-top-color: var(--primary-dark); animation: spinner 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite; } @keyframes spinner { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div id="toast-notification" class="fixed top-5 right-5 bg-gray-900 text-white px-6 py-3 rounded-lg shadow-lg transform translate-x-[120%] transition-transform duration-300 ease-in-out z-50">
        <p id="toast-message"></p>
    </div>

    <!-- Main App Scripts -->
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Sidebar toggle logic
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebar-overlay');

            function openSidebar() {
                if (!sidebar || !sidebarOverlay) return;
                sidebar.classList.remove('-translate-x-full');
                sidebarOverlay.classList.remove('hidden');
            }
            function closeSidebar() {
                if (!sidebar || !sidebarOverlay) return;
                sidebar.classList.add('-translate-x-full');
                sidebarOverlay.classList.add('hidden');
            }

            if(sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
            if(sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
            
            // Live Search logic
            const searchInput = document.getElementById('live-search-input');
            const searchResults = document.getElementById('live-search-results');
            let searchTimeout;

            if(searchInput && searchResults) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    const query = searchInput.value;
                    if (query.length < 2) {
                        searchResults.innerHTML = '';
                        searchResults.classList.add('hidden');
                        return;
                    }
                    searchTimeout = setTimeout(async () => {
                        const formData = new FormData();
                        formData.append('query', query);
                        try {
                            const response = await fetch('live_search.php', { method: 'POST', body: formData });
                            const products = await response.json();
                            
                            searchResults.innerHTML = '';
                            if (products.length > 0) {
                                products.forEach(p => {
                                    const item = document.createElement('a');
                                    item.href = `product_detail.php?id=${p.id}`;
                                    item.className = 'flex items-center gap-3 p-3 hover:bg-gray-100 border-b last:border-b-0';
                                    item.innerHTML = `
                                        <img src="${p.image ? 'uploads/' + p.image : 'https://picsum.photos/50'}" class="w-10 h-10 rounded-md object-cover">
                                        <span class="text-sm font-medium text-gray-700">${p.name}</span>
                                    `;
                                    searchResults.appendChild(item);
                                });
                                searchResults.classList.remove('hidden');
                            } else {
                                searchResults.classList.add('hidden');
                            }
                        } catch(e) { console.error(e); }
                    }, 300);
                });
                
                document.addEventListener('click', (e) => {
                    if (!searchInput.contains(e.target)) {
                        searchResults.classList.add('hidden');
                    }
                });
            }
        });
        
        // --- GLOBAL HELPER FUNCTIONS ---
        const loadingModal = document.getElementById('loading-modal');
        function showLoader() {
            if(loadingModal) loadingModal.classList.replace('hidden', 'flex');
        }
        function hideLoader() {
            if(loadingModal) loadingModal.classList.replace('flex', 'hidden');
        }

        const toast = document.getElementById('toast-notification');
        const toastMessage = document.getElementById('toast-message');
        function showToast(message, isSuccess = true) {
            if(!toast || !toastMessage) return;
            toastMessage.textContent = message;
            toast.style.backgroundColor = isSuccess ? '#28a745' : '#dc3545'; // Green for success, Red for error
            toast.classList.remove('translate-x-[120%]');
            setTimeout(() => {
                toast.classList.add('translate-x-[120%]');
            }, 3000);
        }

        async function toggleWishlist(button, productId) {
            showLoader();
            const formData = new FormData();
            formData.append('action', 'toggle_wishlist');
            formData.append('product_id', productId);
            try {
                const response = await fetch('wishlist.php', { method: 'POST', body: formData });
                const result = await response.json();
                if(result.login_required) {
                    window.location.href = 'login.php';
                    return;
                }
                if(result.success) {
                    const icon = button.querySelector('i');
                    if(result.added) {
                        icon.classList.replace('far', 'fas');
                        button.classList.add('text-red-500');
                    } else {
                        icon.classList.replace('fas', 'far');
                         button.classList.remove('text-red-500');
                    }
                }
                showToast(result.message, result.success);
            } catch(e) {
                console.error(e);
            } finally {
                hideLoader();
            }
        }
        
        function renderRecentlyViewed(containerId) {
            const container = document.getElementById(containerId);
            if (!container) return;
            
            const recentlyViewed = JSON.parse(localStorage.getItem('recentlyViewed') || '[]');
            const currentProductId = parseInt(container.dataset.productId, 10);
            
            // Filter out the current product if we are on its detail page
            const itemsToShow = recentlyViewed.filter(item => item.id !== currentProductId);

            if (itemsToShow.length > 0) {
                container.style.display = 'block';
                const grid = container.querySelector('.recently-viewed-grid');
                grid.innerHTML = '';
                itemsToShow.forEach(item => {
                    grid.innerHTML += `
                        <a href="product_detail.php?id=${item.id}" class="flex-shrink-0 w-32">
                            <div class="bg-white rounded-md border border-gray-200 overflow-hidden">
                                <img src="${item.image}" alt="${item.name}" class="w-full h-24 object-cover">
                                <div class="p-2">
                                    <p class="text-xs font-semibold truncate text-gray-700">${item.name}</p>
                                    <p class="text-sm font-bold text-black">${'&#' + '8377;'}${parseFloat(item.price).toFixed(2)}</p>
                                </div>
                            </div>
                        </a>
                    `;
                });
            }
        }

        async function addToCart(productId, quantity, button, size = null) {
            showLoader();
            const formData = new FormData();
            formData.append('action', 'add_to_cart');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            if (size) {
                 formData.append('size', size);
            }

            try {
                const response = await fetch('cart.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    const cartCountEl = document.getElementById('cart-item-count');
                    if(cartCountEl) {
                        cartCountEl.textContent = result.cart_item_count;
                        cartCountEl.classList.remove('hidden');
                    }
                }
                showToast(result.message, result.success);
            } catch (e) {
                console.error(e);
                showToast('An error occurred.', false);
            } finally {
                hideLoader();
            }
        }
    </script>

    <!-- Vercel Speed Insights -->
    <script>
        window.si = window.si || function () { (window.siq = window.siq || []).push(arguments); };
    </script>
    <script defer src="/_vercel/speed-insights/script.js"></script>
</body>
</html>