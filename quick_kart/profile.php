<?php
require_once 'common/config.php';

if (!is_user_logged_in()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle AJAX updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An error occurred.'];

    if ($_POST['action'] === 'update_profile') {
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        if (!empty($name) && !empty($phone)) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $phone, $address, $user_id);
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Profile updated successfully!'];
            } else {
                $response['message'] = 'Phone number may already be in use.';
            }
            $stmt->close();
        } else {
            $response['message'] = 'Name and phone cannot be empty.';
        }
    }
    
    if ($_POST['action'] === 'change_password') {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';

        if (!empty($current_pass) && !empty($new_pass)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_data = $stmt->get_result()->fetch_assoc();
            
            if ($user_data && password_verify($current_pass, $user_data['password'])) {
                $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $user_id);
                if($update_stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Password changed successfully!'];
                }
                $update_stmt->close();
            } else {
                 $response['message'] = 'Incorrect current password.';
            }
             $stmt->close();
        } else {
            $response['message'] = 'All password fields are required.';
        }
    }

    echo json_encode($response);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$page_title = "My Profile";
require_once 'common/header.php';
require_once 'common/sidebar.php';
?>
<main class="container mx-auto p-4">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">My Profile</h1>

    <!-- Profile Details Form -->
    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h2 class="text-xl font-semibold mb-4">Edit Profile</h2>
        <form id="profile-form" class="space-y-4">
            <div id="profile-message" class="hidden p-3 rounded-md text-sm"></div>
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="mt-1 block w-full input-field">
            </div>
             <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email (cannot be changed)</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly class="mt-1 block w-full input-field bg-gray-100">
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required class="mt-1 block w-full input-field">
            </div>
             <div>
                <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                <textarea id="address" name="address" rows="3" class="mt-1 block w-full input-field"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>
            <button type="submit" class="w-full bg-orange-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-600">Save Changes</button>
        </form>
    </div>
    
    <!-- Change Password Form -->
    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h2 class="text-xl font-semibold mb-4">Change Password</h2>
        <form id="password-form" class="space-y-4">
            <div id="password-message" class="hidden p-3 rounded-md text-sm"></div>
            <div>
                <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                <input type="password" id="current_password" name="current_password" required class="mt-1 block w-full input-field">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                <input type="password" id="new_password" name="new_password" required class="mt-1 block w-full input-field">
            </div>
            <button type="submit" class="w-full bg-gray-700 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-800">Update Password</button>
        </form>
    </div>

    <!-- Account Settings -->
    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h2 class="text-xl font-semibold mb-4">Account Settings</h2>
        <div class="space-y-3">
            <a href="order.php" class="flex items-center text-gray-700 hover:text-blue-600">
                <i class="fas fa-box w-6 text-gray-500"></i>
                <span class="ml-2">My Orders</span>
            </a>
             <a href="archived_orders.php" class="flex items-center text-gray-700 hover:text-blue-600">
                <i class="fas fa-archive w-6 text-gray-500"></i>
                <span class="ml-2">Archived Orders</span>
            </a>
            <a href="return_policy.php" class="flex items-center text-gray-700 hover:text-blue-600">
                <i class="fas fa-undo w-6 text-gray-500"></i>
                <span class="ml-2">Return Policy</span>
            </a>
        </div>
    </div>
    
    <a href="profile.php?action=logout" class="block w-full text-center mt-6 bg-red-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-600">
        Logout
    </a>
</main>
<style>.input-field { border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.5rem 0.75rem; } .input-field:focus { outline: none; ring: 2px; ring-offset: 2px; ring-color: #F97316; border-color: #F97316; }</style>

<script>
    function showMessage(elementId, message, isSuccess) {
        const el = document.getElementById(elementId);
        el.textContent = message;
        el.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-green-100', 'text-green-700');
        if (isSuccess) {
            el.classList.add('bg-green-100', 'text-green-700');
        } else {
            el.classList.add('bg-red-100', 'text-red-700');
        }
    }
    
    document.getElementById('profile-form').addEventListener('submit', async e => {
        e.preventDefault();
        showLoader();
        const formData = new FormData(e.target);
        formData.append('action', 'update_profile');

        const response = await fetch('profile.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        hideLoader();
        showMessage('profile-message', result.message, result.success);
    });

    document.getElementById('password-form').addEventListener('submit', async e => {
        e.preventDefault();
        showLoader();
        const formData = new FormData(e.target);
        formData.append('action', 'change_password');

        const response = await fetch('profile.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        hideLoader();
        showMessage('password-message', result.message, result.success);
        if(result.success) e.target.reset();
    });
</script>

<?php
require_once 'common/bottom.php';
?>