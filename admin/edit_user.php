?variant="standard" title="edit_user.php – Complete Code" id="62841"}
<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

Auth::requireRole(1);

SessionManager::start();

// Generate CSRF Token
if (!SessionManager::get("csrf_token")) {
    SessionManager::set("csrf_token", bin2hex(random_bytes(32)));
}

// Get User ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid User ID!");
}

// Fetch User Details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    die("User Not Found!");
}

$message = "";
$messageType = "";

// Fetch Roles
$roles = $pdo->query(
    "SELECT id, role_name FROM roles"
)->fetchAll();

// Update User
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role_id = filter_input(INPUT_POST, "role_id", FILTER_VALIDATE_INT);
    $status = $_POST["status"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (
        !hash_equals(SessionManager::get("csrf_token"), $token)
    ) {

        $message = "Invalid Security Token!";
        $messageType = "danger";

    } elseif (
    $name === "" ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    !in_array($role_id, array_column($roles, "id")) ||
    !in_array($status, ["active", "inactive"], true)
) {

    $message = "Please enter valid information!";
    $messageType = "danger";

        $message = "Please enter valid information!";
        $messageType = "danger";

    } else {

        // Check if Email Already Exists
        $check = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ?"
        );

        $check->execute([$email, $id]);

        if ($check->fetch()) {

            $message = "Email already exists!";
            $messageType = "danger";

        } else {

            // Update User Details
            $update = $pdo->prepare(
                "UPDATE users
                 SET name = ?, email = ?, role_id = ?, status = ?
                 WHERE id = ?"
            );

            $update->execute([
    $name,
    $email,
    $role_id,
    $status,
    $id
]);

// Invalidate sessions if account role/status changes
if (
    (int)$user["role_id"] !== (int)$role_id ||
    $user["status"] !== $status
) {
    $sessionStmt = $pdo->prepare("
        UPDATE users
        SET session_version = session_version + 1
        WHERE id = ?
    ");

    $sessionStmt->execute([$id]);

    // Delete Remember Me tokens
    $rememberStmt = $pdo->prepare("
        DELETE FROM remember_tokens
        WHERE user_id = ?
    ");

    $rememberStmt->execute([$id]);
}

session_regenerate_id(true);

header("Location: manage_users.php");
exit;
        }
    }

    // Preserve entered values if validation fails
    $user["name"] = $name;
    $user["email"] = $email;
    $user["role_id"] = $role_id ?: $user["role_id"];
    $user["status"] = $status;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User</title>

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
            padding: 30px;
            border-radius: 12px;
            max-width: 750px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .form-label {
            font-weight: 600;
            color: #334155;
        }

        .form-control,
        .form-select {
            padding: 11px;
            border-radius: 8px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37,99,235,0.15);
        }

        @media (max-width: 767px) {

            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
            }

            .content-card {
                padding: 20px;
            }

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
                    <h4 class="mb-0">Edit User</h4>
                    <small class="text-muted">Update user information</small>
                </div>

                <div>
                    <i class="bi bi-person-circle me-2"></i>
                    <?= htmlspecialchars(SessionManager::get("user_name")) ?>
                </div>

            </div>


            <!-- Page Heading -->

            <div class="mb-4">

                <h4>Edit User Information</h4>

                <p class="text-muted">
                    Update the details of the selected user.
                </p>

            </div>


            <!-- Form Card -->

            <div class="content-card">

                <div class="mb-4">

                    <h5>
                        <i class="bi bi-pencil-square text-primary me-2"></i>
                        User Information
                    </h5>

                    <p class="text-muted small">
                        Modify the required user details.
                    </p>

                </div>


                <!-- Message -->

                <?php if ($message !== ""): ?>

                    <div class="alert alert-<?= $messageType ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>

                <?php endif; ?>


                <!-- Edit User Form -->

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(SessionManager::get("csrf_token")) ?>"
                    >


                    <!-- Name -->

                    <div class="mb-3">

                        <label class="form-label">Full Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?= htmlspecialchars($user['name']) ?>"
                            required
                        >

                    </div>


                    <!-- Email -->

                    <div class="mb-3">

                        <label class="form-label">Email Address</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= htmlspecialchars($user['email']) ?>"
                            required
                        >

                    </div>


                    <!-- Role -->

                    <div class="mb-3">

                        <label class="form-label">Select Role</label>

                        <select name="role_id" class="form-select" required>

                            <?php foreach ($roles as $role): ?>

                                <option
                                    value="<?= $role['id'] ?>"
                                    <?= ($user['role_id'] == $role['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($role['role_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Status -->

                    <div class="mb-4">

                        <label class="form-label">Account Status</label>

                        <select name="status" class="form-select" required>

                            <option
                                value="active"
                                <?= ($user['status'] == 'active') ? 'selected' : '' ?>
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?= ($user['status'] == 'inactive') ? 'selected' : '' ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- Buttons -->

                    <div class="d-flex gap-2 flex-wrap">

                        <button type="submit" class="btn btn-primary px-4">

                            <i class="bi bi-check-circle me-2"></i>
                            Update User

                        </button>

                        <a href="manage_users.php" class="btn btn-outline-secondary px-4">

                            Cancel

                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

</body>
</html>