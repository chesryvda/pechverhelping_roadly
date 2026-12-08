<?php
require_once __DIR__ . '/../classes/View/Navigation.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// "Terug" gaat naar de pagina waar je vandaan kwam (?terug=dashboard), anders naar de homepage
$headerBackPage = Navigation::getCustomerBackPage($_GET['terug'] ?? '');

// De tekst en de HTML staan in het gedeelde include, zodat klant, pechverhelper en admin dezelfde privacypagina hebben
include __DIR__ . '/../includes/privacy-page.php';
