<?php
require_once 'common/config.php';
header('Content-Type: application/json');

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$response = ['success' => false, 'message' => 'Invalid request.'];

if ($product_id > 0) {
    // Fetch product name
    $product_stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
    $product_stmt->bind_param("i", $product_id);
    $product_stmt->execute();
    $product_name = $product_stmt->get_result()->fetch_assoc()['name'];
    $product_stmt->close();

    // Fetch all review texts
    $reviews_stmt = $conn->prepare("SELECT review FROM reviews WHERE product_id = ? AND review IS NOT NULL AND review != ''");
    $reviews_stmt->bind_param("i", $product_id);
    $reviews_stmt->execute();
    $result = $reviews_stmt->get_result();
    
    $reviews = [];
    while($row = $result->fetch_assoc()) {
        $reviews[] = $row['review'];
    }
    
    if (!empty($reviews)) {
        $response = [
            'success' => true,
            'product_name' => $product_name,
            'reviews_text' => implode("\n---\n", $reviews)
        ];
    } else {
        $response['message'] = 'No reviews available to summarize.';
    }
    $reviews_stmt->close();
}

echo json_encode($response);
?>