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
$resetLink = "";

// HTML Escape Function
function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// --------------------------------
// RATE LIMITING CONFIGURATION
// --------------------------------

$maxAttempts = 5;
$timeWindow = 900; // 15 Minutes

$currentTime = time();

// Initialize Rate Limit
if (!isset($_SESSION["forgot_attempts"])) {

    $_SESSION["forgot_attempts"] = 0;
    $_SESSION["forgot_attempt_time"] = $currentTime;

}

// Reset Attempts After 15 Minutes
if (
    $currentTime - $_SESSION["forgot_attempt_time"]
    >= $timeWindow
) {

    $_SESSION["forgot_attempts"] = 0;
    $_SESSION["forgot_attempt_time"] = $currentTime;

}


// --------------------------------
// HANDLE POST REQUEST
// --------------------------------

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

    // Check Rate Limit
    elseif ($_SESSION["forgot_attempts"] >= $maxAttempts) {

        $message = "Too many requests. Please try again after 15 minutes.";

    }

    else {

        // Increment Attempts
        $_SESSION["forgot_attempts"]++;

        // Get Email
        $emailInput = $_POST["email"] ?? "";

        if (!is_string($emailInput)) {

            $message = "Please enter a valid email address!";

        } else {

            $email = trim($emailInput);

            // Validate Email
            if (
                $email === "" ||
                strlen($email) > 150 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {

                $message = "Please enter a valid email address!";

            } else {

                try {

                    // Find Active User
                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM users
                        WHERE email = ?
                        AND status = 'active'
                        LIMIT 1
                    ");

                    $stmt->execute([$email]);

                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user) {

                        // Generate Secure Tokens
                        $selector = bin2hex(random_bytes(16));

                        $validator = bin2hex(random_bytes(32));

                        // Hash Validator
                        $tokenHash = hash(
                            "sha256",
                            $validator
                        );

                        // Token Expiry: 30 Minutes
                        $expiresAt = date(
                            "Y-m-d H:i:s",
                            time() + 1800
                        );

                        // Delete Previous Reset Tokens
                        $deleteStmt = $pdo->prepare("
                            DELETE FROM password_resets
                            WHERE user_id = ?
                        ");

                        $deleteStmt->execute([
                            $user["id"]
                        ]);

                        // Insert New Reset Token
                        $insertStmt = $pdo->prepare("
                            INSERT INTO password_resets
                            (
                                user_id,
                                selector,
                                token_hash,
                                expires_at
                            )
                            VALUES (?, ?, ?, ?)
                        ");

                        $insertStmt->execute([
                            $user["id"],
                            $selector,
                            $tokenHash,
                            $expiresAt
                        ]);

                        // Generate Local Reset Link
                        $resetLink =
                            "http://localhost/web-app-boilerplate/auth/reset_password.php?selector="
                            . urlencode($selector)
                            . "&validator="
                            . urlencode($validator);

                    }

                    // Generic Message - Prevent Email Enumeration
                    $message = "If your account exists, a password reset link has been generated.";

                    // Regenerate CSRF Token
                    SessionManager::set(
                        "csrf_token",
                        bin2hex(random_bytes(32))
                    );

                } catch (PDOException $e) {

                    $message = "Something went wrong. Please try again later.";

                }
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

    <title>Forgot Password | WebApp</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .forgot-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 15px;
        }

        .reset-link {
            word-break: break-all;
        }

    </style>

</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100 py-4">

    <div class="card shadow forgot-card p-4">

        <h3 class="text-center mb-2">
            Forgot Password?
        </h3>

        <p class="text-center text-muted">
            Enter your registered email address.
        </p>


        <!-- Message -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-info">

                <?= e($message) ?>

            </div>

        <?php endif; ?>


        <!-- Forgot Password Form -->

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(SessionManager::get("csrf_token")) ?>"
            >

            <div class="mb-3">

                <label class="form-label">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email"
                    maxlength="150"
                    required
                >

            </div>


            <button
                type="submit"
                class="btn btn-primary w-100"
            >

                Generate Reset Link

            </button>

        </form>


        <!-- Local Testing Reset Link -->

        <?php if ($resetLink !== ""): ?>

            <div class="alert alert-success mt-3">

                <strong>
                    Local Testing Reset Link:
                </strong>

                <a
                    href="<?= e($resetLink) ?>"
                    class="d-block mt-2 reset-link"
                >

                    Reset Your Password

                </a>

            </div>

        <?php endif; ?>


        <!-- Back To Login -->

        <div class="text-center mt-3">

            <a
                href="login.php"
                class="text-decoration-none"
            >

                Back to Login

            </a>

        </div>

    </div>

</div>

</body>
</html>