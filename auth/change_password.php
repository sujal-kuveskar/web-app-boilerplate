<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Logged-in Users Can Access
Auth::check();

SessionManager::start();

$userId = SessionManager::get("user_id");

// Initialize Variables
$message = "";
$messageType = "";

// Generate CSRF Token
if (!SessionManager::get("csrf_token")) {

    SessionManager::set(
        "csrf_token",
        bin2hex(random_bytes(32))
    );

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

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF Validation
    $sessionToken = SessionManager::get("csrf_token");
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($sessionToken) ||
        !is_string($submittedToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        http_response_code(403);
        exit("Invalid Security Token! Request Blocked.");

    }

    // Get Password Inputs
    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        !is_string($currentPassword) ||
        !is_string($newPassword) ||
        !is_string($confirmPassword)
    ) {

        $message = "Invalid form data!";
        $messageType = "danger";

    } elseif (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {

        $message = "All fields are required!";
        $messageType = "danger";

    } elseif (strlen($newPassword) < 8) {

        $message = "New password must contain at least 8 characters!";
        $messageType = "danger";

    } elseif (strlen($newPassword) > 72) {

        $message = "New password cannot exceed 72 bytes!";
        $messageType = "danger";

    } elseif ($newPassword !== $confirmPassword) {

        $message = "New passwords do not match!";
        $messageType = "danger";

    } else {

        // Fetch Current Password
        $stmt = $pdo->prepare("
            SELECT password
            FROM users
            WHERE id = ?
        ");

        $stmt->execute([$userId]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            !password_verify($currentPassword, $user["password"])
        ) {

            $message = "Current password is incorrect!";
            $messageType = "danger";

        } elseif (
            password_verify($newPassword, $user["password"])
        ) {

            $message = "New password must be different from current password!";
            $messageType = "danger";

        } else {

            try {

                // Hash New Password
                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {
                    throw new RuntimeException("Password hashing failed.");
                }

                // Start Transaction
                $pdo->beginTransaction();

                // Update Password and Session Version
                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET password = ?,
                        session_version = session_version + 1
                    WHERE id = ?
                ");

                $updateStmt->execute([
                    $hashedPassword,
                    $userId
                ]);

                // Delete All Remember Me Tokens
                $rememberStmt = $pdo->prepare("
                    DELETE FROM remember_tokens
                    WHERE user_id = ?
                ");

                $rememberStmt->execute([$userId]);

                // Fetch Updated Session Version
                $versionStmt = $pdo->prepare("
                    SELECT session_version
                    FROM users
                    WHERE id = ?
                ");

                $versionStmt->execute([$userId]);

                $updatedUser = $versionStmt->fetch(PDO::FETCH_ASSOC);

                if (!$updatedUser) {
                    throw new RuntimeException("Unable to fetch updated session version.");
                }

                // Commit Transaction
                $pdo->commit();

                // Keep Current Session Active
                session_regenerate_id(true);

                SessionManager::set(
                    "session_version",
                    (int)$updatedUser["session_version"]
                );

                // Generate New CSRF Token
                SessionManager::set(
                    "csrf_token",
                    bin2hex(random_bytes(32))
                );

                // Clear Remember Me Cookie
                setcookie("remember_me", "", [
                    "expires" => time() - 3600,
                    "path" => "/web-app-boilerplate",
                    "httponly" => true,
                    "samesite" => "Lax"
                ]);

                $message = "Password Changed Successfully!";
                $messageType = "success";

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "Something went wrong. Please try again!";
                $messageType = "danger";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | WebApp</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .password-card {
            width: 100%;
            max-width: 450px;
            border: none;
            border-radius: 15px;
        }

    </style>

</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100 py-4">

    <div class="card shadow password-card p-4">

        <h3 class="text-center mb-2">
            Change Password
        </h3>

        <p class="text-center text-muted mb-4">
            Update your account password.
        </p>


        <!-- Success / Error Message -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-<?= e($messageType) ?>">

                <?= e($message) ?>

            </div>

        <?php endif; ?>


        <!-- Change Password Form -->

        <form method="POST">

            <!-- CSRF Token -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(SessionManager::get("csrf_token")) ?>"
            >


            <!-- Current Password -->

            <div class="mb-3">

                <label class="form-label">
                    Current Password
                </label>

                <input
                    type="password"
                    name="current_password"
                    class="form-control"
                    autocomplete="current-password"
                    required
                >

            </div>


            <!-- New Password -->

            <div class="mb-3">

                <label class="form-label">
                    New Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    class="form-control"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>


            <!-- Confirm Password -->

            <div class="mb-3">

                <label class="form-label">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    class="form-control"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>


            <!-- Submit Button -->

            <button
                type="submit"
                class="btn btn-primary w-100"
            >

                Update Password

            </button>

        </form>


        <!-- Navigation -->

        <div class="text-center mt-3">

            <a
                href="../index.php"
                class="text-decoration-none"
            >

                Back to Home

            </a>

        </div>

    </div>

</div>

</body>

</html>