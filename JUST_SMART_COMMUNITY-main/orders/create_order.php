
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
    !isset($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'] ?? '',
        $_POST['csrf_token']
    )
) {
    http_response_code(403);
    exit('Invalid request token. Please refresh and try again.');
}

$mealId = filter_input(
    INPUT_POST,
    'meal_id',
    FILTER_VALIDATE_INT
);

$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT
);

$paymentMethod = $_POST['payment_method'] ?? 'cash';

if (
    !$mealId ||
    !$quantity ||
    $quantity < 1 ||
    $quantity > 50 ||
    !in_array($paymentMethod, ['cash', 'online'], true)
) {
    http_response_code(422);
    exit('Please provide a valid meal, quantity, and payment method.');
}

$stmt = $conn->prepare("
    SELECT id
    FROM meals
    WHERE id = ?
    AND available = 1
");

$stmt->bind_param('i', $mealId);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    http_response_code(404);
    exit('This meal is currently unavailable.');
}

$stmt = $conn->prepare("
    INSERT INTO orders (
        user_id,
        meal_id,
        quantity,
        status,
        payment_status,
        payment_method
    )
    VALUES (?, ?, ?, 'preparing', 'unpaid', ?)
");

$userId = (int)$_SESSION['user_id'];

$stmt->bind_param(
    'iiis',
    $userId,
    $mealId,
    $quantity,
    $paymentMethod
);

if (!$stmt->execute()) {
    http_response_code(500);
    exit('Could not create your order. Please try again.');
}

$orderId = $conn->insert_id;

header(
    'Location: ' .
        (
            $paymentMethod === 'online'
            ? 'payment.php?order_id=' . $orderId
            : 'view.php?created=1'
        )
);

exit();

?>
