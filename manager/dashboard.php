<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Manager can access
Auth::requireRole(2);

// Get Manager Information
$name = SessionManager::get("user_name") ?? "Manager";
$userId = SessionManager::get("user_id");

// Fetch Manager Profile Picture
$stmt = $pdo->prepare("
    SELECT profile_image
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

$manager = $stmt->fetch(PDO::FETCH_ASSOC);

$profileImage = $manager["profile_image"] ?? null;

// Secure Profile Image Path
$imageName = basename($profileImage ?? "");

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

    <title>Manager Dashboard</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .topbar {
            background-color: white;
            padding: 18px 25px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .manager-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-image {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #2563eb;
        }

        .profile-default {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: bold;
        }

        .main-card {
            background-color: white;
            border-radius: 12px;
            padding: 40px;
            margin-top: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .welcome-card {
            background: linear-gradient(120deg, #2563eb, #1e40af);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-top: 25px;
        }

        .action-card {
            background-color: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

    </style>

</head>

<body class="bg-light">

    <!-- Navbar -->

    <nav class="navbar navbar-dark bg-primary px-4">

        <span class="navbar-brand">
            <i class="bi bi-grid-1x2-fill me-2"></i>
            Web App Boilerplate - Manager
        </span>

        <a href="../auth/logout.php" class="btn btn-light">
            <i class="bi bi-box-arrow-right me-1"></i>
            Logout
        </a>

    </nav>


    <div class="container mt-4">

        <!-- Topbar -->

        <div class="topbar">

            <div>
                <h4 class="mb-0">Manager Dashboard</h4>

                <small class="text-muted">
                    Manage your application activities
                </small>
            </div>


            <!-- Manager Profile -->

            <div class="manager-profile">

                <?php if ($hasProfileImage): ?>

                    <img
                        src="../uploads/profiles/<?= htmlspecialchars($imageName, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Manager Profile"
                        class="profile-image"
                    >

                <?php else: ?>

                    <div class="profile-default">
                        <?= htmlspecialchars(strtoupper(substr($name, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>


                <div>

                    <strong>
                        <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                    </strong>

                    <br>

                    <small class="text-muted">
                        Manager
                    </small>

                </div>

            </div>

        </div>


        <!-- Welcome Section -->

        <div class="welcome-card">

            <h2>
                Welcome, <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>!
            </h2>

            <p class="mb-0">
                You are successfully logged in as a Manager.
            </p>

        </div>


        <!-- Dashboard Content -->

        <div class="main-card">

            <h4 class="text-primary">
                Manager Dashboard
            </h4>

            <p class="text-muted">
                Manage users and access your account settings from here.
            </p>

            <hr>

            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                Manager Access Granted!
            </div>

        </div>


        <!-- Quick Actions -->

        <div class="action-card">

            <h5 class="mb-3">
                <i class="bi bi-lightning-charge me-2"></i>
                Quick Actions
            </h5>


            <a href="manage_users.php" class="btn btn-primary me-2 mb-2">
                <i class="bi bi-people me-1"></i>
                Manage Users
            </a>


            <a href="../user/profile.php" class="btn btn-outline-info me-2 mb-2">
                <i class="bi bi-person me-1"></i>
                My Profile
            </a>


            <a href="../auth/profile_picture.php" class="btn btn-outline-secondary me-2 mb-2">
                <i class="bi bi-camera me-1"></i>
                Change Profile Picture
            </a>


            <a href="../auth/change_password.php" class="btn btn-outline-success mb-2">
                <i class="bi bi-key me-1"></i>
                Change Password
            </a>

        </div>

    </div>

</body>

</html>