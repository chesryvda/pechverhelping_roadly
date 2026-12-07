<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later stuurt de server de klant hierheen bij een fout, met het juiste fouttype.
// Fouttypes (Figma):
//   '500' K97 er ging iets mis op de server
//   '403' K98 de klant probeert een pagina te openen die bij een ander soort account hoort
//   '404' K99 de pagina bestaat niet
$errorType = '404';

// Waar de knop naartoe gaat bij 403 en 404
$homePage = 'dashboard.php';
$homeButtonText = 'Naar mijn dashboard';

// De pagina waar het misging, voor "Opnieuw proberen" bij een serverfout
$failedPage = 'dashboard.php';

// De teksten en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde foutpagina hebben
include __DIR__ . '/../includes/error-page.php';
