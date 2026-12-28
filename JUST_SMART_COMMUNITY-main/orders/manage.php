<?php
session_start();
require_once "../database/db_connection.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'canteen') {
    header("Location: ../auth/login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int)$_SESSION['user_id'];
$accountStmt = $conn->prepare("SELECT cafeteria_id FROM users WHERE id = ? AND role = 'canteen'");
$accountStmt->bind_param('i', $userId);
$accountStmt->execute();
$canteenAccount = $accountStmt->get_result()->fetch_assoc();
$cafeteriaId = (int)($canteenAccount['cafeteria_id'] ?? 0);

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';

    if (!$cafeteriaId) {
        $message = 'Your account is not assigned to a cafeteria. Contact the administrator.';
        $messageType = 'error';
    } elseif (!$orderId || $newStatus !== 'completed') {
        $message = 'Invalid order status update.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("UPDATE orders o JOIN meals m ON o.meal_id = m.id SET o.status = 'completed' WHERE o.id = ? AND m.cafeteria_id = ? AND o.status = 'preparing'");
        $stmt->bind_param('ii', $orderId, $cafeteriaId);
        $stmt->execute();
        if ($stmt->affected_rows === 1) {
            $message = 'Order status updated to Completed.';
        } else {
            $message = 'This order does not belong to your cafeteria, is already completed, or is unavailable.';
            $messageType = 'error';
        }
    }
}

if ($cafeteriaId) {
    $stmt = $conn->prepare("SELECT o.id, o.quantity, o.status, o.payment_status, o.payment_method, o.created_at, u.name AS student_name, m.name AS meal_name, m.price, c.name AS cafeteria_name FROM orders o JOIN users u ON o.user_id = u.id JOIN meals m ON o.meal_id = m.id JOIN cafeterias c ON m.cafeteria_id = c.id WHERE m.cafeteria_id = ? ORDER BY o.created_at DESC");
    $stmt->bind_param('i', $cafeteriaId);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = false;
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Orders</title>
    <link rel="stylesheet" href="../assets/css/orderstyle.css">
</head>

<body>
    <div class="navbar">
        <a href="../canteen/dashboard.php">Dashboard</a>
        <a href="../orders/manage.php">Manage Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
    <div class="container">
        <h1>Manage Orders</h1>
        <?php if ($message): ?>
            <div class="notice <?= h($messageType) ?>"><?= h($message) ?></div>
        <?php endif; ?>
        <?php if (($_GET['cash'] ?? '') === 'confirmed'): ?>
            <div class="notice success">Cash payment confirmed and recorded.</div>
        <?php elseif (($_GET['cash'] ?? '') === 'error'): ?>
            <div class="notice error">Cash payment could not be confirmed.</div>
        <?php endif; ?>
        <?php if (!$cafeteriaId): ?>
            <div class="notice error">Your canteen account has not been assigned to a cafeteria. Ask an administrator to assign one in Manage Users.</div>
        <?php elseif (!$result || $result->num_rows === 0): ?>
            <div class="empty-state">
                <h3>No Orders Found</h3>
            </div>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-heading">
                        <h2><?= h($row['meal_name']) ?></h2>
                        <span class="order-id">Order #<?= (int)$row['id'] ?></span>
                    </div>
                    <p><strong>Student:</strong> <?= h($row['student_name']) ?></p>
                    <p><strong>Cafeteria:</strong> <?= h($row['cafeteria_name']) ?></p>
                    <p><strong>Quantity:</strong> <?= (int)$row['quantity'] ?></p>
                    <p><strong>Total:</strong> <?= number_format((float)$row['price'] * (int)$row['quantity'], 2) ?> JD</p>
                    <p><strong>Order status:</strong> <span class="status <?= h($row['status']) ?>"><?= ucfirst(h($row['status'])) ?></span></p>
                    <p><strong>Payment:</strong> <?= ucfirst(h($row['payment_method'])) ?> — <span class="<?= h($row['payment_status']) ?>"><?= ucfirst(h($row['payment_status'])) ?></span></p>
                    <?php if ($row['status'] === 'preparing'): ?>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Mark this order as completed?')">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="order_id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="status" value="completed">
                            <button class="order-btn" type="submit">Mark as Completed</button>
                        </form>
                    <?php else: ?>
                        <p class="completed-note">This order is completed. Its status is locked.</p>
                    <?php endif; ?>
                    <?php if ($row['payment_method'] === 'cash' && $row['payment_status'] === 'unpaid'): ?>
                        <form method="POST" action="confirm_cash_payment.php" class="inline-form" onsubmit="return confirm('Confirm that cash has been received for this order?')">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="order_id" value="<?= (int)$row['id'] ?>">
                            <button class="order-btn cash-confirm-btn" type="submit">Confirm Cash Received</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</body>

</html>