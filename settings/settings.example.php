<?php
    // Voorbeeld voor de databaseverbinding.
    // Kopieer dit bestand naar settings.php (in deze map) en vul je eigen gegevens in.
    // settings.php staat in .gitignore: je gegevens komen nooit op GitHub.
    //   MAMP (Mac):       port 8889, username root, password root
    //   XAMPP (Windows):  port 3306, username root, password leeg ("")
    const DATABASE_SETTINGS = [
        "db" => [
            "host" => "localhost",
            "port" => 8889,
            "db_name" => "roadly",
            "username" => "jouw_gebruikersnaam",
            "password" => "jouw_wachtwoord"
        ]
    ];
