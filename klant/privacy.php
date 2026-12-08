<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Waar "Terug" naartoe gaat
$headerBackPage = 'index.php';

// De tekst en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde privacypagina hebben
include __DIR__ . '/../includes/privacy-page.php';
