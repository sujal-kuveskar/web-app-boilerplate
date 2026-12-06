<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only User can access
Auth::requireRole(3);

// Get User Information
$user_id = SessionManager::get("user_id");
$name = SessionManager::get("user_name") ?? "User";

// Fetch Profile Image
$stmt = $pdo->prepare("
    SELECT profile_image
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

$profile_image = $user["profile_image"] ?? null;

// Secure Profile Image Path
$imageName = basename($profile_image ?? "");

$imagePath = __DIR__ . "/../uploads/profiles/" . $imageName;

$hasProfileImage = (
    !empty($imageName) &&
    is_file($imagePath)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {
            font-family: Arial, sans-serif;
        }

        .profile-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #0d6efd;
        }

        .default-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #0d6efd;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            font-weight: bold;
        }

        .dashboard-card {
            border-radius: 15px;
        }

    </style>

</head>

<body class="bg-light">

    <!-- Navbar -->

    <nav class="navbar navbar-dark bg-primary px-4">

        <span class="navbar-brand">
            Web App Boilerplate - User
        </span>

        <a href="../auth/logout.php" class="btn btn-light">
            Logout
        </a>

    </nav>


    <!-- Dashboard -->

    <div class="container mt-5">

        <div class="card shadow-sm border-0 dashboard-card">

            <div class="card-body p-5">

                <!-- User Profile -->

                <div class="d-flex align-items-center gap-3 mb-4">

                    <?php if ($hasProfileImage): ?>

                        <img
                            src="../uploads/profiles/<?= htmlspecialchars($imageName, ENT_QUOTES, 'UTF-8') ?>"
                            class="profile-avatar"
                            alt="Profile Photo"
                        >

                    <?php else: ?>

                        <div class="default-avatar">
                            <?= htmlspecialchars(strtoupper(substr($name, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                        </div>

                    <?php endif; ?>


                    <div>

                        <h2 class="text-primary mb-1">

                            Welcome,
                            <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>!

                        </h2>

                        <p class="text-muted mb-0">
                            User Account
                        </p>

                    </div>

                </div>


                <!-- Dashboard Information -->

                <h4 class="mt-3">
                    User Dashboard
                </h4>

                <p class="text-muted">
                    You are successfully logged in as a User.
                </p>

                <hr>


                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>
                    User Access Granted!
                </div>


                <!-- Quick Actions -->

                <h5 class="mb-3">
                    Quick Actions
                </h5>

                <div class="d-flex flex-wrap gap-2">

                    <a href="profile.php" class="btn btn-primary">
                        My Profile
                    </a>

                    <a href="../auth/profile_picture.php" class="btn btn-outline-primary">
                        Change Profile Picture
                    </a>

                    <a href="edit_profile.php" class="btn btn-outline-primary">
                        Edit Profile
                    </a>

                    <a href="../auth/change_password.php" class="btn btn-outline-primary">
                        Change Password
                    </a>

                </div>

            </div>

        </div>

    </div>

</body>

</html>