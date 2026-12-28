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

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    if (!$id) {

        $message = 'Invalid user.';
    } elseif ($action === 'delete') {

        $stmt = $conn->prepare("
            DELETE FROM users
            WHERE id = ?
            AND role <> 'admin'
        ");

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $message = $stmt->affected_rows
            ? 'User deleted.'
            : 'User could not be deleted.';
    } elseif ($action === 'update') {

        $role = $_POST['role'] ?? '';

        $cafeteriaId = filter_input(
            INPUT_POST,
            'cafeteria_id',
            FILTER_VALIDATE_INT
        );

        if (
            !in_array(
                $role,
                ['student', 'canteen', 'admin'],
                true
            ) ||
            ($role === 'canteen' && !$cafeteriaId)
        ) {

            $message = 'A canteen user must be assigned to exactly one cafeteria.';
        } else {

            $assignedCafeteria = null;

            if ($role === 'canteen') {

                $check = $conn->prepare("
                    SELECT id
                    FROM cafeterias
                    WHERE id = ?
                ");

                $check->bind_param('i', $cafeteriaId);
                $check->execute();

                if (!$check->get_result()->fetch_assoc()) {

                    $message = 'Invalid cafeteria selected.';
                } else {

                    $assignedCafeteria = $cafeteriaId;
                }
            }

            if ($role !== 'canteen' || $assignedCafeteria !== null) {

                $stmt = $conn->prepare("
                    UPDATE users
                    SET role = ?, cafeteria_id = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    'sii',
                    $role,
                    $assignedCafeteria,
                    $id
                );

                $stmt->execute();

                $message = 'User updated.';
            }
        }
    }
}

$users = $conn->query("
    SELECT
        u.id,
        u.name,
        u.email,
        u.role,
        u.cafeteria_id,
        c.name AS cafeteria_name
    FROM users u
    LEFT JOIN cafeterias c
        ON u.cafeteria_id = c.id
    ORDER BY u.id
");

$cafeterias = $conn->query("
    SELECT id, name
    FROM cafeterias
    ORDER BY name
");

$cafeteriaOptions = $cafeterias->fetch_all(MYSQLI_ASSOC);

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

    <title>Manage Users</title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css">

</head>

<body>

    <div class="navbar">

        <a href="dashboard.php">Dashboard</a>

        <a href="../auth/logout.php">Logout</a>

    </div>

    <div class="container">

        <h1 class="page-title">Manage Users</h1>

        <?php if ($message): ?>

            <div class="alert">
                <?= h($message) ?>
            </div>

        <?php endif; ?>

        <table border="1" cellpadding="10">

            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role & Cafeteria</th>
                <th>Actions</th>
            </tr>

            <?php while ($row = $users->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?= (int)$row['id'] ?>
                    </td>

                    <td>
                        <?= h($row['name']) ?>
                    </td>

                    <td>
                        <?= h($row['email']) ?>
                    </td>

                    <td>

                        <form method="POST" class="user-update-form">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION['csrf_token']) ?>">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$row['id'] ?>">

                            <input
                                type="hidden"
                                name="action"
                                value="update">

                            <select
                                name="role"
                                class="role-select">

                                <option
                                    value="student"
                                    <?= $row['role'] === 'student' ? 'selected' : '' ?>>
                                    Student
                                </option>

                                <option
                                    value="canteen"
                                    <?= $row['role'] === 'canteen' ? 'selected' : '' ?>>
                                    Canteen
                                </option>

                                <option
                                    value="admin"
                                    <?= $row['role'] === 'admin' ? 'selected' : '' ?>>
                                    Admin
                                </option>

                            </select>

                            <div
                                class="cafeteria-field"
                                <?= $row['role'] !== 'canteen' ? 'hidden' : '' ?>>

                                <select name="cafeteria_id">

                                    <option value="">
                                        Select Cafeteria
                                    </option>

                                    <?php foreach ($cafeteriaOptions as $cafeteria): ?>

                                        <option
                                            value="<?= (int)$cafeteria['id'] ?>"
                                            <?= (int)$row['cafeteria_id'] === (int)$cafeteria['id'] ? 'selected' : '' ?>>
                                            <?= h($cafeteria['name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <button
                                class="btn btn-primary"
                                type="submit">
                                Update
                            </button>

                        </form>

                        <?php if ($row['role'] === 'canteen'): ?>

                            <small class="assigned-cafeteria">

                                Assigned:
                                <?= h($row['cafeteria_name'] ?? 'Not assigned') ?>

                            </small>

                        <?php endif; ?>

                    </td>

                    <td>

                        <form
                            method="POST"
                            onsubmit="return confirm('Delete this user?')">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION['csrf_token']) ?>">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$row['id'] ?>">

                            <input
                                type="hidden"
                                name="action"
                                value="delete">

                            <button
                                class="btn btn-danger"
                                type="submit">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        </table>

        <br>

        <a href="dashboard.php">Back To Dashboard</a>

    </div>

    <script>
        document.querySelectorAll('.user-update-form').forEach(form => {

            const roleSelect = form.querySelector('.role-select');

            const cafeteriaField = form.querySelector('.cafeteria-field');

            const cafeteriaSelect = cafeteriaField.querySelector('select');

            function toggleCafeteriaField() {

                const isCanteen = roleSelect.value === 'canteen';

                cafeteriaField.hidden = !isCanteen;

                cafeteriaSelect.required = isCanteen;

            }

            roleSelect.addEventListener(
                'change',
                toggleCafeteriaField
            );

            toggleCafeteriaField();

        });
    </script>

</body>

</html>