<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Admin can access
Auth::requireRole(1);

// Get User Information
$name = SessionManager::get("user_name");
$role_id = SessionManager::get("role_id");
$userId = SessionManager::get("user_id");

// Fetch Admin Profile Picture
$stmt = $pdo->prepare("
    SELECT profile_image
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

$admin = $stmt->fetch();

$profileImage = $admin["profile_image"] ?? null;


// Get Dashboard Statistics
$totalUsers = $pdo->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$activeUsers = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE status = 'active'"
)->fetchColumn();

$inactiveUsers = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE status = 'inactive'"
)->fetchColumn();

$totalAdmins = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role_id = 1"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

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
            flex-wrap: wrap;
            gap: 10px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-image {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #2563eb;
        }

        .profile-default {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: bold;
        }

        .stat-card {
            background-color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .stat-card h2 {
            font-size: 30px;
            font-weight: bold;
            margin-top: 12px;
        }

        .stat-icon {
            font-size: 28px;
            color: #2563eb;
        }

        .welcome-card {
            background: linear-gradient(120deg, #2563eb, #1e40af);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        @media (max-width: 767px) {

            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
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

            <a href="dashboard.php" class="active">
                <i class="bi bi-speedometer2 me-2"></i>
                Dashboard
            </a>

            <a href="manage_users.php">
                <i class="bi bi-people me-2"></i>
                Manage Users
            </a>

            <a href="add_user.php">
                <i class="bi bi-person-plus me-2"></i>
                Add User
            </a>

            <a href="../user/profile.php">
                <i class="bi bi-person me-2"></i>
                My Profile
            </a>

            <a href="../auth/profile_picture.php">
                <i class="bi bi-camera me-2"></i>
                Change Profile Picture
            </a>

            <a href="../auth/change_password.php">
                <i class="bi bi-key me-2"></i>
                Change Password
            </a>

            <hr>

            <a href="../auth/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </a>

        </div>


        <!-- Main Content -->

        <div class="col-md-9 col-lg-10 main-content">

            <!-- Top Navbar -->

            <div class="topbar">

                <div>
                    <h4 class="mb-0">Dashboard</h4>
                    <small class="text-muted">
                        Overview of your application
                    </small>
                </div>

                <!-- Admin Profile -->

                <div class="admin-profile">

                    <?php if (!empty($profileImage)): ?>

                        <img
                            src="../uploads/profiles/<?php echo htmlspecialchars($profileImage); ?>"
                            alt="Admin Profile"
                            class="profile-image"
                        >

                    <?php else: ?>

                        <div class="profile-default">
                            <?php echo strtoupper(substr($name, 0, 1)); ?>
                        </div>

                    <?php endif; ?>

                    <div>

                        <strong>
                            <?php echo htmlspecialchars($name); ?>
                        </strong>

                        <br>

                        <small class="text-muted">
                            Administrator
                        </small>

                    </div>

                </div>

            </div>


            <!-- Welcome Section -->

            <div class="welcome-card">

                <h2>
                    Welcome Back, <?php echo htmlspecialchars($name); ?>!
                </h2>

                <p class="mb-0">
                    Welcome to your Web Application Management Dashboard.
                </p>

            </div>


            <!-- Statistics -->

            <h5 class="mb-3">Overview</h5>

            <div class="row">

                <div class="col-md-6 col-xl-3">

                    <div class="stat-card">

                        <i class="bi bi-people stat-icon"></i>

                        <p class="text-muted mt-3 mb-0">Total Users</p>

                        <h2><?php echo $totalUsers; ?></h2>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="stat-card">

                        <i class="bi bi-person-check stat-icon"></i>

                        <p class="text-muted mt-3 mb-0">Active Users</p>

                        <h2><?php echo $activeUsers; ?></h2>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="stat-card">

                        <i class="bi bi-person-x stat-icon"></i>

                        <p class="text-muted mt-3 mb-0">Inactive Users</p>

                        <h2><?php echo $inactiveUsers; ?></h2>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="stat-card">

                        <i class="bi bi-shield-check stat-icon"></i>

                        <p class="text-muted mt-3 mb-0">Total Admins</p>

                        <h2><?php echo $totalAdmins; ?></h2>

                    </div>

                </div>

            </div>


            <!-- Quick Actions -->

            <h5 class="mt-4 mb-3">Quick Actions</h5>

            <div class="stat-card">

                <h5>Manage Your Application</h5>

                <p class="text-muted">
                    Quickly access important management features.
                </p>

                <a href="manage_users.php" class="btn btn-primary me-2">
                    <i class="bi bi-people me-1"></i>
                    Manage Users
                </a>

                <a href="add_user.php" class="btn btn-outline-primary me-2">
                    <i class="bi bi-person-plus me-1"></i>
                    Add New User
                </a>

                <a href="../user/profile.php" class="btn btn-outline-info me-2">
                    <i class="bi bi-person me-1"></i>
                    My Profile
                </a>

                <a href="../auth/profile_picture.php" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-camera me-1"></i>
                    Change Profile Picture
                </a>

                <a href="../auth/change_password.php" class="btn btn-outline-success">
                    <i class="bi bi-key me-1"></i>
                    Change Password
                </a>

            </div>

        </div>

    </div>

</div>

</body>
</html>