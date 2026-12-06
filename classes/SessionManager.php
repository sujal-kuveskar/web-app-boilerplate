<?php

class SessionManager
{
    private const TIMEOUT = 900; // 15 Minutes

    private static $started = false;


    // --------------------------------
    // START SESSION
    // --------------------------------

    public static function start()
    {
        // If session is already active
        if (session_status() === PHP_SESSION_ACTIVE) {

            self::checkTimeout();

            return;
        }

        // Configure Session Security
        if (session_status() === PHP_SESSION_NONE) {

            // Prevent Session Fixation
            ini_set("session.use_strict_mode", "1");

            // Cookies Only
            ini_set("session.use_only_cookies", "1");

            // Prevent JavaScript Access
            ini_set("session.cookie_httponly", "1");

            // Secure Cookie on HTTPS
            $secure = (
                isset($_SERVER["HTTPS"]) &&
                $_SERVER["HTTPS"] !== "off"
            );

            // Configure Session Cookie
            session_set_cookie_params([
                "lifetime" => 0,
                "path" => "/web-app-boilerplate",
                "domain" => "",
                "secure" => $secure,
                "httponly" => true,
                "samesite" => "Lax"
            ]);

            session_start();

            self::$started = true;

            self::checkTimeout();
        }
    }


    // --------------------------------
    // CHECK SESSION TIMEOUT
    // --------------------------------

    private static function checkTimeout()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        if (isset($_SESSION["last_activity"])) {

            $lastActivity = (int)$_SESSION["last_activity"];

            $inactiveTime = time() - $lastActivity;

            // Session Expired
            if (
                $lastActivity <= 0 ||
                $inactiveTime > self::TIMEOUT
            ) {

                // Clear Existing Session Data
                $_SESSION = [];

                // Generate New Session ID
                session_regenerate_id(true);

            }
        }

        // Update Last Activity
        $_SESSION["last_activity"] = time();
    }


    // --------------------------------
    // SET SESSION VALUE
    // --------------------------------

    public static function set($key, $value)
    {
        self::start();

        $_SESSION[$key] = $value;
    }


    // --------------------------------
    // GET SESSION VALUE
    // --------------------------------

    public static function get($key)
    {
        self::start();

        return $_SESSION[$key] ?? null;
    }


    // --------------------------------
    // CHECK SESSION VALUE
    // --------------------------------

    public static function has($key)
    {
        self::start();

        return isset($_SESSION[$key]);
    }


    // --------------------------------
    // REMOVE SESSION VALUE
    // --------------------------------

    public static function remove($key)
    {
        self::start();

        unset($_SESSION[$key]);
    }


    // --------------------------------
    // DESTROY SESSION
    // --------------------------------

    public static function destroy()
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::start();
        }

        if (session_status() === PHP_SESSION_ACTIVE) {

            // Clear All Session Data
            $_SESSION = [];

            // Remove Session Cookie
            if (ini_get("session.use_cookies")) {

                $params = session_get_cookie_params();

                setcookie(session_name(), "", [
                    "expires" => time() - 42000,
                    "path" => $params["path"],
                    "domain" => $params["domain"],
                    "secure" => $params["secure"],
                    "httponly" => $params["httponly"],
                    "samesite" => $params["samesite"] ?? "Lax"
                ]);
            }

            // Destroy Session
            session_destroy();

            self::$started = false;
        }
    }
}

?>