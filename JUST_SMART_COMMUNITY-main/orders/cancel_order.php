
<?php

session_start();

require_once "../database/db_connection.php";

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student'
) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

if (
    !hash_equals(
        $_SESSION['csrf_token'] ?? '',
        $_POST['csrf_token'] ?? ''
    )
) {
    http_response_code(403);
    exit('Invalid request token.');
}

$orderId = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

$userId = (int)$_SESSION['user_id'];

if ($orderId) {

    $stmt = $conn->prepare("
        DELETE FROM orders
        WHERE id = ?
        AND user_id = ?
        AND status = 'preparing'
        AND payment_status = 'unpaid'
    ");

    $stmt->bind_param('ii', $orderId, $userId);
    $stmt->execute();
}

header("Location: view.php");
exit();

?>
