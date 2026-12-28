<?php
session_start();
require_once "../database/db_connection.php";

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'canteen'
) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];

$accountStmt = $conn->prepare("
    SELECT cafeteria_id
    FROM users
    WHERE id = ? AND role = 'canteen'
");

$accountStmt->bind_param('i', $userId);
$accountStmt->execute();

$canteenAccount = $accountStmt->get_result()->fetch_assoc();
$cafeteriaId = (int)($canteenAccount['cafeteria_id'] ?? 0);

if ($cafeteriaId) {
    $stmt = $conn->prepare("
        SELECT
            o.id,
            o.quantity,
            o.status,
            o.payment_status,
            o.payment_method,
            o.created_at,
            u.name AS student_name,
            m.name AS meal_name,
            m.price,
            c.name AS cafeteria_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN meals m ON o.meal_id = m.id
        JOIN cafeterias c ON m.cafeteria_id = c.id
        WHERE m.cafeteria_id = ?
        ORDER BY o.created_at DESC
    ");

    $stmt->bind_param('i', $cafeteriaId);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = false;
}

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
    <title>View Orders</title>
    <link rel="stylesheet" href="../assets/css/orderstyle.css">
</head>

<body>

    <div class="navbar">
        <a href="../canteen/dashboard.php">Dashboard</a>
        <a href="../orders/manage.php">Manage Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>

    <div class="container">

        <h1>View Orders</h1>

        <?php if (!$cafeteriaId): ?>

            <div class="notice error">
                Your canteen account has not been assigned to a cafeteria.
                Contact the administrator.
            </div>

        <?php elseif (!$result || $result->num_rows === 0): ?>

            <div class="empty-state">
                <h3>No Orders Found</h3>
            </div>

        <?php else: ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <div class="order-card">

                    <div class="order-heading">
                        <h2><?= h($row['meal_name']) ?></h2>
                        <span class="order-id">
                            Order #<?= (int)$row['id'] ?>
                        </span>
                    </div>

                    <p>
                        <strong>Student:</strong>
                        <?= h($row['student_name']) ?>
                    </p>

                    <p>
                        <strong>Cafeteria:</strong>
                        <?= h($row['cafeteria_name']) ?>
                    </p>

                    <p>
                        <strong>Quantity:</strong>
                        <?= (int)$row['quantity'] ?>
                    </p>

                    <p>
                        <strong>Total:</strong>
                        <?= number_format(
                            (float)$row['price'] * (int)$row['quantity'],
                            2
                        ) ?> JD
                    </p>

                    <p>
                        <strong>Order status:</strong>
                        <span class="status <?= h($row['status']) ?>">
                            <?= ucfirst(h($row['status'])) ?>
                        </span>
                    </p>

                    <p>
                        <strong>Payment:</strong>
                        <?= ucfirst(h($row['payment_method'])) ?> —
                        <span class="<?= h($row['payment_status']) ?>">
                            <?= ucfirst(h($row['payment_status'])) ?>
                        </span>
                    </p>

                    <p>
                        <strong>Order date:</strong>
                        <?= h($row['created_at']) ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php endif; ?>

    </div>

</body>

</html>