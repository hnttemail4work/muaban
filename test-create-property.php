<?php
/**
 * Test login and create property
 */
require 'api/config.php';

// 1. Test Login
echo "🔐 Test Login...\n";
$loginData = json_encode([
    'email' => 'admin@test.com',
    'password' => 'admin123'
]);

$opts = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json\r\n',
        'content' => $loginData
    ]
];
$context = stream_context_create($opts);
$response = file_get_contents('http://localhost:8000/auth?action=login', false, $context);
$loginResponse = json_decode($response, true);

if ($loginResponse['status'] === 'success') {
    echo "✅ Login thành công!\n";
    echo "Token: " . substr($loginResponse['token'], 0, 20) . "...\n\n";
    $token = $loginResponse['token'];
} else {
    echo "❌ Login thất bại: " . $loginResponse['message'] . "\n";
    exit;
}

// 2. Test Create Property
echo "🏠 Test Create Property...\n";
$propertyData = json_encode([
    'title' => 'Test Property ' . date('Y-m-d H:i:s'),
    'price' => 5000000,
    'location' => 'Hà Nội',
    'area' => 100,
    'bedrooms' => 3,
    'bathrooms' => 2,
    'land_type' => 'residential',
    'legal_status' => 'owned',
    'term' => '99 years',
    'frontage' => 10.5,
    'description' => 'Test property',
    'user_id' => 2  // admin@test.com user_id
]);

$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . $token . "\r\n",
        'content' => $propertyData
    ]
];
$context = stream_context_create($opts);
$response = file_get_contents('http://localhost:8000/admin?action=create-property', false, $context);
$createResponse = json_decode($response, true);

echo "📤 Response:\n";
echo json_encode($createResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

if ($createResponse['status'] === 'success') {
    echo "\n✅ Property tạo thành công! ID: " . $createResponse['property_id'] . "\n";
} else {
    echo "\n❌ Lỗi: " . $createResponse['message'] . "\n";
}
?>
