<?php

date_default_timezone_set("Asia/Kolkata");

require_once "../config/database.php";
require_once "../classes/SessionManager.php";

SessionManager::start();

// Generate CSRF Token
if (!SessionManager::get("csrf_token")) {

    SessionManager::set(
        "csrf_token",
        bin2hex(random_bytes(32))
    );

}

// Initialize Variables
$message = "";
$success = false;
$reset = null;

// HTML Escape Function
function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Get Reset Token
$selector = $_GET["selector"] ?? $_POST["selector"] ?? "";
$validator = $_GET["validator"] ?? $_POST["validator"] ?? "";

// Validate Token Format
if (
    !is_string($selector) ||
    !is_string($validator) ||
    !preg_match('/^[a-f0-9]{32}$/', $selector) ||
    !preg_match('/^[a-f0-9]{64}$/', $validator)
) {

    $message = "Invalid Password Reset Link!";

} else {

    // Find Valid Reset Token
    $stmt = $pdo->prepare("
        SELECT *
        FROM password_resets
        WHERE selector = ?
        AND expires_at > NOW()
        AND used_at IS NULL
    ");

    $stmt->execute([$selector]);

    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify Token
    if (
        !$reset ||
        !hash_equals(
            $reset["token_hash"],
            hash("sha256", $validator)
        )
    ) {

        $message = "This Reset Link is Invalid or Expired!";
        $reset = null;

    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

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
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if (
            !is_string($password) ||
            !is_string($confirmPassword)
        ) {

            $message = "Invalid form data!";

        } elseif ($password === "" || $confirmPassword === "") {

            $message = "All fields are required!";

        } elseif (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters!";

        } elseif (strlen($password) > 72) {

            $message = "Password cannot exceed 72 bytes!";

        } elseif ($password !== $confirmPassword) {

            $message = "Passwords do not match!";

        } else {

            try {

                // Hash New Password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {
                    throw new RuntimeException("Password hashing failed.");
                }

                // Start Transaction
                $pdo->beginTransaction();

                // Lock Reset Token Row
                $lockStmt = $pdo->prepare("
                    SELECT *
                    FROM password_resets
                    WHERE id = ?
                    AND selector = ?
                    AND expires_at > NOW()
                    AND used_at IS NULL
                    FOR UPDATE
                ");

                $lockStmt->execute([
                    $reset["id"],
                    $selector
                ]);

                $lockedReset = $lockStmt->fetch(PDO::FETCH_ASSOC);

                // Verify Token Again
                if (
                    !$lockedReset ||
                    !hash_equals(
                        $lockedReset["token_hash"],
                        hash("sha256", $validator)
                    )
                ) {

                    throw new RuntimeException("Reset token is invalid or already used.");

                }

                // Update Password and Session Version
                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET password = ?,
                        session_version = session_version + 1
                    WHERE id = ?
                ");

                $updateStmt->execute([
                    $hashedPassword,
                    $lockedReset["user_id"]
                ]);

                if ($updateStmt->rowCount() !== 1) {
                    throw new RuntimeException("Unable to update password.");
                }

                // Mark Reset Token as Used
                $usedStmt = $pdo->prepare("
                    UPDATE password_resets
                    SET used_at = NOW()
                    WHERE id = ?
                    AND used_at IS NULL
                ");

                $usedStmt->execute([
                    $lockedReset["id"]
                ]);

                if ($usedStmt->rowCount() !== 1) {
                    throw new RuntimeException("Unable to mark reset token as used.");
                }

                // Delete All Remember Me Tokens
                $rememberStmt = $pdo->prepare("
                    DELETE FROM remember_tokens
                    WHERE user_id = ?
                ");

                $rememberStmt->execute([
                    $lockedReset["user_id"]
                ]);

                // Delete Other Password Reset Tokens
                $deleteStmt = $pdo->prepare("
                    DELETE FROM password_resets
                    WHERE user_id = ?
                    AND id != ?
                ");

                $deleteStmt->execute([
                    $lockedReset["user_id"],
                    $lockedReset["id"]
                ]);

                // Commit Transaction
                $pdo->commit();

                // Regenerate CSRF Token
                SessionManager::set(
                    "csrf_token",
                    bin2hex(random_bytes(32))
                );

                // Success
                $success = true;
                $reset = null;

                $message = "Password Reset Successfully!";

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "Something went wrong. Please request a new reset link.";

                $reset = null;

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

    <title>Reset Password | WebApp</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .reset-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 15px;
        }

    </style>

</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100 py-4">

    <div class="card shadow reset-card p-4">

        <h3 class="text-center mb-4">
            Reset Password
        </h3>


        <!-- Success / Error Message -->

        <?php if ($message !== ""): ?>

            <div class="alert <?= $success ? 'alert-success' : 'alert-danger' ?>">

                <?= e($message) ?>

            </div>

        <?php endif; ?>


        <!-- Reset Password Form -->

        <?php if (!$success && $reset): ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="selector"
                    value="<?= e($selector) ?>"
                >

                <input
                    type="hidden"
                    name="validator"
                    value="<?= e($validator) ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(SessionManager::get("csrf_token")) ?>"
                >


                <!-- New Password -->

                <div class="mb-3">

                    <label class="form-label">
                        New Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter new password"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >

                </div>


                <!-- Confirm Password -->

                <div class="mb-3">

                    <label class="form-label">
                        Confirm Password
                    </label>

                    <input
                        type="password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Confirm new password"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >

                    Reset Password

                </button>

            </form>

        <?php endif; ?>


        <!-- Success Button -->

        <?php if ($success): ?>

            <a
                href="login.php"
                class="btn btn-success w-100"
            >

                Go to Login

            </a>

        <?php endif; ?>


        <!-- Invalid / Expired Token -->

        <?php if (!$reset && !$success): ?>

            <a
                href="forgot_password.php"
                class="btn btn-primary w-100"
            >

                Request New Reset Link

            </a>

        <?php endif; ?>

    </div>

</div>

</body>
</html>