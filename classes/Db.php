<?php
    // Eenmalige DB connectie met PDO (Singleton Pattern)
    require_once(__DIR__ . "/../settings/settings.php");

    class Db {
        private static $conn;

        public static function getConnection() {
            if (self::$conn === null) {
                // DB connectie
                // host/server, db_name, username, password
                self::$conn = new PDO(
                    'mysql:host=' . DATABASE_SETTINGS["db"]["host"] . ';dbname=' . DATABASE_SETTINGS["db"]["db_name"],
                    DATABASE_SETTINGS["db"]["username"],
                    DATABASE_SETTINGS["db"]["password"],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            }
            return self::$conn;
        }
    }
    