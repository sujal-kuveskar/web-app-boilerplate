<?php

require_once "../config/database.php";
require_once "../classes/SessionManager.php";

// Start Session
SessionManager::start();

// --------------------------------
// REMOVE REMEMBER ME TOKEN
// --------------------------------

$rememberCookie = $_COOKIE["remember_me"] ?? "";

if (is_string($rememberCookie) && $rememberCookie !== "") {

    $cookieParts = explode(":", $rememberCookie);

    if (
        count($cookieParts) === 2 &&
        preg_match('/^[a-f0-9]{32}$/', $cookieParts[0]) &&
        preg_match('/^[a-f0-9]{64}$/', $cookieParts[1])
    ) {

        $selector = $cookieParts[0];

        try {

            $stmt = $pdo->prepare("
                DELETE FROM remember_tokens
                WHERE selector = ?
            ");

            $stmt->execute([$selector]);

        } catch (PDOException $e) {

            error_log("Logout token deletion failed: " . $e->getMessage());

        }

    }

}

// --------------------------------
// REMOVE REMEMBER ME COOKIE
// --------------------------------

setcookie("remember_me", "", [
    "expires" => time() - 3600,
    "path" => "/web-app-boilerplate",
    "secure" => (
        isset($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "off"
    ),
    "httponly" => true,
    "samesite" => "Lax"
]);

// --------------------------------
// DESTROY SESSION
// --------------------------------

SessionManager::destroy();

// --------------------------------
// REDIRECT TO LOGIN
// --------------------------------

header("Location: login.php");
exit;

?>