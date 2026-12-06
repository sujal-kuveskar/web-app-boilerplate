<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Logged-in Users Can Access
Auth::check();

// Get Logged-in User Information
$userId = SessionManager::get("user_id");

// Generate CSRF Token
if (!SessionManager::get("csrf_token")) {
    SessionManager::set(
        "csrf_token",
        bin2hex(random_bytes(32))
    );
}

// Initialize Variables
$message = "";
$messageType = "";

// Fetch Current User Details
$stmt = $pdo->prepare("
    SELECT name, email
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit("User not found!");
}

$name = $user["name"];
$email = $user["email"];

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF Token
    $sessionToken = SessionManager::get("csrf_token");
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($sessionToken) ||
        !is_string($submittedToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid CSRF Token! Request Blocked.");
    }

    // Get Form Data
    $nameInput = $_POST["name"] ?? "";
    $emailInput = $_POST["email"] ?? "";

    if (!is_string($nameInput) || !is_string($emailInput)) {

        $message = "Invalid form data!";
        $messageType = "danger";

    } else {

        $name = trim($nameInput);
        $email = trim($emailInput);

        // Validate Name
        if ($name === "" || $email === "") {

            $message = "All fields are required!";
            $messageType = "danger";

        } elseif (mb_strlen($name, "UTF-8") > 100) {

            $message = "Name cannot exceed 100 characters!";
            $messageType = "danger";

        } elseif (mb_strlen($email, "UTF-8") > 150) {

            $message = "Email cannot exceed 150 characters!";
            $messageType = "danger";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Please enter a valid email address!";
            $messageType = "danger";

        } else {

            // Check Duplicate Email
            $check = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                AND id != ?
            ");

            $check->execute([$email, $userId]);

            if ($check->fetch()) {

                $message = "Email already exists!";
                $messageType = "danger";

            } else {

                // Update User Profile
                $update = $pdo->prepare("
                    UPDATE users
                    SET name = ?, email = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $name,
                    $email,
                    $userId
                ]);

                // Update Current Session Information
                SessionManager::set("user_name", $name);
                SessionManager::set("user_email", $email);

                // Generate New CSRF Token
                SessionManager::set(
                    "csrf_token",
                    bin2hex(random_bytes(32))
                );

                $message = "Profile updated successfully!";
                $messageType = "success";

            }
        }
    }
}

// HTML Escape Function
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

    <title>Edit My Profile</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .profile-card {
            max-width: 550px;
            border: none;
            border-radius: 15px;
        }

    </style>

</head>

<body class="bg-light">

    <div class="container mt-5 mb-5">

        <div class="card shadow-sm profile-card mx-auto">

            <div class="card-body p-4">

                <h3 class="text-primary mb-4">
                    Edit My Profile
                </h3>


                <!-- Success / Error Message -->

                <?php if ($message !== ""): ?>

                    <div class="alert alert-<?= e($messageType) ?>">

                        <?= e($message) ?>

                    </div>

                <?php endif; ?>


                <!-- Edit Profile Form -->

                <form method="POST">

                    <!-- CSRF Token -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(SessionManager::get('csrf_token')) ?>"
                    >


                    <!-- Full Name -->

                    <div class="mb-3">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?= e($name) ?>"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- Email -->

                    <div class="mb-3">

                        <label class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= e($email) ?>"
                            maxlength="150"
                            required
                        >

                    </div>


                    <!-- Buttons -->

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-check-circle me-1"></i>
                        Update Profile
                    </button>

                    <a
                        href="profile.php"
                        class="btn btn-secondary"
                    >
                        Back
                    </a>

                </form>

            </div>

        </div>

    </div>

</body>

</html>