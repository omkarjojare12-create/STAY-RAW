<?php
require_once 'common/config.php';

$token = $_GET['token'] ?? '';
$message = '';
$is_success = false;
$token_valid = false;

if (empty($token)) {
    $message = "Invalid or missing reset token.";
} else {
    // Check if token is valid and not expired (e.g., within 1 hour)
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND created_at > NOW() - INTERVAL 1 HOUR");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $token_valid = true;
        $email = $row['email'];

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
            $new_password = $_POST['password'];
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            // Update user's password
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update_stmt->bind_param("ss", $hashed_password, $email);
            
            if ($update_stmt->execute()) {
                // Invalidate the token
                $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $delete_stmt->bind_param("s", $email);
                $delete_stmt->execute();

                $message = "Your password has been reset successfully! You can now log in.";
                $is_success = true;
                $token_valid = false; // Hide form after successful reset
            } else {
                $message = "Failed to update password. Please try again.";
            }
        }
    } else {
        $message = "This password reset token is invalid or has expired.";
    }
}

$page_title = "Reset Password";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { -webkit-tap-highlight-color: transparent; }</style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="w-full max-w-md p-4">
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="bg-[#2874f0] p-6 text-white">
             <h2 class="text-2xl font-bold">Reset Your Password</h2>
             <p class="text-sm opacity-90">Choose a new, strong password.</p>
        </div>
        
        <div class="p-6">
            <?php if (!empty($message)): ?>
                <div class="p-3 rounded-md text-sm mb-4 <?php echo $is_success ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
            <form method="POST" action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" class="space-y-4">
                <div>
                    <label for="password" class="text-sm font-medium text-gray-700">New Password</label>
                    <input type="password" id="password" name="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <button type="submit" class="w-full py-2 px-4 bg-[#fb641b] text-white font-semibold rounded-md hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">Reset Password</button>
            </form>
            <?php endif; ?>

            <?php if ($is_success): ?>
            <div class="mt-4 text-center">
                <a href="login.php" class="w-full block py-2 px-4 bg-[#2874f0] text-white font-semibold rounded-md hover:bg-blue-700">Go to Login</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>