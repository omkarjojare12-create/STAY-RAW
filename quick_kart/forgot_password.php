<?php
require_once 'common/config.php';

// If user is already logged in, redirect to homepage
if (is_user_logged_in()) {
    header('Location: index.php');
    exit;
}

$message = '';
$is_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];
    
    // Check if user with that email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $token = bin2hex(random_bytes(50));
        
        // Store token in database
        $insert_stmt = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
        $insert_stmt->bind_param("ss", $email, $token);
        $insert_stmt->execute();
        $insert_stmt->close();

        // In a real application, you would email this link.
        // For this simulation, we'll display it to the user.
        $reset_link = BASE_URL . "reset_password.php?token=" . $token;
        $message = "If an account with that email exists, a password reset link has been generated. In a real app, this would be emailed. For now, please use this link: <a href='{$reset_link}' class='font-bold underline'>Reset Password</a>";
        $is_success = true;

    } else {
         // Show a generic message to prevent user enumeration
        $message = "If your email address exists in our database, you will receive a password recovery link at your email address in a few minutes.";
        $is_success = true; // Still show success to prevent confirming if an email exists or not
    }
    $stmt->close();
}

$page_title = "Forgot Password";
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
             <h2 class="text-2xl font-bold">Forgot Password</h2>
             <p class="text-sm opacity-90">Enter your email to receive a reset link.</p>
        </div>
        
        <div class="p-6">
            <?php if (!empty($message)): ?>
                <div class="p-3 rounded-md text-sm mb-4 <?php echo $is_success ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (!$is_success): // Only show form if a request hasn't been successfully made ?>
            <form method="POST" class="space-y-4">
                <div>
                    <label for="email" class="text-sm font-medium text-gray-700">Your Email Address</label>
                    <input type="email" id="email" name="email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <button type="submit" class="w-full py-2 px-4 bg-[#fb641b] text-white font-semibold rounded-md hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">Send Reset Link</button>
            </form>
            <?php endif; ?>
            <div class="mt-4 text-center">
                <a href="login.php" class="text-sm text-blue-600 hover:underline">&larr; Back to Login</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>