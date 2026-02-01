<?php
require_once 'common/config.php';
header('Content-Type: application/json');

$query = isset($_POST['query']) ? trim($_POST['query']) : '';
$results = [];

if (strlen($query) >= 2) {
    $search_term = "%" . $query . "%";
    $sql = "SELECT id, name, image FROM products WHERE name LIKE ? OR brand LIKE ? LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
}

echo json_encode($results);
?>