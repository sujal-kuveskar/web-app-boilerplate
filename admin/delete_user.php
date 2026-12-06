<?php

require_once "../config/database.php";
require_once "../classes/Auth.php";
require_once "../classes/SessionManager.php";

Auth::requireRole(1);

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid Request!");
}

// Check CSRF Token
$token = $_POST["csrf_token"] ?? "";
$sessionToken = SessionManager::get("csrf_token");

if (
    !$sessionToken ||
    !hash_equals($sessionToken, $token)
) {
    die("Invalid Security Token!");
}

// Get User ID
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid User ID!");
}

// Prevent Admin from deleting own account
if ((int)$id === (int)SessionManager::get("user_id")) {
    die("You cannot delete your own account!");
}

// Check if user exists
$check = $pdo->prepare("
    SELECT id, role_id, status, profile_image
    FROM users
    WHERE id = ?
");

$check->execute([$id]);

$user = $check->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User Not Found!");
}

// Prevent deleting the last active Admin
if (
    (int)$user["role_id"] === 1 &&
    $user["status"] === "active"
) {
    $adminCheck = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE role_id = 1
        AND status = 'active'
    ");

    $adminCheck->execute();

    $adminCount = (int)$adminCheck->fetchColumn();

    if ($adminCount <= 1) {
        die("You cannot delete the last active Admin!");
    }
}

try {

    $pdo->beginTransaction();

    // Delete Remember Me Tokens
    $rememberStmt = $pdo->prepare("
        DELETE FROM remember_tokens
        WHERE user_id = ?
    ");

    $rememberStmt->execute([$id]);

    // Delete Password Reset Tokens
    $resetStmt = $pdo->prepare("
        DELETE FROM password_resets
        WHERE user_id = ?
    ");

    $resetStmt->execute([$id]);

    // Delete User
    $deleteStmt = $pdo->prepare("
        DELETE FROM users
        WHERE id = ?
    ");

    $deleteStmt->execute([$id]);

    $pdo->commit();

    // Delete Profile Picture
    if (!empty($user["profile_image"])) {

        $imageName = basename($user["profile_image"]);

        $imagePath = __DIR__ . "/../uploads/profiles/" . $imageName;

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    // Redirect
    header("Location: manage_users.php");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Unable to delete user. Please try again.");

}

?>