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

$orderId = filter_input(
    INPUT_GET,
    'order_id',
    FILTER_VALIDATE_INT
);

$userId = (int)$_SESSION['user_id'];
$attemptToken = bin2hex(random_bytes(32));

if (!$orderId) {
    header('Location: view.php');
    exit();
}

$stmt = $conn->prepare("
    SELECT
        o.id,
        o.quantity,
        o.status,
        o.payment_status,
        o.payment_method,
        o.created_at,
        m.name AS meal_name,
        m.price,
        c.name AS cafeteria_name
    FROM orders o
    JOIN meals m ON o.meal_id = m.id
    JOIN cafeterias c ON m.cafeteria_id = c.id
    WHERE o.id = ?
    AND o.user_id = ?
");

$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();

if (
    !$order ||
    $order['payment_method'] !== 'online'
) {
    header('Location: view.php');
    exit();
}

$historyStmt = $conn->prepare("
    SELECT
        transaction_reference,
        amount,
        status,
        payment_method,
        created_at
    FROM payments
    WHERE order_id = ?
    ORDER BY created_at DESC
");

$historyStmt->bind_param('i', $orderId);
$historyStmt->execute();

$history = $historyStmt->get_result();

function h($v)
{
    return htmlspecialchars(
        (string)$v,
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

    <title>Simulated Online Payment</title>

    <link
        rel="stylesheet"
        href="../assets/css/orderstyle.css">
</head>

<body>

    <div class="navbar">
        <a href="../student/dashboard.php">Dashboard</a>
        <a href="view.php">My Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>

    <div class="container payment-container">

        <h1>Online Payment Simulation</h1>

        <div class="payment-disclaimer">
            Demo environment only. No real payment or bank-card details are collected.
        </div>

        <div class="order-card">

            <div class="order-heading">

                <h2>
                    Order #<?= (int)$order['id'] ?>
                </h2>

                <span class="<?= h($order['payment_status']) ?>">
                    <?= ucfirst(h($order['payment_status'])) ?>
                </span>

            </div>

            <p>
                <strong>Item:</strong>
                <?= h($order['meal_name']) ?>
            </p>

            <p>
                <strong>Cafeteria:</strong>
                <?= h($order['cafeteria_name']) ?>
            </p>

            <p>
                <strong>Quantity:</strong>
                <?= (int)$order['quantity'] ?>
            </p>

            <p class="payment-total">
                <strong>Amount:</strong>
                <?= number_format(
                    (float)$order['price'] * (int)$order['quantity'],
                    2
                ) ?> JD
            </p>

            <?php if ($order['payment_status'] === 'paid'): ?>

                <div class="notice success">
                    This order has already been paid. No further payment is required.
                </div>

            <?php else: ?>

                <p>
                    Choose a simulation outcome to test the payment workflow:
                </p>

                <form
                    method="POST"
                    action="process_payment.php"
                    class="payment-actions">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['csrf_token']) ?>">

                    <input
                        type="hidden"
                        name="order_id"
                        value="<?= (int)$order['id'] ?>">

                    <input
                        type="hidden"
                        name="attempt_token"
                        value="<?= h($attemptToken) ?>">

                    <button
                        class="order-btn"
                        type="submit"
                        name="simulation_result"
                        value="success">
                        Simulate Successful Payment
                    </button>

                    <button
                        class="order-btn simulate-fail"
                        type="submit"
                        name="simulation_result"
                        value="failed">
                        Simulate Failed Payment
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <section class="order-card">

            <h2>Payment Attempts</h2>

            <?php if ($history->num_rows === 0): ?>

                <p>No payment attempts yet.</p>

            <?php else: ?>

                <div class="table-wrap">

                    <table class="payment-table">

                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Result</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($attempt = $history->fetch_assoc()): ?>

                                <tr>

                                    <td><?= h($attempt['transaction_reference']) ?></td>
                                    <td><?= number_format((float)$attempt['amount'], 2) ?> JD</td>
                                    <td><?= ucfirst(h($attempt['payment_method'])) ?></td>
                                    <td><?= ucfirst(h($attempt['status'])) ?></td>
                                    <td><?= h($attempt['created_at']) ?></td>
                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <a href="view.php">
            ← Back to My Orders
        </a>

    </div>

</body>

</html>