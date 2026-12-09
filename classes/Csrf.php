<?php
// Beschermt formulieren tegen CSRF: een geheim token in de sessie en in een verborgen veld.
// Vereist een gestarte sessie (bootstrap.php).

class Csrf
{
    public function __construct()
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public function getToken()
    {
        return $_SESSION['csrf_token'];
    }

    public function isValid($token)
    {
        if (!is_string($token)) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
