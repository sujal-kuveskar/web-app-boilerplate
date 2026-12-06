<?php

require_once "../config/database.php";
require_once "../classes/SessionManager.php";

// Start Session
SessionManager::start();

// If already logged in, redirect according to role
if (SessionManager::get("user_id")) {

    $roleId = (int) SessionManager::get("role_id");

    if ($roleId === 1) {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($roleId === 2) {
        header("Location: ../manager/dashboard.php");
        exit;
    } elseif ($roleId === 3) {
        header("Location: ../user/dashboard.php");
        exit;
    }
}

// Initialize CSRF Token
if (!SessionManager::get("csrf_token")) {

    SessionManager::set(
        "csrf_token",
        bin2hex(random_bytes(32))
    );

}

// Initialize Variables
$message = "";

// HTML Escape Function
function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Handle Login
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
        $message = "Invalid Security Token! Please refresh the page.";

    } else {

        // Get Form Data
        $emailInput = $_POST["email"] ?? "";
        $password = $_POST["password"] ?? "";
        $rememberMe = $_POST["remember_me"] ?? "";

        if (
            !is_string($emailInput) ||
            !is_string($password) ||
            !is_string($rememberMe)
        ) {

            $message = "Invalid form data!";

        } else {

            $email = trim($emailInput);

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 150 ||
                $password === ""
            ) {

                $message = "Please enter a valid email and password!";

            } else {

                // --------------------------------
                // BRUTE FORCE PROTECTION
                // --------------------------------

                $ipAddress = $_SERVER["REMOTE_ADDR"] ?? "unknown";

                $attemptStmt = $pdo->prepare("
                    SELECT attempts, locked_until
                    FROM login_attempts
                    WHERE email = ?
                    AND ip_address = ?
                ");

                $attemptStmt->execute([
                    $email,
                    $ipAddress
                ]);

                $attemptData = $attemptStmt->fetch(PDO::FETCH_ASSOC);

                // Check Account Lock
                if (
                    $attemptData &&
                    $attemptData["locked_until"] !== null &&
                    strtotime($attemptData["locked_until"]) > time()
                ) {

                    $remaining = strtotime(
                        $attemptData["locked_until"]
                    ) - time();

                    $minutes = ceil($remaining / 60);

                    $message = "Account temporarily locked. Try again after "
                        . $minutes . " minutes.";

                } else {

                    // Reset Expired Lock
                    if (
                        $attemptData &&
                        $attemptData["locked_until"] !== null
                    ) {

                        $deleteStmt = $pdo->prepare("
                            DELETE FROM login_attempts
                            WHERE email = ?
                            AND ip_address = ?
                        ");

                        $deleteStmt->execute([
                            $email,
                            $ipAddress
                        ]);

                    }

                    // --------------------------------
                    // FETCH USER
                    // --------------------------------

                    $stmt = $pdo->prepare("
                        SELECT
                            id,
                            name,
                            email,
                            password,
                            role_id,
                            status,
                            session_version
                        FROM users
                        WHERE email = ?
                        AND status = 'active'
                        LIMIT 1
                    ");

                    $stmt->execute([$email]);

                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    // --------------------------------
                    // SUCCESSFUL LOGIN
                    // --------------------------------

                    if (
                        $user &&
                        password_verify($password, $user["password"])
                    ) {

                        // Check Valid Role
                        if (!in_array((int)$user["role_id"], [1, 2, 3], true)) {

                            $message = "Invalid account role!";

                        } else {

                            try {

                                // Reset Failed Attempts
                                $resetStmt = $pdo->prepare("
                                    DELETE FROM login_attempts
                                    WHERE email = ?
                                    AND ip_address = ?
                                ");

                                $resetStmt->execute([
                                    $email,
                                    $ipAddress
                                ]);

                                // Regenerate Session ID
                                session_regenerate_id(true);

                                // Store User Session
                                SessionManager::set("user_id", (int)$user["id"]);
                                SessionManager::set("user_name", $user["name"]);
                                SessionManager::set("user_email", $user["email"]);
                                SessionManager::set("role_id", (int)$user["role_id"]);
                                SessionManager::set(
                                    "session_version",
                                    (int)$user["session_version"]
                                );

                                // Regenerate CSRF Token
                                SessionManager::set(
                                    "csrf_token",
                                    bin2hex(random_bytes(32))
                                );

                                // --------------------------------
                                // REMEMBER ME
                                // --------------------------------

                                if ($rememberMe === "1") {

                                    $selector = bin2hex(random_bytes(16));

                                    $validator = bin2hex(random_bytes(32));

                                    $tokenHash = hash(
                                        "sha256",
                                        $validator
                                    );

                                    $expirySeconds = 30 * 24 * 60 * 60;

                                    $expiresAt = date(
                                        "Y-m-d H:i:s",
                                        time() + $expirySeconds
                                    );

                                    $rememberStmt = $pdo->prepare("
                                        INSERT INTO remember_tokens
                                        (
                                            user_id,
                                            selector,
                                            token_hash,
                                            expires_at
                                        )
                                        VALUES (?, ?, ?, ?)
                                    ");

                                    $rememberStmt->execute([
                                        $user["id"],
                                        $selector,
                                        $tokenHash,
                                        $expiresAt
                                    ]);

                                    // Set Secure Cookie
                                    setcookie(
                                        "remember_me",
                                        $selector . ":" . $validator,
                                        [
                                            "expires" => time() + $expirySeconds,
                                            "path" => "/web-app-boilerplate",
                                            "secure" => (
                                                isset($_SERVER["HTTPS"]) &&
                                                $_SERVER["HTTPS"] !== "off"
                                            ),
                                            "httponly" => true,
                                            "samesite" => "Lax"
                                        ]
                                    );

                                }

                                // --------------------------------
                                // ROLE-BASED REDIRECT
                                // --------------------------------

                                $roleId = (int)$user["role_id"];

                                if ($roleId === 1) {

                                    header("Location: ../admin/dashboard.php");
                                    exit;

                                } elseif ($roleId === 2) {

                                    header("Location: ../manager/dashboard.php");
                                    exit;

                                } elseif ($roleId === 3) {

                                    header("Location: ../user/dashboard.php");
                                    exit;

                                }

                            } catch (Throwable $e) {

                                // Clear Session If Login Setup Fails
                                $_SESSION = [];

                                session_regenerate_id(true);

                                $message = "Unable to complete login. Please try again.";

                            }
                        }

                    } else {

                        // --------------------------------
                        // RECORD FAILED ATTEMPT
                        // --------------------------------

                        $updateStmt = $pdo->prepare("
                            INSERT INTO login_attempts
                            (
                                email,
                                ip_address,
                                attempts,
                                last_attempt,
                                locked_until
                            )
                            VALUES (?, ?, 1, NOW(), NULL)

                            ON DUPLICATE KEY UPDATE

                            attempts = CASE
                                WHEN last_attempt < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                                THEN 1
                                ELSE attempts + 1
                            END,

                            last_attempt = NOW(),

                            locked_until = CASE
                                WHEN last_attempt < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                                THEN NULL
                                WHEN attempts + 1 >= 5
                                THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                                ELSE NULL
                            END
                        ");

                        $updateStmt->execute([
                            $email,
                            $ipAddress
                        ]);

                        $message = "Invalid Email or Password!";

                    }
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

    <title>Login | WebApp</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background-color: white;
            width: 100%;
            max-width: 430px;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.07);
        }

        .brand {
            text-align: center;
            font-size: 28px;
            font-weight: bold;
            color: #172554;
            margin-bottom: 25px;
        }

        .brand i {
            color: #2563eb;
        }

        .login-title {
            text-align: center;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .login-subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-label {
            font-weight: 600;
            color: #334155;
        }

        .form-control {
            padding: 12px;
            border-radius: 8px;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37,99,235,0.15);
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #64748b;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background-color: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 10px;
        }

        .login-btn:hover {
            background-color: #1d4ed8;
        }

        .footer-text {
            text-align: center;
            margin-top: 25px;
            color: #64748b;
            font-size: 13px;
        }

    </style>

</head>

<body>

    <div class="login-card">

        <div class="brand">
            <i class="bi bi-grid-1x2-fill"></i>
            WebApp
        </div>

        <h3 class="login-title">
            Welcome Back!
        </h3>

        <p class="login-subtitle">
            Login to access your account.
        </p>


        <!-- Error Message -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle me-2"></i>

                <?= e($message) ?>

            </div>

        <?php endif; ?>


        <!-- Login Form -->

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(SessionManager::get("csrf_token")) ?>"
            >


            <!-- Email -->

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
                    value="<?= e($_POST["email"] ?? "") ?>"
                    required
                >

            </div>


            <!-- Password -->

            <div class="mb-3">

                <label class="form-label">
                    Password
                </label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <i
                        class="bi bi-eye-slash toggle-password"
                        id="togglePassword"
                    ></i>

                </div>

            </div>


            <!-- Remember Me -->

            <div class="form-check mb-3">

                <input
                    class="form-check-input"
                    type="checkbox"
                    name="remember_me"
                    id="remember_me"
                    value="1"
                >

                <label
                    class="form-check-label"
                    for="remember_me"
                >

                    Remember Me

                </label>

            </div>


            <!-- Forgot Password -->

            <div class="text-end mb-3">

                <a
                    href="forgot_password.php"
                    class="text-decoration-none"
                    style="color: #2563eb; font-size: 14px;"
                >

                    Forgot Password?

                </a>

            </div>


            <!-- Login Button -->

            <button
                type="submit"
                class="login-btn"
            >

                <i class="bi bi-box-arrow-in-right me-2"></i>

                Login

            </button>

        </form>


        <div class="footer-text">

            WebApp Management System

        </div>

    </div>


    <!-- Show / Hide Password -->

    <script>

        const togglePassword = document.getElementById("togglePassword");

        const password = document.getElementById("password");

        togglePassword.addEventListener("click", function () {

            if (password.type === "password") {

                password.type = "text";

                this.classList.remove("bi-eye-slash");
                this.classList.add("bi-eye");

            } else {

                password.type = "password";

                this.classList.remove("bi-eye");
                this.classList.add("bi-eye-slash");

            }

        });

    </script>

</body>

</html>