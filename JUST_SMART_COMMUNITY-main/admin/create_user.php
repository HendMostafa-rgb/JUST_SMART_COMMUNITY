<?php

session_start();
require_once "../database/db_connection.php";

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

$cafeterias = $conn->query("
    SELECT id, name
    FROM cafeterias
    ORDER BY name
");

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['create'])
) {
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $cafeteriaId = filter_input(
        INPUT_POST,
        'cafeteria_id',
        FILTER_VALIDATE_INT
    );

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        !in_array($role, ['student', 'canteen', 'admin'], true)
    ) {
        $error = 'Please enter valid user details. Password must be at least 8 characters.';
    } elseif ($role === 'canteen' && !$cafeteriaId) {
        $error = 'Please select the cafeteria managed by this account.';
    } else {
        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
        ");

        $check->bind_param('s', $email);
        $check->execute();

        if ($check->get_result()->num_rows) {
            $error = 'Email already exists.';
        } else {
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $assignedCafeteria = $role === 'canteen'
                ? $cafeteriaId
                : null;

            $stmt = $conn->prepare("
                INSERT INTO users (
                    name,
                    email,
                    password,
                    role,
                    cafeteria_id
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                'ssssi',
                $name,
                $email,
                $hashedPassword,
                $role,
                $assignedCafeteria
            );

            if ($stmt->execute()) {
                header("Location: manage_users.php");
                exit();
            }

            $error = 'Failed to create user.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create User</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <div class="navbar">
        <a href="dashboard.php">Dashboard</a>
        <a href="../auth/logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="card">

            <h1 class="page-title">Create New User</h1>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <label>Name</label>
                <input type="text" name="name" required>

                <label>Email</label>
                <input type="email" name="email" required>

                <label>Password (at least 8 characters)</label>
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required>

                <label>Role</label>
                <select name="role" id="role" required>
                    <option value="">Select Role</option>
                    <option value="student">Student</option>
                    <option value="canteen">Canteen</option>
                    <option value="admin">Admin</option>
                </select>

                <label>Cafeteria (required for Canteen)</label>
                <select name="cafeteria_id">
                    <option value="">Select Cafeteria</option>

                    <?php while ($cafeteria = $cafeterias->fetch_assoc()): ?>
                        <option value="<?= (int)$cafeteria['id'] ?>">
                            <?= htmlspecialchars($cafeteria['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endwhile; ?>

                </select>

                <button class="btn btn-primary" type="submit" name="create">
                    Create User
                </button>

            </form>

        </div>
    </div>

</body>

</html>