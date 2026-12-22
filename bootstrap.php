<?php
    // Autoloader van Composer: laadt een klasse uit classes/ zodra je ze gebruikt (PSR-4, zie composer.json).
    // Roadly\Models\Vehicle staat in classes/Models/Vehicle.php. De map vendor/ staat in git:
    // na een git pull werkt het meteen, ook zonder Composer.
    require_once __DIR__ . '/vendor/autoload.php';

    // Alle datums en tijden in Belgische tijd
    date_default_timezone_set('Europe/Brussels');

    // Voorkomen telkens opnieuw inladen van de session_start()
    session_start();