<?php
require_once '../common/config.php';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    header('Content-Type: application/json');
    $admin_id = $_SESSION['admin_id'];
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];

    $stmt = $conn->prepare("SELECT password FROM admin WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($current_pass, $admin['password'])) {
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_pass, $admin_id);
        if ($update_stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update password.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
    }
    exit;
}

$page_title = "Settings";
require_once 'common/header.php';
?>
<div class="max-w-xl mx-auto">
    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">Change Admin Password</h2>
        <form id="password-form" class="space-y-4">
            <div id="password-message" class="hidden p-3 rounded-md text-sm"></div>
            <div>
                <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                <input type="password" id="current_password" name="current_password" required class="mt-1 block w-full border border-gray-300 rounded-md p-2">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                <input type="password" id="new_password" name="new_password" required class="mt-1 block w-full border border-gray-300 rounded-md p-2">
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-indigo-700">Update Password</button>
        </form>
    </div>
</div>
<script>
function showMessage(elementId, message, isSuccess) {
    const el = document.getElementById(elementId);
    el.textContent = message;
    el.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-green-100', 'text-green-700');
    el.classList.add(isSuccess ? 'bg-green-100' : 'bg-red-100', isSuccess ? 'text-green-700' : 'text-red-700');
}

document.getElementById('password-form').addEventListener('submit', async e => {
    e.preventDefault();
    showLoader();
    const formData = new FormData(e.target);
    formData.append('action', 'change_password');

    const response = await fetch('setting.php', { method: 'POST', body: formData });
    const result = await response.json();
    
    hideLoader();
    showMessage('password-message', result.message, result.success);
    if(result.success) e.target.reset();
});
</script>
<?php require_once 'common/bottom.php'; ?>