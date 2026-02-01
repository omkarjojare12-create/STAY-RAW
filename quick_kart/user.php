<?php
$page_title = "Users";
require_once '../common/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    header('Content-Type: application/json');
    $user_id = $_POST['id'] ?? 0;
    if ($user_id > 0) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete user. They might have existing orders.']);
        }
    }
    exit;
}

require_once 'common/header.php';
$users_result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-xl font-semibold mb-4">Registered Users</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-100">
                    <th class="p-3">ID</th>
                    <th class="p-3">Name</th>
                    <th class="p-3">Email</th>
                    <th class="p-3">Phone</th>
                    <th class="p-3">Registered On</th>
                    <th class="p-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_result->num_rows > 0): ?>
                    <?php while($user = $users_result->fetch_assoc()): ?>
                    <tr class="border-b">
                        <td class="p-3"><?php echo $user['id']; ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($user['name']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($user['phone']); ?></td>
                        <td class="p-3"><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                        <td class="p-3">
                            <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="p-3 text-center text-gray-500">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function deleteUser(id) {
    if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) return;

    showLoader();
    const formData = new FormData();
    formData.append('action', 'delete_user');
    formData.append('id', id);

    const response = await fetch('user.php', { method: 'POST', body: formData });
    const result = await response.json();
    hideLoader();

    alert(result.message);
    if (result.success) {
        location.reload();
    }
}
</script>

<?php require_once 'common/bottom.php'; ?>