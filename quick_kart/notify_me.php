<?php
require_once 'common/config.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if ($product_id > 0 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Optional: Check if the product is actually out of stock
        $stock_check = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stock_check->bind_param("i", $product_id);
        $stock_check->execute();
        $stock = $stock_check->get_result()->fetch_assoc()['stock'];
        $stock_check->close();
        
        if ($stock <= 0) {
            // Check if user has already requested a notification
            $check_existing = $conn->prepare("SELECT id FROM stock_notifications WHERE product_id = ? AND email = ? AND notified_at IS NULL");
            $check_existing->bind_param("is", $product_id, $email);
            $check_existing->execute();
            if ($check_existing->get_result()->num_rows > 0) {
                 $response['message'] = 'We already have your request. We will notify you!';
                 $response['success'] = true;
            } else {
                $stmt = $conn->prepare("INSERT INTO stock_notifications (product_id, email) VALUES (?, ?)");
                $stmt->bind_param("is", $product_id, $email);
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Thank you! We will notify you when this product is back in stock.'];
                } else {
                    $response['message'] = 'Could not process your request at this time.';
                }
                $stmt->close();
            }
             $check_existing->close();
        } else {
            $response['message'] = 'This product is already in stock!';
        }
    } else {
        $response['message'] = 'Please provide a valid product ID and email address.';
    }
}

echo json_encode($response);
?>