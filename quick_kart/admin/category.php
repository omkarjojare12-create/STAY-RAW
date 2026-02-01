<?php
$page_title = "Categories";
require_once '../common/config.php';

// Handle AJAX requests for categories
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An error occurred.'];

    $upload_dir = '../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    switch ($_POST['action']) {
        case 'add':
            $name = $_POST['name'] ?? '';
            $image_name = '';

            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $image_name = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }

            if (!empty($name)) {
                $stmt = $conn->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
                $stmt->bind_param("ss", $name, $image_name);
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Category added successfully!'];
                }
                $stmt->close();
            } else {
                $response['message'] = 'Category name is required.';
            }
            break;

        case 'fetch':
            $id = $_POST['id'] ?? 0;
            $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            if ($result) {
                $response = ['success' => true, 'data' => $result];
            }
            break;

        case 'update':
            $id = $_POST['id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $image_name = $_POST['existing_image'] ?? '';

             if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                if(!empty($image_name) && file_exists($upload_dir . $image_name)) {
                    unlink($upload_dir . $image_name);
                }
                $image_name = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
            
            if (!empty($name) && $id > 0) {
                $stmt = $conn->prepare("UPDATE categories SET name = ?, image = ? WHERE id = ?");
                $stmt->bind_param("ssi", $name, $image_name, $id);
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Category updated successfully!'];
                }
                $stmt->close();
            }
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            if ($id > 0) {
                // First, get the image name to delete the file
                $fetch_stmt = $conn->prepare("SELECT image FROM categories WHERE id = ?");
                $fetch_stmt->bind_param("i", $id);
                $fetch_stmt->execute();
                $cat = $fetch_stmt->get_result()->fetch_assoc();
                if ($cat && !empty($cat['image']) && file_exists($upload_dir . $cat['image'])) {
                    unlink($upload_dir . $cat['image']);
                }
                $fetch_stmt->close();
                
                $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Category deleted successfully!'];
                }
                $stmt->close();
            }
            break;
    }
    echo json_encode($response);
    exit;
}

require_once 'common/header.php';
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold">Manage Categories</h2>
        <button onclick="openModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-plus"></i> Add Category</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-100">
                    <th class="p-3">Image</th>
                    <th class="p-3">Name</th>
                    <th class="p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while($cat = $categories->fetch_assoc()): ?>
                <tr>
                    <td class="p-3"><img src="<?php echo $cat['image'] ? '../uploads/'.$cat['image'] : 'https://picsum.photos/50'; ?>" class="w-12 h-12 rounded object-cover"></td>
                    <td class="p-3"><?php echo htmlspecialchars($cat['name']); ?></td>
                    <td class="p-3">
                        <button onclick="editCategory(<?php echo $cat['id']; ?>)" class="text-blue-500 hover:text-blue-700 mr-2"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteCategory(<?php echo $cat['id']; ?>)" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="category-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
        <div class="p-4 border-b flex justify-between items-center">
            <h3 id="modal-title" class="text-lg font-semibold">Add Category</h3>
            <button onclick="closeModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
        </div>
        <form id="category-form" class="p-4 space-y-4">
            <input type="hidden" name="id" id="category-id">
            <input type="hidden" name="action" id="form-action">
            <input type="hidden" name="existing_image" id="existing_image">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Category Name</label>
                <input type="text" id="name" name="name" required class="mt-1 block w-full border border-gray-300 rounded-md p-2">
            </div>
            <div>
                <label for="image" class="block text-sm font-medium text-gray-700">Category Image</label>
                <input type="file" id="image" name="image" class="mt-1 block w-full text-sm">
                <img id="image-preview" src="#" alt="Preview" class="hidden mt-2 w-24 h-24 object-cover rounded">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('category-modal');
    const form = document.getElementById('category-form');
    const modalTitle = document.getElementById('modal-title');
    const categoryId = document.getElementById('category-id');
    const formAction = document.getElementById('form-action');
    const categoryName = document.getElementById('name');
    const imagePreview = document.getElementById('image-preview');
    const existingImage = document.getElementById('existing_image');

    function openModal() {
        form.reset();
        modalTitle.textContent = 'Add Category';
        formAction.value = 'add';
        categoryId.value = '';
        existingImage.value = '';
        imagePreview.classList.add('hidden');
        modal.classList.replace('hidden', 'flex');
    }
    function closeModal() {
        modal.classList.replace('flex', 'hidden');
    }

    async function editCategory(id) {
        openModal();
        modalTitle.textContent = 'Edit Category';
        formAction.value = 'update';
        
        const formData = new FormData();
        formData.append('action', 'fetch');
        formData.append('id', id);

        const response = await fetch('category.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.success) {
            categoryId.value = result.data.id;
            categoryName.value = result.data.name;
            if(result.data.image) {
                imagePreview.src = `../uploads/${result.data.image}`;
                imagePreview.classList.remove('hidden');
                existingImage.value = result.data.image;
            }
        }
    }
    
    async function deleteCategory(id) {
        if (!confirm('Are you sure? This will also delete products in this category.')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        showLoader();
        const response = await fetch('category.php', { method: 'POST', body: formData });
        const result = await response.json();
        hideLoader();
        
        alert(result.message);
        if (result.success) location.reload();
    }
    
    form.addEventListener('submit', async e => {
        e.preventDefault();
        showLoader();
        const formData = new FormData(form);
        const response = await fetch('category.php', { method: 'POST', body: formData });
        const result = await response.json();
        hideLoader();
        
        alert(result.message);
        if(result.success) {
            closeModal();
            location.reload();
        }
    });

</script>

<?php require_once 'common/bottom.php'; ?>