<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Manager can access
Auth::requireRole(2);

// Fetch all users
$stmt = $pdo->query("
    SELECT 
        users.id,
        users.name,
        users.email,
        users.status,
        users.created_at,
        users.profile_image,
        roles.role_name
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    ORDER BY users.id DESC
");

$users = $stmt->fetchAll();

$name = SessionManager::get("user_name");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users - Manager</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #dee2e6;
        }

        .default-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #0d6efd;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

    </style>

</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-primary px-4">

        <span class="navbar-brand">
            Manager Panel
        </span>

        <div>
            <a href="dashboard.php" class="btn btn-light btn-sm">
                Dashboard
            </a>

            <a href="../auth/logout.php" class="btn btn-danger btn-sm">
                Logout
            </a>
        </div>

    </nav>

    <div class="container mt-5">

        <h3 class="mb-2">Manage Users</h3>

        <p class="text-muted">
            Welcome, <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>!
            You can view all registered users.
        </p>

        <div class="card shadow-sm border-0 mt-4">

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-primary">

                            <tr>
                                <th>ID</th>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created At</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (count($users) > 0): ?>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td>
                                            <?php echo (int)$user["id"]; ?>
                                        </td>

                                        <td>

                                            <?php
$imageName = basename($user["profile_image"] ?? "");
$imagePath = __DIR__ . "/../uploads/profiles/" . $imageName;
?>

<?php if (!empty($imageName) && is_file($imagePath)): ?>

    <img
        src="../uploads/profiles/<?php echo htmlspecialchars($imageName, ENT_QUOTES, 'UTF-8'); ?>"
        class="user-avatar"
        alt="Profile Photo"
    >

<?php else: ?>

    <span class="default-avatar">
        <?php echo htmlspecialchars(
            strtoupper(substr($user["name"], 0, 1)),
            ENT_QUOTES,
            'UTF-8'
        ); ?>
    </span>

<?php endif; ?>

                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($user["name"], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($user["role_name"], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>

                                        <td>

                                            <?php if ($user["status"] == "active"): ?>

                                                <span class="badge bg-success">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">
                                                    Inactive
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                           <?php echo htmlspecialchars($user["created_at"], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="text-center">
                                        No users found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</body>
</html>