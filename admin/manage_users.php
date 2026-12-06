<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

Auth::requireRole(1);

SessionManager::start();

if (!SessionManager::get("csrf_token")) {
    SessionManager::set("csrf_token", bin2hex(random_bytes(32)));
}

// Fetch all users
$sql = "SELECT users.*, roles.role_name
        FROM users
        JOIN roles ON users.role_id = roles.id
        ORDER BY users.id DESC";

$stmt = $pdo->query($sql);
$users = $stmt->fetchAll();

$name = SessionManager::get("user_name");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            min-height: 100vh;
            background-color: #172554;
            color: white;
            padding: 25px 15px;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 40px;
            padding-left: 10px;
        }

        .sidebar a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #2563eb;
            color: white;
        }

        .main-content {
            padding: 30px;
        }

        .topbar {
            background-color: white;
            padding: 18px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content-card {
            background-color: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 14px;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            font-size: 14px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .role-badge {
            background-color: #e0e7ff;
            color: #3730a3;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .status-active {
            background-color: #dcfce7;
            color: #166534;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        @media (max-width: 767px) {

            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
            }

        }
.user-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
}

.default-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background-color: #2563eb;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 17px;
}
    </style>

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- Sidebar -->

        <div class="col-md-3 col-lg-2 sidebar">

            <div class="brand">
                <i class="bi bi-grid-1x2-fill"></i>
                WebApp
            </div>

            <a href="dashboard.php">
                <i class="bi bi-speedometer2 me-2"></i>
                Dashboard
            </a>

            <a href="manage_users.php" class="active">
                <i class="bi bi-people me-2"></i>
                Manage Users
            </a>

            <a href="add_user.php">
                <i class="bi bi-person-plus me-2"></i>
                Add User
            </a>

            <hr>

            <a href="../auth/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </a>

        </div>


        <!-- Main Content -->

        <div class="col-md-9 col-lg-10 main-content">

            <!-- Topbar -->

            <div class="topbar">

                <div>
                    <h4 class="mb-0">Manage Users</h4>
                    <small class="text-muted">Manage all registered users</small>
                </div>

                <div>
                    <i class="bi bi-person-circle me-2"></i>
                    <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                </div>

            </div>


            <!-- Page Heading -->

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                <div>
                    <h4>User Management</h4>
                    <p class="text-muted mb-0">
                        View, edit and manage application users.
                    </p>
                </div>

                <a href="add_user.php" class="btn btn-primary">
                    <i class="bi bi-person-plus me-2"></i>
                    Add New User
                </a>

            </div>


            <!-- User Table -->

            <div class="content-card">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                    <h5 class="mb-0">All Users (<?= count($users) ?>)</h5>

                    <div>
                        <input
                            type="text"
                            id="userSearch"
                            class="form-control"
                            placeholder="Search users..."
                        >
                    </div>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle" id="usersTable">

                        <thead>

                            <tr>
    <th>ID</th>
    <th>Photo</th>
    <th>Name</th>
    <th>Email</th>
    <th>Role</th>
    <th>Status</th>
    <th>Actions</th>
</tr>

                        </thead>

                        <tbody>

                            <?php if (count($users) > 0): ?>

                                <?php foreach ($users as $user): ?>

                                    <tr>

                                        <td><?= htmlspecialchars($user['id']) ?></td>
                                        <td>

    <?php
$imageName = basename($user['profile_image'] ?? "");
$imagePath = __DIR__ . "/../uploads/profiles/" . $imageName;
?>

<?php if (!empty($imageName) && is_file($imagePath)): ?>

    <img
        src="../uploads/profiles/<?= htmlspecialchars($imageName, ENT_QUOTES, 'UTF-8') ?>"
        alt="User Profile"
        class="user-avatar"
    >

<?php else: ?>

    <div class="default-avatar">
        <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?>
    </div>

<?php endif; ?>

</td>

                                        <td>
                                            <strong>
                                               <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </strong>
                                        </td>

                                        <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>

                                        <td>
                                            <span class="role-badge">
                                                <<?= htmlspecialchars($user['role_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                        <td>

                                            <?php if ($user['status'] == 'active'): ?>

                                                <span class="status-active">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="status-inactive">
                                                    Inactive
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <a
                                                href="edit_user.php?id=<?= (int)$user['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <form
                                                action="delete_user.php"
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this user?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$user['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars(SessionManager::get('csrf_token'), ENT_QUOTES, 'UTF-8')?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                    Delete
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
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

</div>


<!-- Search Functionality -->

<script>

    document.getElementById("userSearch").addEventListener("keyup", function () {

        let searchValue = this.value.toLowerCase();

        let rows = document.querySelectorAll("#usersTable tbody tr");

        rows.forEach(function (row) {

            let rowText = row.innerText.toLowerCase();

            row.style.display = rowText.includes(searchValue) ? "" : "none";

        });

    });

</script>

</body>
</html>