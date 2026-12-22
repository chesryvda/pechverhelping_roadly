<?php
require_once __DIR__ . '/../includes/navigation.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';

// "Terug" gaat naar de pagina waar je vandaan kwam (?terug=dashboard), anders naar de homepage.
// is_string: via de URL kan iemand ook een array sturen (?terug[]=x).
$headerBackPage = 'index.php';
if (isset($_GET['terug']) && is_string($_GET['terug']) && isset($customerBackPages[$_GET['terug']])) {
    $headerBackPage = $customerBackPages[$_GET['terug']];
}

// De tekst en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde privacypagina hebben
include __DIR__ . '/../includes/privacy-page.php';
