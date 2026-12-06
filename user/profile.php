<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Allow only logged-in users
Auth::check();

// Get Logged-in User ID
$userId = SessionManager::get("user_id");

// Fetch Logged-in User Details
$stmt = $pdo->prepare("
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
    WHERE users.id = ?
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit("User not found!");
}

// Secure Profile Image Path
$imageName = basename($user["profile_image"] ?? "");

$imagePath = __DIR__ . "/../uploads/profiles/" . $imageName;

$hasProfileImage = (
    !empty($imageName) &&
    is_file($imagePath)
);

// Reusable HTML Escape Function
function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .profile-card {
            border: none;
            border-radius: 15px;
        }

        .profile-image {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0d6efd;
        }

        .default-avatar {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background-color: #0d6efd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 45px;
            font-weight: bold;
            margin: auto;
        }

        .profile-table th {
            width: 180px;
            background-color: #f8fafc;
        }

        .profile-table td,
        .profile-table th {
            padding: 14px;
            vertical-align: middle;
        }

        @media (max-width: 576px) {

            .card-body {
                padding: 20px !important;
            }

            .profile-table th {
                width: 120px;
            }

        }

    </style>

</head>

<body>

    <!-- Navbar -->

    <nav class="navbar navbar-dark bg-primary px-4">

        <span class="navbar-brand">
            User Panel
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


    <!-- Profile Section -->

    <div class="container mt-5 mb-5">

        <div class="card shadow-sm profile-card">

            <div class="card-body p-5">

                <h3 class="text-primary mb-4">
                    My Profile
                </h3>


                <!-- Profile Picture -->

                <div class="text-center mb-4">

                    <?php if ($hasProfileImage): ?>

                        <img
                            src="../uploads/profiles/<?= e($imageName) ?>"
                            alt="Profile Picture"
                            class="profile-image shadow"
                        >

                    <?php else: ?>

                        <div class="default-avatar shadow">

                            <?= e(strtoupper(substr($user["name"], 0, 1))) ?>

                        </div>

                    <?php endif; ?>


                    <h4 class="mt-3 mb-1">
                        <?= e($user["name"]) ?>
                    </h4>

                    <p class="text-muted">
                        <?= e($user["role_name"]) ?>
                    </p>


                    <a
                        href="../auth/profile_picture.php"
                        class="btn btn-primary btn-sm"
                    >
                        Change Profile Picture
                    </a>

                </div>


                <hr>


                <!-- User Details -->

                <h5 class="mb-3">
                    Personal Information
                </h5>


                <div class="table-responsive">

                    <table class="table table-bordered profile-table">

                        <tr>

                            <th>User ID</th>

                            <td>
                                <?= (int)$user["id"] ?>
                            </td>

                        </tr>


                        <tr>

                            <th>Name</th>

                            <td>
                                <?= e($user["name"]) ?>
                            </td>

                        </tr>


                        <tr>

                            <th>Email</th>

                            <td>
                                <?= e($user["email"]) ?>
                            </td>

                        </tr>


                        <tr>

                            <th>Role</th>

                            <td>
                                <?= e($user["role_name"]) ?>
                            </td>

                        </tr>


                        <tr>

                            <th>Status</th>

                            <td>

                                <?php if ($user["status"] === "active"): ?>

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-danger">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>


                        <tr>

                            <th>Registered On</th>

                            <td>
                                <?= e($user["created_at"]) ?>
                            </td>

                        </tr>

                    </table>

                </div>


                <!-- Profile Actions -->

                <div class="mt-4">

                    <a
                        href="edit_profile.php"
                        class="btn btn-primary"
                    >
                        Edit My Profile
                    </a>

                    <a
                        href="../auth/change_password.php"
                        class="btn btn-outline-success"
                    >
                        Change Password
                    </a>

                    <a
                        href="dashboard.php"
                        class="btn btn-outline-secondary"
                    >
                        Back to Dashboard
                    </a>

                </div>


                <div class="alert alert-success mt-4 mb-0">

                    Your profile information is displayed successfully!

                </div>

            </div>

        </div>

    </div>

</body>

</html>