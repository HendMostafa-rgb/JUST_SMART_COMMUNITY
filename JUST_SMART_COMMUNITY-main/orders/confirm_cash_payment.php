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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !is_string($postToken) ||
    $postToken === '' ||
    !hash_equals($sessionToken, $postToken)
) {
    http_response_code(403);
    exit('Invalid request token.');
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$canteenUserId = (int)$_SESSION['user_id'];

if (!$orderId) {
    header('Location: manage.php');
    exit();
}

$transactionStarted = false;

try {
    $conn->begin_transaction();
    $transactionStarted = true;

    $accountStmt = $conn->prepare("
        SELECT cafeteria_id
        FROM users
        WHERE id = ?
          AND role = 'canteen'
        FOR UPDATE
    ");
    $accountStmt->bind_param('i', $canteenUserId);
    $accountStmt->execute();
    $account = $accountStmt->get_result()->fetch_assoc();
    $cafeteriaId = (int)($account['cafeteria_id'] ?? 0);

    if (!$cafeteriaId) {
        throw new RuntimeException('Canteen account is not assigned to a cafeteria.');
    }

    $orderStmt = $conn->prepare("
        SELECT
            o.id,
            o.user_id AS student_id,
            o.payment_status,
            o.payment_method,
            o.quantity,
            m.price
        FROM orders o
        JOIN meals m ON o.meal_id = m.id
        WHERE o.id = ?
          AND m.cafeteria_id = ?
        FOR UPDATE
    ");

    $orderStmt->bind_param('ii', $orderId, $cafeteriaId);
    $orderStmt->execute();
    $order = $orderStmt->get_result()->fetch_assoc();

    if (
        !$order ||
        $order['payment_method'] !== 'cash' ||
        $order['payment_status'] !== 'unpaid' ||
        empty($order['student_id'])
    ) {
        throw new RuntimeException('This order is not awaiting cash confirmation for your cafeteria.');
    }

    $amount = round((float)$order['price'] * (int)$order['quantity'], 2);
    $reference = 'CASH-' . strtoupper(bin2hex(random_bytes(6)));
    $status = 'success';
    $method = 'cash';
    $studentId = (int)$order['student_id'];

    $paymentStmt = $conn->prepare("
        INSERT INTO payments (
            order_id,
            user_id,
            transaction_reference,
            amount,
            payment_method,
            status,
            confirmed_by,
            idempotency_key
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, NULL)
    ");

    $paymentStmt->bind_param(
        'iisdssi',
        $orderId,
        $studentId,
        $reference,
        $amount,
        $method,
        $status,
        $canteenUserId
    );
    $paymentStmt->execute();

    $updateStmt = $conn->prepare("
        UPDATE orders
        SET payment_status = 'paid',
            paid_at = CURRENT_TIMESTAMP
        WHERE id = ?
          AND payment_method = 'cash'
          AND payment_status = 'unpaid'
    ");

    $updateStmt->bind_param('i', $orderId);
    $updateStmt->execute();

    if ($updateStmt->affected_rows !== 1) {
        throw new RuntimeException('Cash confirmation could not be saved.');
    }

    $conn->commit();
    $transactionStarted = false;

    header('Location: manage.php?cash=confirmed');
    exit();

} catch (Throwable $e) {
    if ($transactionStarted) {
        $conn->rollback();
    }

    error_log('Cash confirmation error: ' . $e->getMessage());
    header('Location: manage.php?cash=error');
    exit();
}
