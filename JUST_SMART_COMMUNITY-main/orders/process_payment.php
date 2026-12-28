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
$simulationResult = $_POST['simulation_result'] ?? '';
$attemptToken = $_POST['attempt_token'] ?? '';

if (
    !$orderId ||
    !in_array($simulationResult, ['success', 'failed'], true) ||
    !is_string($attemptToken) ||
    !preg_match('/\A[a-f0-9]{64}\z/', $attemptToken)
) {
    http_response_code(422);
    exit('Invalid payment request.');
}

$userId = (int)$_SESSION['user_id'];
$transactionStarted = false;

try {
    $conn->begin_transaction();
    $transactionStarted = true;

    $stmt = $conn->prepare("
        SELECT
            o.id,
            o.user_id,
            o.payment_status,
            o.payment_method,
            o.quantity,
            m.price
        FROM orders o
        JOIN meals m ON o.meal_id = m.id
        WHERE o.id = ?
          AND o.user_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param('ii', $orderId, $userId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    if (!$order || $order['payment_method'] !== 'online') {
        throw new RuntimeException('This order is not eligible for online payment.');
    }

    if ($order['payment_status'] === 'paid') {
        $conn->commit();
        $transactionStarted = false;
        header('Location: payment.php?order_id=' . $orderId);
        exit();
    }

    if ($order['payment_status'] !== 'unpaid') {
        throw new RuntimeException('The order payment status is invalid.');
    }

    // The same form submission must not create more than one payment attempt.
    $duplicateStmt = $conn->prepare(" 
        SELECT id
        FROM payments
        WHERE idempotency_key = ?
        LIMIT 1
    ");
    $duplicateStmt->bind_param('s', $attemptToken);
    $duplicateStmt->execute();
    $duplicateAttempt = $duplicateStmt->get_result()->fetch_assoc();

    if ($duplicateAttempt) {
        $conn->commit();
        $transactionStarted = false;
        header('Location: payment.php?order_id=' . $orderId);
        exit();
    }

    $amount = round((float)$order['price'] * (int)$order['quantity'], 2);
    $reference = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
    $paymentMethod = 'online';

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
        VALUES (?, ?, ?, ?, ?, ?, NULL, ?)
    ");

    $paymentStmt->bind_param(
        'iisdsss',
        $orderId,
        $userId,
        $reference,
        $amount,
        $paymentMethod,
        $simulationResult,
        $attemptToken
    );
    $paymentStmt->execute();

    if ($simulationResult === 'success') {
        $updateStmt = $conn->prepare("
            UPDATE orders
            SET payment_status = 'paid',
                paid_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND user_id = ?
              AND payment_method = 'online'
              AND payment_status = 'unpaid'
        ");

        $updateStmt->bind_param('ii', $orderId, $userId);
        $updateStmt->execute();

        if ($updateStmt->affected_rows !== 1) {
            throw new RuntimeException('Payment status could not be confirmed.');
        }
    }

    $conn->commit();
    $transactionStarted = false;

    header(
        'Location: view.php?payment=' .
        ($simulationResult === 'success' ? 'success' : 'failed')
    );
    exit();

} catch (Throwable $e) {
    if ($transactionStarted) {
        $conn->rollback();
    }

    error_log('Payment simulation error: ' . $e->getMessage());
    http_response_code(400);
    echo 'The payment simulation could not be completed. Please return to My Orders and try again.';
}
