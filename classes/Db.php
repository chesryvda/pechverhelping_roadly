<?php
namespace Roadly;

use PDO;

    // Eenmalige DB connectie met PDO (Singleton Pattern)
    // Lokaal: settings/settings.php met je eigen gegevens (staat niet op GitHub).
    // Online (Railway) is er geen settings.php: dan komen de gegevens uit de variabelen van Railway.
    if (file_exists(__DIR__ . "/../settings/settings.php")) {
        require_once(__DIR__ . "/../settings/settings.php");
    } else {
        require_once(__DIR__ . "/../settings/settings.railway.php");
    }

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
    