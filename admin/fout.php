<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Staat niet in Figma: zelfde opbouw als K97, K98 en K99 van de klant.
// Het fouttype: een databasefout kan hierheen sturen met ?fout=500, anders is het 404.
// Alleen een type uit deze lijst telt, zodat niemand via de URL een eigen tekst laat tonen.
// Fouttypes:
//   '500' er ging iets mis op de server
//   '403' de admin probeert een pagina te openen die bij een ander soort account hoort (check-role.php stuurt nu naar de aanmeldpagina)
//   '404' de pagina bestaat niet (bv. een klant die niet meer bestaat)
$errorType = '404';
if (isset($_GET['fout']) && in_array($_GET['fout'], ['500', '403', '404'], true)) {
    $errorType = $_GET['fout'];
}

// Waar de knop naartoe gaat bij 403 en 404
$homePage = 'dashboard.php';
$homeButtonText = 'Naar het dashboard';

// De pagina waar het misging, voor "Opnieuw proberen" bij een serverfout
$failedPage = 'dashboard.php';

// De teksten en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde foutpagina hebben
include __DIR__ . '/../includes/error-page.php';
