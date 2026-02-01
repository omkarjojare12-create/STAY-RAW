<?php
$page_title = "Banners";
require_once '../common/config.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An error occurred.'];
    $upload_dir = '../uploads/';
    
    switch ($_POST['action']) {
        case 'add':
            $image_name = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $image_name = 'banner_' . time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
            $stmt = $conn->prepare("INSERT INTO promotional_banners (image_path, link_url, is_active) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $image_name, $_POST['link_url'], $_POST['is_active']);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Banner added successfully!'];
            }
            break;
        case 'fetch':
            $stmt = $conn->prepare("SELECT * FROM promotional_banners WHERE id = ?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if ($data) {
                $response = ['success' => true, 'data' => $data];
            }
            break;
        case 'update':
            $image_name = $_POST['existing_image'] ?? '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                 if(!empty($image_name) && file_exists($upload_dir . $image_name)) {
                    unlink($upload_dir . $image_name);
                }
                $image_name = 'banner_' . time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
            }
            $stmt = $conn->prepare("UPDATE promotional_banners SET image_path=?, link_url=?, is_active=? WHERE id=?");
            $stmt->bind_param("ssii", $image_name, $_POST['link_url'], $_POST['is_active'], $_POST['id']);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Banner updated successfully!'];
            }
            break;
        case 'delete':
            $fetch_stmt = $conn->prepare("SELECT image_path FROM promotional_banners WHERE id = ?");
            $fetch_stmt->bind_param("i", $_POST['id']);
            $fetch_stmt->execute();
            $banner = $fetch_stmt->get_result()->fetch_assoc();
            if ($banner && !empty($banner['image_path']) && file_exists($upload_dir . $banner['image_path'])) {
                unlink($upload_dir . $banner['image_path']);
            }
            $stmt = $conn->prepare("DELETE FROM promotional_banners WHERE id = ?");
            $stmt->bind_param("i", $_POST['id']);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Banner deleted successfully!'];
            }
            break;
    }
    echo json_encode($response);
    exit;
}

require_once 'common/header.php';
$banners = $conn->query("SELECT * FROM promotional_banners ORDER BY created_at DESC");
?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold">Manage Banners</h2>
        <button onclick="openModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-plus"></i> Add Banner</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-100"><th class="p-3">Preview</th><th class="p-3">Link URL</th><th class="p-3">Status</th><th class="p-3">Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($banners && $banners->num_rows > 0):
                while($banner = $banners->fetch_assoc()): ?>
                <tr>
                    <td class="p-3"><img src="<?php echo '../uploads/'.$banner['image_path']; ?>" class="w-32 h-16 rounded object-cover"></td>
                    <td class="p-3"><a href="<?php echo $banner['link_url']; ?>" target="_blank" class="text-blue-500 hover:underline"><?php echo htmlspecialchars($banner['link_url']); ?></a></td>
                    <td class="p-3"><?php echo $banner['is_active'] ? '<span class="text-green-500 font-semibold">Active</span>' : '<span class="text-gray-500">Inactive</span>'; ?></td>
                    <td class="p-3">
                        <button onclick="editBanner(<?php echo $banner['id']; ?>)" class="text-blue-500 hover:text-blue-700 mr-2"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteBanner(<?php echo $banner['id']; ?>)" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="4" class="p-3 text-center text-gray-500">No banners found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="banner-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
        <div class="p-4 border-b flex justify-between items-center"><h3 id="modal-title" class="text-lg font-semibold">Add Banner</h3><button onclick="closeModal()" class="text-gray-500">&times;</button></div>
        <form id="banner-form" class="p-4 space-y-4">
            <input type="hidden" name="id" id="banner-id"><input type="hidden" name="action" id="form-action"><input type="hidden" name="existing_image" id="existing_image">
            <div><label>Link URL</label><input type="url" name="link_url" id="link_url" class="mt-1 block w-full border p-2 rounded-md"></div>
            <div><label>Status</label><select name="is_active" id="is_active" class="mt-1 block w-full border p-2 rounded-md"><option value="1">Active</option><option value="0">Inactive</option></select></div>
            <div>
                <label>Banner Image</label><input type="file" name="image" class="mt-1 block w-full text-sm">
                <img id="image-preview" src="#" class="hidden mt-2 w-full h-32 object-cover rounded">
            </div>
            <div class="flex justify-end gap-2"><button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 rounded-lg">Cancel</button><button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save</button></div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('banner-modal'); const form = document.getElementById('banner-form'); const modalTitle = document.getElementById('modal-title'); const bannerId = document.getElementById('banner-id'); const formAction = document.getElementById('form-action'); const imagePreview = document.getElementById('image-preview');
    function openModal() { form.reset(); modalTitle.textContent = 'Add Banner'; formAction.value = 'add'; bannerId.value = ''; imagePreview.classList.add('hidden'); modal.classList.replace('hidden', 'flex'); }
    function closeModal() { modal.classList.replace('flex', 'hidden'); }
    async function editBanner(id) {
        openModal(); modalTitle.textContent = 'Edit Banner'; formAction.value = 'update';
        const formData = new FormData(); formData.append('action', 'fetch'); formData.append('id', id);
        const response = await fetch('banner.php', { method: 'POST', body: formData }); const result = await response.json();
        if (result.success) {
            bannerId.value = result.data.id; document.getElementById('link_url').value = result.data.link_url; document.getElementById('is_active').value = result.data.is_active;
            if(result.data.image_path) { imagePreview.src = `../uploads/${result.data.image_path}`; imagePreview.classList.remove('hidden'); document.getElementById('existing_image').value = result.data.image_path; }
        }
    }
    async function deleteBanner(id) {
        if (!confirm('Are you sure?')) return;
        const formData = new FormData(); formData.append('action', 'delete'); formData.append('id', id);
        showLoader(); const response = await fetch('banner.php', { method: 'POST', body: formData }); const result = await response.json(); hideLoader();
        alert(result.message); if (result.success) location.reload();
    }
    form.addEventListener('submit', async e => {
        e.preventDefault(); showLoader(); const formData = new FormData(form);
        const response = await fetch('banner.php', { method: 'POST', body: formData }); const result = await response.json(); hideLoader();
        alert(result.message); if(result.success) { closeModal(); location.reload(); }
    });
</script>

<?php require_once 'common/bottom.php'; ?>