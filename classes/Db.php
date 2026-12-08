<?php
    // Eenmalige DB connectie met PDO (Singleton Pattern)
    require_once(__DIR__ . "/../settings/settings.php");

    class Db {
        private static $conn;

        public static function getConnection() {
            if (self::$conn === null) {
                // DB connectie
                // host, port, db_name, username, password uit settings/settings.php
                // charset=utf8mb4 zorgt dat "België" en "€" niet stukgaan
                self::$conn = new PDO(
                    'mysql:host=' . DATABASE_SETTINGS["db"]["host"]
                        . ';port=' . DATABASE_SETTINGS["db"]["port"]
                        . ';dbname=' . DATABASE_SETTINGS["db"]["db_name"]
                        . ';charset=utf8mb4',
                    DATABASE_SETTINGS["db"]["username"],
                    DATABASE_SETTINGS["db"]["password"],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            }
            return self::$conn;
        }
    }
    