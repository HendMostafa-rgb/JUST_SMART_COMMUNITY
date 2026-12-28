
<?php

session_start();

require_once "../database/db_connection.php";

header('Content-Type: application/json; charset=utf-8');

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student'
) {
    http_response_code(401);

    echo json_encode([
        'error' => 'Unauthorized'
    ]);

    exit;
}

$userId = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT
        id,
        status,
        payment_status
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param('i', $userId);
$stmt->execute();

$result = $stmt->get_result();

$orders = [];

while ($row = $result->fetch_assoc()) {

    $orders[] = [
        'id' => (int)$row['id'],
        'status' => $row['status'],
        'payment_status' => $row['payment_status']
    ];
}

echo json_encode([
    'orders' => $orders
]);

?>
