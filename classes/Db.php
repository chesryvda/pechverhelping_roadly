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
                // Dezelfde tijd in MySQL als in PHP (Europe/Brussels, zie bootstrap.php).
                // Online (Railway) draait MySQL in UTC: zonder deze regel zouden NOW() en CURDATE() een uur verschillen
                // van de uren die PHP toont. date('P') geeft het verschil met UTC, bv. +01:00 in de winter en +02:00 in de zomer.
                self::$conn->exec("SET time_zone = '" . date('P') . "'");
            }
            return self::$conn;
        }
    }
    