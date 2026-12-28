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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT
        o.*,
        m.name AS meal_name,
        m.price,
        c.name AS cafeteria_name
    FROM orders o
    JOIN meals m ON o.meal_id = m.id
    JOIN cafeterias c ON m.cafeteria_id = c.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");

$stmt->bind_param('i', $userId);
$stmt->execute();

$result = $stmt->get_result();

function h($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Orders</title>

    <link
        rel="stylesheet"
        href="../assets/css/orderstyle.css">
</head>

<body>

    <div class="navbar">
        <a href="../student/dashboard.php">Dashboard</a>
        <a href="view_cafeterias.php">Cafeterias</a>
        <a href="view.php">My Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>

    <div class="container">

        <h1>My Orders</h1>

        <?php if (isset($_GET['created'])): ?>
            <div class="notice success">
                Your order was placed successfully.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['payment'])): ?>
            <div class="notice <?= $_GET['payment'] === 'success' ? 'success' : 'error' ?>">
                <?= $_GET['payment'] === 'success'
                    ? 'Payment simulation completed successfully.'
                    : 'Payment was not completed. You can try again.' ?>
            </div>
        <?php endif; ?>

        <?php if ($result->num_rows === 0): ?>

            <div class="empty-state">
                <h3>No Orders Yet</h3>

                <p>Your orders will appear here.</p>

                <a class="order-btn" href="view_cafeterias.php">
                    Browse Cafeterias
                </a>
            </div>

        <?php else: ?>

            <?php
            while ($row = $result->fetch_assoc()):

                $total = (float)$row['price'] * (int)$row['quantity'];
            ?>

                <div
                    class="order-card"
                    data-order-id="<?= (int)$row['id'] ?>">

                    <div class="order-heading">

                        <h2>
                            <?= h($row['meal_name']) ?>
                        </h2>

                        <span class="order-id">
                            Order #<?= (int)$row['id'] ?>
                        </span>

                    </div>

                    <p>
                        <strong>Cafeteria:</strong>
                        <?= h($row['cafeteria_name']) ?>
                    </p>

                    <p>
                        <strong>Quantity:</strong>
                        <?= (int)$row['quantity'] ?>
                    </p>

                    <p>
                        <strong>Total Price:</strong>
                        <?= number_format($total, 2) ?> JD
                    </p>

                    <p>
                        <strong>Status:</strong>

                        <span class="status <?= h($row['status']) ?> live-status">
                            <?= ucfirst(h($row['status'])) ?>
                        </span>
                    </p>

                    <div class="progress-track">

                        <span class="progress-step <?= $row['status'] === 'preparing' || $row['status'] === 'completed' ? 'active' : '' ?>">
                            Preparing
                        </span>

                        <span class="progress-line <?= $row['status'] === 'completed' ? 'active' : '' ?>"></span>

                        <span class="progress-step <?= $row['status'] === 'completed' ? 'active' : '' ?>">
                            Completed
                        </span>

                    </div>

                    <p>
                        <strong>Payment method:</strong>
                        <?= ucfirst(h($row['payment_method'] ?? 'cash')) ?>
                    </p>

                    <p>
                        <strong>Payment:</strong>

                        <span class="<?= h($row['payment_status']) ?> live-payment">
                            <?= ucfirst(h($row['payment_status'])) ?>
                        </span>
                    </p>

                    <?php if (
                        ($row['payment_method'] ?? 'cash') === 'online' &&
                        $row['payment_status'] !== 'paid'
                    ): ?>

                        <a
                            class="order-btn payment-btn"
                            href="payment.php?order_id=<?= (int)$row['id'] ?>">
                            Complete Online Payment
                        </a>

                    <?php endif; ?>

                    <?php if ($row['status'] === 'preparing' && $row['payment_status'] === 'unpaid'): ?>

                        <form
                            method="POST"
                            action="cancel_order.php"
                            class="inline-form"
                            onsubmit="return confirm('Cancel this order?')">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION['csrf_token']) ?>">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$row['id'] ?>">

                            <button
                                type="submit"
                                class="order-btn cancel-btn">
                                Cancel Order
                            </button>

                        </form>

                    <?php endif; ?>

                    <p class="order-date">
                        <strong>Order Date:</strong>
                        <?= h($row['created_at']) ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php endif; ?>

        <p
            id="tracking-updated"
            class="tracking-updated"
            aria-live="polite">
            Order statuses refresh automatically.
        </p>

    </div>

    <script>
        window.ORDER_TRACKING_URL = 'order_status_api.php';
    </script>

    <script src="order_tracking.js"></script>

</body>

</html>