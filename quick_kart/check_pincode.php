<?php
header('Content-Type: application/json');

$pincode = $_POST['pincode'] ?? '';
$response = ['serviceable' => false, 'message' => 'Please enter a valid 6-digit pincode.'];

if (preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
    // Simulate a list of serviceable pincodes
    $serviceable_pincodes = ['110001', '400001', '560001', '700001', '600001', '500001'];
    
    if (in_array($pincode, $serviceable_pincodes)) {
        // Simulate delivery date calculation
        $delivery_date = date('D, M j', strtotime('+3 days'));
        $response = [
            'serviceable' => true,
            'message' => 'Delivery available!',
            'delivery_date' => 'Estimated delivery by ' . $delivery_date
        ];
    } else {
        $response = [
            'serviceable' => false,
            'message' => 'Sorry, delivery is not available to this pincode yet.'
        ];
    }
}

echo json_encode($response);
?>