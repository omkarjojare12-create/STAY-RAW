<?php
$page_title = "Coupons";
require_once '../common/config.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An error occurred.'];
    
    // Sanitize and cast all inputs for security and type safety
    $id = (int)($_POST['id'] ?? 0);
    $code = trim($_POST['code'] ?? '');
    $discount_type = $_POST['discount_type'] ?? 'percent';
    $value = (float)($_POST['value'] ?? 0.0);
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $is_active = (int)($_POST['is_active'] ?? 0);

    switch ($_POST['action']) {
        case 'add':
            $stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, value, expires_at, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdsi", $code, $discount_type, $value, $expires_at, $is_active);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Coupon added successfully!'];
            } else {
                $response['message'] = 'Coupon code might already exist.';
            }
            break;
        case 'fetch':
            $stmt = $conn->prepare("SELECT * FROM coupons WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if ($data) {
                $response = ['success' => true, 'data' => $data];
            }
            break;
        case 'update':
            $stmt = $conn->prepare("UPDATE coupons SET code=?, discount_type=?, value=?, expires_at=?, is_active=? WHERE id=?");
            $stmt->bind_param("ssdsii", $code, $discount_type, $value, $expires_at, $is_active, $id);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Coupon updated successfully!'];
            } else {
                 $response['message'] = 'Coupon code might already exist.';
            }
            break;
        case 'delete':
            $stmt = $conn->prepare("DELETE FROM coupons WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Coupon deleted successfully!'];
            }
            break;
    }
    echo json_encode($response);
    exit;
}

require_once 'common/header.php';
$coupons = $conn->query("SELECT * FROM coupons ORDER BY created_at DESC");
?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold">Manage Coupons</h2>
        <button onclick="openModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700"><i class="fas fa-plus"></i> Add Coupon</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-100"><th class="p-3">Code</th><th class="p-3">Type</th><th class="p-3">Value</th><th class="p-3">Expires</th><th class="p-3">Status</th><th class="p-3">Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($coupons && $coupons->num_rows > 0):
                while($coupon = $coupons->fetch_assoc()): ?>
                <tr>
                    <td class="p-3 font-mono text-indigo-600"><?php echo htmlspecialchars($coupon['code']); ?></td>
                    <td class="p-3 capitalize"><?php echo $coupon['discount_type']; ?></td>
                    <td class="p-3"><?php echo $coupon['discount_type'] == 'fixed' ? format_price($coupon['value']) : $coupon['value'].'%'; ?></td>
                    <td class="p-3"><?php echo $coupon['expires_at'] ? date('d M Y', strtotime($coupon['expires_at'])) : 'Never'; ?></td>
                    <td class="p-3"><?php echo $coupon['is_active'] ? '<span class="text-green-500 font-semibold">Active</span>' : '<span class="text-gray-500">Inactive</span>'; ?></td>
                    <td class="p-3">
                        <button onclick="editCoupon(<?php echo $coupon['id']; ?>)" class="text-blue-500 mr-2"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteCoupon(<?php echo $coupon['id']; ?>)" class="text-red-500"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="6" class="p-3 text-center text-gray-500">No coupons found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="coupon-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
        <div class="p-4 border-b flex justify-between items-center"><h3 id="modal-title" class="text-lg font-semibold">Add Coupon</h3><button onclick="closeModal()" class="text-gray-500">&times;</button></div>
        <form id="coupon-form" class="p-4 space-y-4">
            <input type="hidden" name="id" id="coupon-id"><input type="hidden" name="action" id="form-action">
            <div><label>Coupon Code</label><input type="text" name="code" id="code" required class="mt-1 block w-full border p-2 rounded-md"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label>Discount Type</label><select name="discount_type" id="discount_type" class="mt-1 block w-full border p-2 rounded-md"><option value="percent">Percent</option><option value="fixed">Fixed Amount</option></select></div>
                <div><label>Value</label><input type="number" name="value" id="value" step="0.01" required class="mt-1 block w-full border p-2 rounded-md"></div>
            </div>
             <div><label>Expires At (Optional)</label><input type="date" name="expires_at" id="expires_at" class="mt-1 block w-full border p-2 rounded-md"></div>
            <div><label>Status</label><select name="is_active" id="is_active" class="mt-1 block w-full border p-2 rounded-md"><option value="1">Active</option><option value="0">Inactive</option></select></div>
            <div class="flex justify-end gap-2"><button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 rounded-lg">Cancel</button><button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save</button></div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('coupon-modal'); const form = document.getElementById('coupon-form'); const modalTitle = document.getElementById('modal-title'); const couponId = document.getElementById('coupon-id'); const formAction = document.getElementById('form-action');
    function openModal() { form.reset(); modalTitle.textContent = 'Add Coupon'; formAction.value = 'add'; couponId.value = ''; modal.classList.replace('hidden', 'flex'); }
    function closeModal() { modal.classList.replace('flex', 'hidden'); }
    async function editCoupon(id) {
        openModal(); modalTitle.textContent = 'Edit Coupon'; formAction.value = 'update';
        const formData = new FormData(); formData.append('action', 'fetch'); formData.append('id', id);
        const response = await fetch('coupon.php', { method: 'POST', body: formData }); const result = await response.json();
        if (result.success) {
            const data = result.data;
            couponId.value = data.id; document.getElementById('code').value = data.code; document.getElementById('discount_type').value = data.discount_type; document.getElementById('value').value = data.value; document.getElementById('expires_at').value = data.expires_at; document.getElementById('is_active').value = data.is_active;
        }
    }
    async function deleteCoupon(id) {
        if (!confirm('Are you sure?')) return;
        const formData = new FormData(); formData.append('action', 'delete'); formData.append('id', id);
        showLoader(); const response = await fetch('coupon.php', { method: 'POST', body: formData }); const result = await response.json(); hideLoader();
        alert(result.message); if (result.success) location.reload();
    }
    form.addEventListener('submit', async e => {
        e.preventDefault(); showLoader(); const formData = new FormData(form);
        const response = await fetch('coupon.php', { method: 'POST', body: formData }); const result = await response.json(); hideLoader();
        alert(result.message); if(result.success) { closeModal(); location.reload(); }
    });
</script>

<?php require_once 'common/bottom.php'; ?>