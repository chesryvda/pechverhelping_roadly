<?php
    // Online (Railway): daar is geen settings.php, dus lezen we de variabelen die Railway instelt
    // bij de MySQL-databank (MYSQLHOST, MYSQLPORT...). Zo staat er nooit een wachtwoord in de code.
    // Lokaal gebruikt classes/Db.php gewoon settings.php.

    // define en geen const: een const mag geen functie zoals getenv() gebruiken
    define('DATABASE_SETTINGS', [
        "db" => [
            "host" => getenv("MYSQLHOST"),
            "port" => getenv("MYSQLPORT"),
            "db_name" => getenv("MYSQLDATABASE"),
            "username" => getenv("MYSQLUSER"),
            "password" => getenv("MYSQLPASSWORD")
        ]
    ]);
