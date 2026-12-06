<?php

require_once __DIR__ . "/SessionManager.php";
require_once __DIR__ . "/../config/database.php";

class Auth
{
    // --------------------------------
    // CLEAR REMEMBER ME COOKIE
    // --------------------------------

    private static function clearRememberCookie()
    {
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

        unset($_COOKIE["remember_me"]);
    }


    // --------------------------------
    // CHECK AUTHENTICATION
    // --------------------------------

    public static function check()
    {
        global $pdo;

        // Start Session
        SessionManager::start();

        // Check Database Connection
        if (!isset($pdo) || !$pdo instanceof PDO) {

            error_log("Database connection error in Auth.php");

            http_response_code(500);

            exit("Internal Server Error.");

        }


        // --------------------------------
        // VERIFY EXISTING SESSION
        // --------------------------------

        if (SessionManager::get("user_id")) {

            $userId = (int) SessionManager::get("user_id");

            $stmt = $pdo->prepare("
                SELECT session_version
                FROM users
                WHERE id = ?
                AND status = 'active'
                LIMIT 1
            ");

            $stmt->execute([$userId]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify Session Version
            if (
                !$user ||
                !isset($_SESSION["session_version"]) ||
                (int) $_SESSION["session_version"] !==
                (int) $user["session_version"]
            ) {

                // Destroy Invalid Session
                SessionManager::destroy();

                // Clear Remember Cookie
                self::clearRememberCookie();

                header("Location: /web-app-boilerplate/auth/login.php");
                exit;

            }

            return;
        }


        // --------------------------------
        // REMEMBER ME AUTHENTICATION
        // --------------------------------

        if (isset($_COOKIE["remember_me"])) {

            $cookieValue = $_COOKIE["remember_me"];

            // Validate Cookie Format
            if (
                !is_string($cookieValue) ||
                strlen($cookieValue) > 100
            ) {

                self::clearRememberCookie();

            } else {

                $cookieParts = explode(":", $cookieValue);

                if (
                    count($cookieParts) === 2 &&
                    preg_match('/^[a-f0-9]{32}$/', $cookieParts[0]) &&
                    preg_match('/^[a-f0-9]{64}$/', $cookieParts[1])
                ) {

                    $selector = $cookieParts[0];

                    $validator = $cookieParts[1];

                    // Fetch Remember Token
                    $stmt = $pdo->prepare("
                        SELECT
                            rt.id,
                            rt.user_id,
                            rt.selector,
                            rt.token_hash,
                            u.name,
                            u.email,
                            u.role_id,
                            u.session_version
                        FROM remember_tokens rt

                        INNER JOIN users u
                            ON rt.user_id = u.id

                        WHERE rt.selector = ?
                        AND rt.expires_at > NOW()
                        AND u.status = 'active'

                        LIMIT 1
                    ");

                    $stmt->execute([$selector]);

                    $token = $stmt->fetch(PDO::FETCH_ASSOC);


                    // Verify Remember Token
                    if (
                        $token &&
                        hash_equals(
                            $token["token_hash"],
                            hash("sha256", $validator)
                        )
                    ) {

                        // Validate Role
                        if (
                            !in_array(
                                (int)$token["role_id"],
                                [1, 2, 3],
                                true
                            )
                        ) {

                            self::clearRememberCookie();

                            header("Location: /web-app-boilerplate/auth/login.php");
                            exit;

                        }


                        // --------------------------------
                        // GENERATE NEW REMEMBER TOKEN
                        // --------------------------------

                        $newSelector = bin2hex(random_bytes(16));

                        $newValidator = bin2hex(random_bytes(32));

                        $newHash = hash(
                            "sha256",
                            $newValidator
                        );

                        $expirySeconds = 30 * 24 * 60 * 60;

                        $newExpiry = date(
                            "Y-m-d H:i:s",
                            time() + $expirySeconds
                        );


                        // Update Token Only If Old Token Matches
                        $updateStmt = $pdo->prepare("
                            UPDATE remember_tokens

                            SET
                                selector = ?,
                                token_hash = ?,
                                expires_at = ?

                            WHERE id = ?
                            AND selector = ?
                            AND token_hash = ?
                        ");

                        $updateStmt->execute([
                            $newSelector,
                            $newHash,
                            $newExpiry,
                            $token["id"],
                            $selector,
                            $token["token_hash"]
                        ]);


                        // Ensure Token Was Rotated Successfully
                        if ($updateStmt->rowCount() !== 1) {

                            self::clearRememberCookie();

                            header("Location: /web-app-boilerplate/auth/login.php");
                            exit;

                        }


                        // --------------------------------
                        // RESTORE USER SESSION
                        // --------------------------------

                        session_regenerate_id(true);

                        SessionManager::set(
                            "user_id",
                            (int)$token["user_id"]
                        );

                        SessionManager::set(
                            "user_name",
                            $token["name"]
                        );

                        SessionManager::set(
                            "user_email",
                            $token["email"]
                        );

                        SessionManager::set(
                            "role_id",
                            (int)$token["role_id"]
                        );

                        SessionManager::set(
                            "session_version",
                            (int)$token["session_version"]
                        );


                        // Generate CSRF Token
                        SessionManager::set(
                            "csrf_token",
                            bin2hex(random_bytes(32))
                        );


                        // --------------------------------
                        // UPDATE REMEMBER COOKIE
                        // --------------------------------

                        setcookie(
                            "remember_me",
                            $newSelector . ":" . $newValidator,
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

                        return;

                    } else {

                        // Invalid or Expired Token
                        self::clearRememberCookie();

                    }

                } else {

                    // Invalid Cookie Format
                    self::clearRememberCookie();

                }
            }
        }


        // --------------------------------
        // USER NOT AUTHENTICATED
        // --------------------------------

        if (!SessionManager::get("user_id")) {

            header("Location: /web-app-boilerplate/auth/login.php");
            exit;

        }
    }


    // --------------------------------
    // CHECK USER ROLE
    // --------------------------------

    public static function hasRole($roleId)
    {
        return (int)SessionManager::get("role_id") === (int)$roleId;
    }


    // --------------------------------
    // REQUIRE SPECIFIC ROLE
    // --------------------------------

    public static function requireRole($roleId)
    {
        self::check();

        if (!self::hasRole($roleId)) {

            http_response_code(403);

            exit("403 - Access Denied!");

        }
    }
}

?>