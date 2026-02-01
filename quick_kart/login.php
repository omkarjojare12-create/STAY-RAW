<?php
require_once 'common/config.php';

// If user is already logged in, redirect to homepage
if (is_user_logged_in()) {
    header('Location: index.php');
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $redirect_url = $_SESSION['redirect_to'] ?? 'index.php';
                unset($_SESSION['redirect_to']);
                echo json_encode(['success' => true, 'message' => 'Login successful! Redirecting...', 'redirect_url' => $redirect_url]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        }
        $stmt->close();
    }
    
    if ($_POST['action'] === 'signup') {
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($name) || empty($phone) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
            exit;
        }
        
        // Check if email or phone already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
        $stmt->bind_param("ss", $email, $phone);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email or phone number already registered.']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (name, phone, email, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $phone, $email, $hashed_password);
        
        if ($stmt->execute()) {
             $_SESSION['user_id'] = $stmt->insert_id;
            $redirect_url = $_SESSION['redirect_to'] ?? 'index.php';
            unset($_SESSION['redirect_to']);
            echo json_encode(['success' => true, 'message' => 'Sign up successful! Redirecting...', 'redirect_url' => $redirect_url]);
        } else {
            echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
        }
        $stmt->close();
    }
    
    $conn->close();
    exit;
}

$page_title = "Login / Sign Up";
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
             <h2 class="text-2xl font-bold">Login / Sign Up</h2>
             <p class="text-sm opacity-90">Get access to your Orders, Wishlist and Recommendations</p>
        </div>
        <div class="flex border-b">
            <button id="login-tab" class="flex-1 py-3 text-center font-semibold border-b-2 border-orange-500 text-orange-500">Login</button>
            <button id="signup-tab" class="flex-1 py-3 text-center font-semibold text-gray-500">Sign Up</button>
        </div>

        <div class="p-6">
            <!-- Login Form -->
            <form id="login-form" class="space-y-4">
                <div id="login-message" class="hidden p-3 rounded-md text-sm"></div>
                <div>
                    <label for="login-email" class="text-sm font-medium text-gray-700">Email</label>
                    <input type="email" id="login-email" name="email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <div class="flex justify-between items-center">
                        <label for="login-password" class="text-sm font-medium text-gray-700">Password</label>
                        <a href="forgot_password.php" class="text-sm text-blue-600 hover:underline">Forgot?</a>
                    </div>
                    <input type="password" id="login-password" name="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <button type="submit" class="w-full py-2 px-4 bg-[#fb641b] text-white font-semibold rounded-md hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">Login</button>
            </form>

            <!-- Sign Up Form -->
            <form id="signup-form" class="hidden space-y-4">
                <div id="signup-message" class="hidden p-3 rounded-md text-sm"></div>
                <div>
                    <label for="signup-name" class="text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" id="signup-name" name="name" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="signup-phone" class="text-sm font-medium text-gray-700">Phone</label>
                    <input type="tel" id="signup-phone" name="phone" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="signup-email" class="text-sm font-medium text-gray-700">Email</label>
                    <input type="email" id="signup-email" name="email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label for="signup-password" class="text-sm font-medium text-gray-700">Password</label>
                    <input type="password" id="signup-password" name="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <button type="submit" class="w-full py-2 px-4 bg-[#fb641b] text-white font-semibold rounded-md hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">Sign Up</button>
            </form>
        </div>
    </div>
</div>

<script>
    const loginTab = document.getElementById('login-tab');
    const signupTab = document.getElementById('signup-tab');
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');

    loginTab.addEventListener('click', () => {
        loginForm.classList.remove('hidden');
        signupForm.classList.add('hidden');
        loginTab.classList.add('border-orange-500', 'text-orange-500');
        signupTab.classList.remove('border-orange-500', 'text-orange-500');
        signupTab.classList.add('text-gray-500');
    });

    signupTab.addEventListener('click', () => {
        signupForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
        signupTab.classList.add('border-orange-500', 'text-orange-500');
        loginTab.classList.remove('border-orange-500', 'text-orange-500');
        loginTab.classList.add('text-gray-500');
    });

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

    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(loginForm);
        formData.append('action', 'login');
        
        const response = await fetch('login.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        showMessage('login-message', result.message, result.success);
        if (result.success) {
            const redirectUrl = result.redirect_url || 'index.php';
            setTimeout(() => window.location.href = redirectUrl, 1000);
        }
    });

    signupForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(signupForm);
        formData.append('action', 'signup');
        
        const response = await fetch('login.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        showMessage('signup-message', result.message, result.success);
        if (result.success) {
            const redirectUrl = result.redirect_url || 'index.php';
            setTimeout(() => window.location.href = redirectUrl, 1000);
        }
    });
</script>
</body>
</html>