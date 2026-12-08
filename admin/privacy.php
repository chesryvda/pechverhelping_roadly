<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Staat niet in Figma: zelfde pagina als K13 van de klant. "Terug" gaat naar de startpagina van de admin.
$headerBackPage = 'dashboard.php';

// De tekst en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde privacypagina hebben
include __DIR__ . '/../includes/privacy-page.php';
