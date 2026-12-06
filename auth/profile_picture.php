<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

// Only Logged-in Users Can Access
Auth::check();

SessionManager::start();

$userId = SessionManager::get("user_id");

// Upload Directory
$uploadDir = __DIR__ . "/../uploads/profiles/";

// Initialize Variables
$message = "";
$messageType = "";

// HTML Escape Function
function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Generate CSRF Token
if (!SessionManager::get("csrf_token")) {

    SessionManager::set(
        "csrf_token",
        bin2hex(random_bytes(32))
    );

}

// Fetch Current Profile Image
$stmt = $pdo->prepare("
    SELECT profile_image
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit("User not found!");
}

$currentImage = $user["profile_image"];

// Handle POST Request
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

    // --------------------------------
    // UPLOAD PROFILE PICTURE
    // --------------------------------

    elseif (isset($_POST["upload_image"])) {

        if (!isset($_FILES["profile_image"])) {

            $message = "Please select an image!";
            $messageType = "danger";

        } else {

            $file = $_FILES["profile_image"];

            if ($file["error"] !== UPLOAD_ERR_OK) {

                $message = "Please select a valid image!";
                $messageType = "danger";

            } elseif (
                !is_uploaded_file($file["tmp_name"]) ||
                !is_file($file["tmp_name"])
            ) {

                $message = "Invalid file upload!";
                $messageType = "danger";

            } elseif ($file["size"] <= 0) {

                $message = "Empty files are not allowed!";
                $messageType = "danger";

            } elseif ($file["size"] > 2 * 1024 * 1024) {

                $message = "Image size must be below 2 MB!";
                $messageType = "danger";

            } else {

                // Detect Actual MIME Type
                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mimeType = $finfo->file($file["tmp_name"]);

                // Allowed Image Types
                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                // Validate Image
                $imageInfo = @getimagesize($file["tmp_name"]);

                if (
                    !isset($allowedTypes[$mimeType]) ||
                    $imageInfo === false ||
                    !isset($imageInfo["mime"]) ||
                    $imageInfo["mime"] !== $mimeType
                ) {

                    $message = "Only JPG, PNG and WEBP images are allowed!";
                    $messageType = "danger";

                } else {

                    // Generate Random Filename
                    $extension = $allowedTypes[$mimeType];

                    $newFileName = bin2hex(random_bytes(16)) . "." . $extension;

                    // Create Upload Directory If Missing
                    if (
                        !is_dir($uploadDir) &&
                        !mkdir($uploadDir, 0755, true) &&
                        !is_dir($uploadDir)
                    ) {

                        $message = "Unable to create upload directory!";
                        $messageType = "danger";

                    } else {

                        $destination = $uploadDir . $newFileName;

                        // Move Uploaded File
                        if (move_uploaded_file($file["tmp_name"], $destination)) {

                            try {

                                // Update Database
                                $updateStmt = $pdo->prepare("
                                    UPDATE users
                                    SET profile_image = ?
                                    WHERE id = ?
                                ");

                                $updateStmt->execute([
                                    $newFileName,
                                    $userId
                                ]);

                                // Delete Old Image After Successful Update
                                if ($currentImage) {

                                    $oldFileName = basename($currentImage);

                                    $oldFile = $uploadDir . $oldFileName;

                                    if (
                                        $oldFileName !== $newFileName &&
                                        is_file($oldFile)
                                    ) {

                                        unlink($oldFile);

                                    }
                                }

                                $currentImage = $newFileName;

                                $message = "Profile Picture Uploaded Successfully!";
                                $messageType = "success";

                                // Regenerate CSRF Token
                                SessionManager::set(
                                    "csrf_token",
                                    bin2hex(random_bytes(32))
                                );

                            } catch (PDOException $e) {

                                // Delete New File If Database Update Fails
                                if (is_file($destination)) {
                                    unlink($destination);
                                }

                                $message = "Unable to update profile picture!";
                                $messageType = "danger";

                            }

                        } else {

                            $message = "Unable to upload image!";
                            $messageType = "danger";

                        }
                    }
                }
            }
        }
    }

    // --------------------------------
    // REMOVE PROFILE PICTURE
    // --------------------------------

    elseif (isset($_POST["remove_image"])) {

        if ($currentImage) {

            try {

                // Remove Image From Database
                $deleteStmt = $pdo->prepare("
                    UPDATE users
                    SET profile_image = NULL
                    WHERE id = ?
                ");

                $deleteStmt->execute([$userId]);

                // Delete Physical Image File
                $oldFileName = basename($currentImage);

                $oldFile = $uploadDir . $oldFileName;

                if (is_file($oldFile)) {
                    unlink($oldFile);
                }

                $currentImage = null;

                $message = "Profile Picture Removed Successfully!";
                $messageType = "success";

                // Regenerate CSRF Token
                SessionManager::set(
                    "csrf_token",
                    bin2hex(random_bytes(32))
                );

            } catch (PDOException $e) {

                $message = "Unable to remove profile picture!";
                $messageType = "danger";

            }

        } else {

            $message = "No profile picture available!";
            $messageType = "warning";

        }
    }
}

// Validate Current Image Before Displaying
$displayImage = null;

if ($currentImage) {

    $safeImageName = basename($currentImage);

    $imagePath = $uploadDir . $safeImageName;

    if (is_file($imagePath)) {

        $displayImage = $safeImageName;

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profile Picture | WebApp</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background-color: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .profile-card {
            width: 100%;
            max-width: 450px;
            border: none;
            border-radius: 15px;
        }

        .profile-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
        }

    </style>

</head>

<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100 py-5">

    <div class="card shadow border-0 p-4 profile-card">

        <h3 class="text-center mb-4">
            Profile Picture
        </h3>


        <!-- Success / Error Message -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-<?= e($messageType) ?>">

                <?= e($message) ?>

            </div>

        <?php endif; ?>


        <!-- Current Profile Picture -->

        <div class="text-center mb-4">

            <?php if ($displayImage): ?>

                <img
                    src="../uploads/profiles/<?= e($displayImage) ?>"
                    alt="Profile Picture"
                    class="rounded-circle border profile-image"
                >

            <?php else: ?>

                <div
                    class="rounded-circle bg-secondary text-white d-flex justify-content-center align-items-center mx-auto"
                    style="width:150px;height:150px;font-size:55px;"
                >

                    👤

                </div>

            <?php endif; ?>

        </div>


        <!-- Upload Form -->

        <form
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(SessionManager::get("csrf_token")) ?>"
            >

            <div class="mb-3">

                <label class="form-label">
                    Choose Profile Picture
                </label>

                <input
                    type="file"
                    name="profile_image"
                    class="form-control"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >

                <small class="text-muted">

                    JPG, PNG, WEBP | Maximum 2 MB

                </small>

            </div>


            <button
                type="submit"
                name="upload_image"
                class="btn btn-primary w-100"
            >

                Upload Picture

            </button>

        </form>


        <!-- Remove Picture Form -->

        <?php if ($currentImage): ?>

            <form
                method="POST"
                class="mt-3"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(SessionManager::get("csrf_token")) ?>"
                >

                <button
                    type="submit"
                    name="remove_image"
                    class="btn btn-danger w-100"
                    onclick="return confirm('Are you sure you want to remove your profile picture?')"
                >

                    Remove Picture

                </button>

            </form>

        <?php endif; ?>


        <!-- Navigation -->

        <div class="text-center mt-4">

            <a
                href="../user/profile.php"
                class="text-decoration-none"
            >

                Back to My Profile

            </a>

        </div>

    </div>

</div>

</body>

</html>