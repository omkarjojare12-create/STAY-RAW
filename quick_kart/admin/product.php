<?php
$page_title = "Products";
require_once '../common/config.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An error occurred.'];
    $upload_dir = '../uploads/';
    
    // Sanitize and cast all inputs for security and type safety
    $product_id = (int)($_POST['id'] ?? 0);
    $cat_id = (int)($_POST['cat_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $short_description = trim($_POST['short_description'] ?? '');
    $price = (float)($_POST['price'] ?? 0.0);
    $deal_price = (isset($_POST['deal_price']) && $_POST['deal_price'] !== '') ? (float)$_POST['deal_price'] : null;
    $deal_ends_at_raw = !empty($_POST['deal_ends_at']) ? $_POST['deal_ends_at'] : null;
    $deal_ends_at = $deal_ends_at_raw ? str_replace('T', ' ', $deal_ends_at_raw) : null;
    $brand = trim($_POST['brand'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $rating = (float)($_POST['rating'] ?? 0.0);
    $rating_count = (int)($_POST['rating_count'] ?? 0);
    $highlights = trim($_POST['highlights'] ?? '');
    $sizes = trim($_POST['sizes'] ?? '');

    switch ($_POST['action']) {
        case 'add':
            $image_name = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $image_name = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
            $stmt = $conn->prepare("INSERT INTO products (cat_id, name, description, short_description, price, deal_price, deal_ends_at, brand, stock, image, rating, rating_count, highlights, sizes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssddssisdiss", $cat_id, $name, $description, $short_description, $price, $deal_price, $deal_ends_at, $brand, $stock, $image_name, $rating, $rating_count, $highlights, $sizes);
            if ($stmt->execute()) {
                $new_product_id = $stmt->insert_id;
                // Handle additional images
                if (isset($_FILES['additional_images'])) {
                    $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                    foreach ($_FILES['additional_images']['name'] as $key => $name) {
                        if ($_FILES['additional_images']['error'][$key] == 0) {
                            $add_img_name = 'prod_' . $new_product_id . '_' . time() . '_' . basename($name);
                            move_uploaded_file($_FILES['additional_images']['tmp_name'][$key], $upload_dir . $add_img_name);
                            $img_stmt->bind_param("is", $new_product_id, $add_img_name);
                            $img_stmt->execute();
                        }
                    }
                    $img_stmt->close();
                }
                $response = ['success' => true, 'message' => 'Product added successfully!'];
            } else {
                $response['message'] = "Database Error: " . $stmt->error;
            }
            $stmt->close();
            break;
        case 'fetch':
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($data) {
                $img_stmt = $conn->prepare("SELECT id, image_path FROM product_images WHERE product_id = ?");
                $img_stmt->bind_param("i", $product_id);
                $img_stmt->execute();
                $images = $img_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $img_stmt->close();
                $data['additional_images'] = $images;
                $response = ['success' => true, 'data' => $data];
            }
            break;
        case 'update':
            $image_name = $_POST['existing_image'] ?? '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                 if(!empty($image_name) && file_exists($upload_dir . $image_name)) {
                    unlink($upload_dir . $image_name);
                }
                $image_name = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
             // Handle additional images upload
            if (isset($_FILES['additional_images'])) {
                $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                foreach ($_FILES['additional_images']['name'] as $key => $name) {
                    if ($_FILES['additional_images']['error'][$key] == 0) {
                        $add_img_name = 'prod_' . $product_id . '_' . time() . '_' . basename($name);
                        move_uploaded_file($_FILES['additional_images']['tmp_name'][$key], $upload_dir . $add_img_name);
                        $img_stmt->bind_param("is", $product_id, $add_img_name);
                        $img_stmt->execute();
                    }
                }
                $img_stmt->close();
            }
            $stmt = $conn->prepare("UPDATE products SET cat_id=?, name=?, description=?, short_description=?, price=?, deal_price=?, deal_ends_at=?, brand=?, stock=?, image=?, rating=?, rating_count=?, highlights=?, sizes=? WHERE id=?");
            $stmt->bind_param("isssddssisdissi", $cat_id, $name, $description, $short_description, $price, $deal_price, $deal_ends_at, $brand, $stock, $image_name, $rating, $rating_count, $highlights, $sizes, $product_id);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Product updated successfully!'];
            } else {
                 $response['message'] = "Database Error: " . $stmt->error;
            }
            $stmt->close();
            break;
        case 'delete_image':
            $image_id = (int)($_POST['image_id'] ?? 0);
            $fetch_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE id = ?");
            $fetch_stmt->bind_param("i", $image_id);
            $fetch_stmt->execute();
            $img = $fetch_stmt->get_result()->fetch_assoc();
            $fetch_stmt->close();
            if ($img && !empty($img['image_path']) && file_exists($upload_dir . $img['image_path'])) {
                unlink($upload_dir . $img['image_path']);
            }
            $delete_stmt = $conn->prepare("DELETE FROM product_images WHERE id = ?");
            $delete_stmt->bind_param("i", $image_id);
            if ($delete_stmt->execute()) {
                $response = ['success' => true, 'message' => 'Image deleted.'];
            }
            $delete_stmt->close();
            break;
        case 'delete':
            // Delete additional images first
            $img_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
            $img_stmt->bind_param("i", $product_id);
            $img_stmt->execute();
            $images_result = $img_stmt->get_result();
            $img_stmt->close();
            while($img = $images_result->fetch_assoc()) {
                if (!empty($img['image_path']) && file_exists($upload_dir . $img['image_path'])) {
                    unlink($upload_dir . $img['image_path']);
                }
            }
            // Delete main image
            $fetch_stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
            $fetch_stmt->bind_param("i", $product_id);
            $fetch_stmt->execute();
            $prod = $fetch_stmt->get_result()->fetch_assoc();
            $fetch_stmt->close();
            if ($prod && !empty($prod['image']) && file_exists($upload_dir . $prod['image'])) {
                unlink($upload_dir . $prod['image']);
            }
            // Delete product (cascades to product_images)
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Product deleted successfully!'];
            }
            $stmt->close();
            break;
    }
    echo json_encode($response);
    exit;
}

require_once 'common/header.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.cat_id = c.id";
$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " WHERE (p.name LIKE ? OR c.name LIKE ?)";
    $search_term = "%" . $search . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
        <h2 class="text-xl font-semibold">Manage Products</h2>
        <button onclick="openModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-plus"></i> Add Product</button>
    </div>
    
    <form method="GET" action="product.php" class="mb-4">
        <div class="flex">
            <input type="text" name="search" placeholder="Search by name or category..." value="<?php echo htmlspecialchars($search); ?>" class="w-full p-2 border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button type="submit" class="px-4 py-2 bg-gray-700 text-white rounded-r-lg hover:bg-gray-800"><i class="fas fa-search"></i></button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-gray-100">
                    <th class="p-3">Image</th> <th class="p-3">Name</th> <th class="p-3">Category</th> <th class="p-3">Price</th> <th class="p-3">Stock</th><th class="p-3">Rating</th> <th class="p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products && $products->num_rows > 0): ?>
                    <?php while($prod = $products->fetch_assoc()): ?>
                    <tr>
                        <td class="p-2"><img src="<?php echo $prod['image'] ? '../uploads/'.$prod['image'] : 'https://picsum.photos/50'; ?>" class="w-12 h-12 rounded object-cover"></td>
                        <td class="p-2"><?php echo htmlspecialchars($prod['name']); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($prod['category_name']); ?></td>
                        <td class="p-2"><?php echo format_price($prod['price']); ?></td>
                        <td class="p-2"><?php echo $prod['stock']; ?></td>
                        <td class="p-2"><i class="fas fa-star text-yellow-400"></i> <?php echo $prod['rating']; ?></td>
                        <td class="p-2">
                            <button onclick="editProduct(<?php echo $prod['id']; ?>)" class="text-blue-500 hover:text-blue-700 mr-2"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteProduct(<?php echo $prod['id']; ?>)" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="p-4 text-center text-gray-500">No products found. <?php if(!empty($search)) echo "Try a different search term."; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="product-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-screen overflow-y-auto">
        <div class="p-4 border-b flex justify-between items-center">
            <h3 id="modal-title" class="text-lg font-semibold">Add Product</h3>
            <button onclick="closeModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
        </div>
        <form id="product-form" class="p-4 space-y-4">
            <input type="hidden" name="id" id="product-id">
            <input type="hidden" name="action" id="form-action">
            <input type="hidden" name="existing_image" id="existing_image">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label>Name</label><input type="text" name="name" id="name" required class="mt-1 block w-full input-field"></div>
                <div><label>Brand</label><input type="text" name="brand" id="brand" class="mt-1 block w-full input-field"></div>
            </div>
            <div>
                <label>Category</label>
                <select name="cat_id" id="cat_id" required class="mt-1 block w-full input-field">
                    <?php if ($categories) { mysqli_data_seek($categories, 0); while($cat = $categories->fetch_assoc()): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endwhile; } ?>
                </select>
            </div>
             <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label>Price</label><input type="number" name="price" id="price" step="0.01" required class="mt-1 block w-full input-field"></div>
                <div><label>Stock</label><input type="number" name="stock" id="stock" required class="mt-1 block w-full input-field"></div>
            </div>
             <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label>Deal Price (Optional)</label><input type="number" name="deal_price" id="deal_price" step="0.01" class="mt-1 block w-full input-field"></div>
                <div><label>Deal Ends At (Optional)</label><input type="datetime-local" name="deal_ends_at" id="deal_ends_at" class="mt-1 block w-full input-field"></div>
            </div>
             <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label>Rating (0.0 to 5.0)</label><input type="number" name="rating" id="rating" step="0.1" min="0" max="5" value="0" required class="mt-1 block w-full input-field"></div>
                <div><label>Rating Count</label><input type="number" name="rating_count" id="rating_count" value="0" required class="mt-1 block w-full input-field"></div>
            </div>
             <div>
                <label>Sizes (comma-separated, e.g., S,M,L,XL)</label>
                <input type="text" name="sizes" id="sizes" class="mt-1 block w-full input-field">
            </div>
            <div><label>Highlights (One per line)</label><textarea name="highlights" id="highlights" rows="3" class="mt-1 block w-full input-field"></textarea></div>
            <div><label>Short Description (max 255 chars)</label><input type="text" name="short_description" id="short_description" maxlength="255" class="mt-1 block w-full input-field"></div>
            <div>
                <label>Full Description</label>
                <textarea name="description" id="description" rows="4" class="mt-1 block w-full input-field"></textarea>
            </div>
            <div>
                <label>Main Image</label><input type="file" name="image" class="mt-1 block w-full text-sm">
                <img id="image-preview" src="#" alt="Preview" class="hidden mt-2 w-24 h-24 object-cover rounded">
            </div>
             <div>
                <label>Additional Images (up to 5)</label><input type="file" name="additional_images[]" multiple accept="image/*" class="mt-1 block w-full text-sm">
                <div id="additional-images-preview" class="mt-2 flex flex-wrap gap-2"></div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save</button>
            </div>
        </form>
    </div>
</div>
<style>.input-field { border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.5rem 0.75rem; } .input-field:focus { outline: none; ring: 1px; ring-indigo-500; border-color: #6366f1; }</style>

<script>
    const modal = document.getElementById('product-modal');
    const form = document.getElementById('product-form');
    const modalTitle = document.getElementById('modal-title');
    const formAction = document.getElementById('form-action');
    const imagePreview = document.getElementById('image-preview');
    const additionalImagesPreview = document.getElementById('additional-images-preview');

    function openModal() {
        form.reset();
        modalTitle.textContent = 'Add Product';
        formAction.value = 'add';
        document.getElementById('product-id').value = '';
        imagePreview.classList.add('hidden');
        additionalImagesPreview.innerHTML = '';
        modal.classList.replace('hidden', 'flex');
    }
    function closeModal() {
        modal.classList.replace('flex', 'hidden');
    }

    async function editProduct(id) {
        openModal();
        modalTitle.textContent = 'Edit Product';
        formAction.value = 'update';
        
        const formData = new FormData();
        formData.append('action', 'fetch');
        formData.append('id', id);

        const response = await fetch('product.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.success) {
            const data = result.data;
            document.getElementById('product-id').value = data.id;
            document.getElementById('name').value = data.name;
            document.getElementById('cat_id').value = data.cat_id;
            document.getElementById('price').value = data.price;
            document.getElementById('deal_price').value = data.deal_price;
            document.getElementById('deal_ends_at').value = data.deal_ends_at ? data.deal_ends_at.replace(' ', 'T') : '';
            document.getElementById('brand').value = data.brand;
            document.getElementById('stock').value = data.stock;
            document.getElementById('description').value = data.description;
            document.getElementById('short_description').value = data.short_description;
            document.getElementById('rating').value = data.rating;
            document.getElementById('rating_count').value = data.rating_count;
            document.getElementById('highlights').value = data.highlights;
            document.getElementById('sizes').value = data.sizes;
            if(data.image) {
                imagePreview.src = `../uploads/${data.image}`;
                imagePreview.classList.remove('hidden');
                document.getElementById('existing_image').value = data.image;
            }
            // Display additional images
            additionalImagesPreview.innerHTML = '';
            if(data.additional_images) {
                data.additional_images.forEach(img => {
                    const imgContainer = document.createElement('div');
                    imgContainer.className = 'relative';
                    imgContainer.innerHTML = `
                        <img src="../uploads/${img.image_path}" class="w-24 h-24 object-cover rounded">
                        <button type="button" onclick="deleteAdditionalImage(${img.id}, this)" class="absolute top-0 right-0 bg-red-500 text-white rounded-full h-6 w-6 flex items-center justify-center text-xs">&times;</button>
                    `;
  additionalImagesPreview.appendChild(imgContainer);
                });
            }
        }
    }

    async function deleteAdditionalImage(imageId, button) {
        if(!confirm('Delete this image permanently?')) return;
        const formData = new FormData();
        formData.append('action', 'delete_image');
        formData.append('image_id', imageId);
        const response = await fetch('product.php', { method: 'POST', body: formData });
        const result = await response.json();
        if(result.success) {
            button.parentElement.remove();
        } else {
            alert(result.message);
        }
    }

    async function deleteProduct(id) {
        if (!confirm('Are you sure?')) return;
        showLoader();
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        const response = await fetch('product.php', { method: 'POST', body: formData });
        const result = await response.json();
        hideLoader();
        alert(result.message);
        if (result.success) location.reload();
    }
    
    form.addEventListener('submit', async e => {
        e.preventDefault();
        showLoader();
        const formData = new FormData(form);
        const response = await fetch('product.php', { method: 'POST', body: formData });
        const result = await response.json();
        hideLoader();
        alert(result.message);
        if(result.success) { closeModal(); location.reload(); }
    });

</script>

<?php require_once 'common/bottom.php'; ?>