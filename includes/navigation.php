<?php
// Het menu van Roadly op één plek, voor header.php, footer.php en klant/privacy.php.
// Alleen gegevens (arrays), geen HTML.

// Links van een pagina in klant/, admin/ of pechverhelper/ beginnen met '..' (één map omhoog).
// 404.php staat in de hoofdmap en zet $rootUrl zelf, vóór het de header inlaadt.
if (!isset($rootUrl)) {
    $rootUrl = '..';
}

// Wie op deze pagina is, bv. 'dashboard.php'
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Telefoonnummer van Roadly voor elke belknop (header, footer, pech melden, foutpagina).
// Een verzonnen nummer: Roadly is een schoolproject.
$roadlyTelLink = 'tel:+3290000000';

// Menu per rol: sectie => [label, pagina, icoon]. De pagina staat in de map van de rol.
// Het icoon is assets/icons/nav-{icoon}.svg (Tabler, zoals in Figma).
$navigationLinks = [
    'klant' => [
        'home' => ['Home', 'dashboard.php', 'home'],
        'oproepen' => ['Oproepen', 'oproepen.php', 'list-details'],
        'abonnement' => ['Abonnement', 'abonnement.php', 'credit-card'],
        'profiel' => ['Profiel', 'profiel.php', 'user'],
    ],
    'pechverhelper' => [
        'inbox' => ['Inbox', 'inbox.php', 'inbox'],
        'oproep' => ['Mijn oproep', 'oproep.php', 'truck'],
        'profiel' => ['Profiel', 'profiel.php', 'user'],
    ],
    'admin' => [
        'dashboard' => ['Dashboard', 'dashboard.php', 'layout-dashboard'],
        'oproepen' => ['Oproepen', 'oproepen.php', 'list-details'],
        'klanten' => ['Klanten', 'klanten.php', 'users'],
        'verhelpers' => ['Pechverhelpers', 'pechverhelpers.php', 'truck'],
    ],
];

// De startpagina van elke rol (de eerste link van het menu)
$homePages = [
    'klant' => 'dashboard.php',
    'pechverhelper' => 'inbox.php',
    'admin' => 'dashboard.php',
];

// Kortere labels voor de tabbalk, waar 4 items naast elkaar op 360px moeten passen (zoals in Figma)
$shortLabels = [
    'Pechverhelpers' => 'Verhelpers',
];

// Pagina's die niet zelf in het menu staan, maar wel bij een sectie horen.
// Op pech-melden.php blijft "Home" dus actief (zoals in Figma).
$subpages = [
    'klant' => [
        'pech-melden.php' => 'home',
        'pech-bevestiging.php' => 'home',
        'account-aangemaakt.php' => 'home',
        'voertuig-wijzigen.php' => 'abonnement',
    ],
    'pechverhelper' => [
        'afsluiten.php' => 'oproep',
    ],
    'admin' => [
        'klant-detail.php' => 'klanten',
        'pechverhelper-detail.php' => 'verhelpers',
        'pechverhelper-toevoegen.php' => 'verhelpers',
        'admin-toevoegen.php' => 'dashboard',
    ],
];

// "Terug" op klant/privacy.php: een korte sleutel in de URL (?terug=dashboard) => pagina in klant/.
// Alleen sleutels uit deze lijst tellen, zodat niemand via de URL een eigen link kan meegeven.
$customerBackPages = [
    'home' => 'index.php',
    'aanmelden' => 'aanmelden.php',
    'wachtwoord-vergeten' => 'wachtwoord-vergeten.php',
    'nieuw-wachtwoord' => 'nieuw-wachtwoord.php',
    'gegevens' => 'registratie-gegevens.php',
    'keuze-abonnement' => 'registratie-abonnement.php',
    'registratie' => 'registratie-betalen.php',
    'account-aangemaakt' => 'account-aangemaakt.php',
    'dashboard' => 'dashboard.php',
    'pech-melden' => 'pech-melden.php',
    'pech-bevestiging' => 'pech-bevestiging.php',
    'oproepen' => 'oproepen.php',
    'abonnement' => 'abonnement.php',
    'voertuig-wijzigen' => 'voertuig-wijzigen.php',
    'profiel' => 'profiel.php',
    'wachtwoord-wijzigen' => 'wachtwoord-wijzigen.php',
];
