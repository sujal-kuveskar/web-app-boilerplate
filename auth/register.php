<?php

session_start();

require_once "../config/database.php";

// Generate CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $message = "Invalid Security Token!";
        $messageType = "danger";

   } elseif (
    $name === "" ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    $password === ""
) {

        $message = "All fields are required!";
        $messageType = "danger";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters!";
        $messageType = "danger";

    } elseif ($password !== $confirmPassword) {

        $message = "Passwords do not match!";
        $messageType = "danger";

    } else {

        // Check Existing Email
        $check = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $message = "Email already registered!";
            $messageType = "danger";

        } else {

            // Hash Password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert User
            $sql = "INSERT INTO users (name, email, password)
                    VALUES (?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $name,
                $email,
                $hashedPassword
            ]);

            $message = "Registration Successful! You can now login.";
            $messageType = "success";
            // Regenerate Session ID
session_regenerate_id(true);
            $name = "";
            $email = "";

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | WebApp</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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

        .register-card {
            background-color: white;
            width: 100%;
            max-width: 450px;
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

        .register-title {
            text-align: center;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .register-subtitle {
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

        .register-btn {
            width: 100%;
            padding: 12px;
            background-color: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 10px;
        }

        .register-btn:hover {
            background-color: #1d4ed8;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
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

    <div class="register-card">

        <!-- Brand -->

        <div class="brand">

            <i class="bi bi-grid-1x2-fill"></i>
            WebApp

        </div>


        <!-- Heading -->

        <h3 class="register-title">Create Account</h3>

        <p class="register-subtitle">
            Register to get started with WebApp.
        </p>


        <!-- Message -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <!-- Registration Form -->

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >


            <!-- Name -->

            <div class="mb-3">

                <label class="form-label">Full Name</label>

                <input
                    type="text"
                    name="name"
                    class="form-control"
                    placeholder="Enter your full name"
                    value="<?= htmlspecialchars($name) ?>"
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
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >

            </div>


            <!-- Password -->

            <div class="mb-3">

                <label class="form-label">Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        required
                    >

                    <i
                        class="bi bi-eye-slash toggle-password"
                        data-target="password"
                    ></i>

                </div>

            </div>


            <!-- Confirm Password -->

            <div class="mb-3">

                <label class="form-label">Confirm Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        class="form-control"
                        placeholder="Confirm your password"
                        required
                    >

                    <i
                        class="bi bi-eye-slash toggle-password"
                        data-target="confirm_password"
                    ></i>

                </div>

            </div>


            <!-- Register Button -->

            <button type="submit" class="register-btn">

                <i class="bi bi-person-plus me-2"></i>
                Create Account

            </button>

        </form>


        <!-- Login Link -->

        <div class="login-link">

            Already have an account?

            <a href="login.php" class="text-primary fw-semibold">
                Login
            </a>

        </div>


        <div class="footer-text">

            WebApp Management System

        </div>

    </div>


    <!-- Show / Hide Password -->

    <script>

        document.querySelectorAll(".toggle-password").forEach(function(icon) {

            icon.addEventListener("click", function() {

                const targetId = this.getAttribute("data-target");

                const passwordField = document.getElementById(targetId);

                if (passwordField.type === "password") {

                    passwordField.type = "text";

                    this.classList.remove("bi-eye-slash");
                    this.classList.add("bi-eye");

                } else {

                    passwordField.type = "password";

                    this.classList.remove("bi-eye");
                    this.classList.add("bi-eye-slash");

                }

            });

        });

    </script>

</body>
</html>