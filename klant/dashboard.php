<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later bepaalt een klasse de toestand uit het abonnement en de lopende oproep in de database.
// De HTML hieronder blijft dan gelijk.
// Toestanden (Figma):
//   Geen lopende oproep
//     'geen-oproep'           K04  gewoon dashboard
//     'betaling-te-laat'      K04b de factuur is niet op tijd betaald
//     'oproep-geannuleerd'    K04c de klant heeft net een oproep geannuleerd
//     'abonnement-gestopt'    K04d de verlenging stond uit en de periode is voorbij
//     'factuur-open'          K04e de factuur staat nog open
//     'abonnement-verlengd'   K04f het abonnement is net verlengd
//     'verlengen-1-maand'     de automatische verlenging staat uit, nog 1 maand (PRD K4.1)
//     'verlengen-2-weken'     idem, nog 2 weken
//     'verlengen-1-week'      idem, nog 1 week
//   Wachten op hulp
//     'wachten'               K07  nog geen pechverhelper
//     'annuleren-dialoog'     K07b de klant klikte op Oproep annuleren
//     'lang-wachten'          K07c er is al lang geen pechverhelper vrij
//     'status-niet-vernieuwd' K07d de status kon niet vernieuwd worden
//   Toegewezen
//     'toegewezen'            een pechverhelper kreeg de oproep voorgesteld en heeft 60 s om te antwoorden
//   Onderweg
//     'onderweg'              K08  een pechverhelper heeft de oproep aangenomen
//     'annuleren-te-laat'     K08b annuleren lukte niet, de pechverhelper was net sneller
//     'status-veranderd'      K08c de status is net veranderd naar onderweg
//   Bezig
//     'bezig'                 de pechverhelper is bij de klant (±100 m) en werkt aan de auto
//   Afgesloten
//     'opgelost'              K09  de pech is ter plaatse opgelost
//     'garage'                K09b de auto gaat naar een garage
//   Twee voertuigen (PRD K3.5): één dashboard, per nummerplaat een eigen blok
//     'twee-voertuigen'       geen lopende oproep
//     'twee-oproepen'         voor elk voertuig loopt een oproep
$dashboardState = 'geen-oproep';

// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
$customer = ['firstName' => 'Sofie'];

$subscription = [
    'plan' => 'Roadly Basis',
    'period' => '14/03/2026 tot 13/03/2027',
    'renewalDate' => '14/03/2027',
    'endDate' => '13/03/2027',
    'callsLeft' => 2,
    'callsIncluded' => 3,
    'daysToRenewal' => 102,
    'invoiceAmount' => "€\u{00A0}242,00",
    'invoiceDueDate' => '13/04/2026',
    'paymentStatus' => 'Betaald',
    'paymentBadge' => 'betaald',
    'periodText' => 'Verlengt automatisch.',
];

$lastCall = [
    'date' => '12/04/2026',
    'title' => 'Lekke band',
    'location' => 'E40 richting Gent, 9070 Destelbergen',
    'status' => 'Opgelost',
    'badge' => 'opgelost',
];

$activeCall = [
    'reportedAt' => '14:32',
    'minutesSinceCall' => 3,
    'helperFirstName' => 'Kevin',
    'helperPhoneLink' => '+32470123456',
    'acceptedAt' => '14:41',
    'expectedArrival' => '14:55',
    'arrivedAt' => '14:53',
    'location' => 'E17 richting Antwerpen, km 52,3',
    'callNumber' => 2,
    'lastUpdate' => '14:35',
];

$safetyTips = [
    'Zet je fluohesje aan voor je uitstapt.',
    'Wacht achter de vangrail, niet in je auto.',
    'Plaats je gevarendriehoek 30 m achter je auto. Op de snelweg 100 m.',
    'In gevaar? Bel 112.',
];

// Welke soort oproep loopt er? 'geen', 'wachten', 'toegewezen', 'onderweg', 'bezig' of 'afgesloten'
$callPhase = 'geen';

if (in_array($dashboardState, ['wachten', 'annuleren-dialoog', 'lang-wachten', 'status-niet-vernieuwd'])) {
    $callPhase = 'wachten';
}

if ($dashboardState === 'toegewezen') {
    $callPhase = 'toegewezen';
}

if (in_array($dashboardState, ['onderweg', 'annuleren-te-laat', 'status-veranderd'])) {
    $callPhase = 'onderweg';
}

if ($dashboardState === 'bezig') {
    $callPhase = 'bezig';
}

if (in_array($dashboardState, ['opgelost', 'garage'])) {
    $callPhase = 'afgesloten';
}

// Badge en label van een lopende oproep. Later levert een klasse het label (getStatusLabel()).
$callStatuses = [
    'wachten' => ['badge' => 'wachten', 'status' => 'Wachten op hulp'],
    'toegewezen' => ['badge' => 'toegewezen', 'status' => 'Toegewezen'],
    'onderweg' => ['badge' => 'onderweg', 'status' => 'Onderweg'],
    'bezig' => ['badge' => 'bezig', 'status' => 'Bezig'],
];

// Annuleren kan alleen zolang niemand de oproep aanvaard heeft (PRD K3.3)
$canCancel = in_array($callPhase, ['wachten', 'toegewezen']);
$helperIsComing = in_array($callPhase, ['onderweg', 'bezig']);

$callsCounter = $subscription['callsLeft'] . '/' . $subscription['callsIncluded'];

// Standaard: geen oproep (K04)
$counters = [
    ['value' => $callsCounter, 'label' => 'oproepen over in deze periode'],
    ['value' => $subscription['daysToRenewal'], 'label' => 'dagen tot verlenging'],
];
$canReportBreakdown = true;
$showOverview = true;
$notice = null;
$noticePosition = '';
$showCancelDialog = $dashboardState === 'annuleren-dialoog';

if ($dashboardState === 'betaling-te-laat') {
    $subscription['daysToRenewal'] = 328;
    $counters = [
        ['value' => $callsCounter, 'label' => 'oproepen over'],
        ['value' => $subscription['daysToRenewal'], 'label' => 'dagen tot verlenging'],
    ];
    $showOverview = false;
    $canReportBreakdown = false;
    $notice = ['type' => 'warning', 'text' => 'Je factuur van ' . $subscription['invoiceAmount'] . ' moest betaald zijn op ' . $subscription['invoiceDueDate'] . '. Betaal ze eerst, daarna kun je weer pech melden.'];
    $noticePosition = 'top';
}

if ($dashboardState === 'oproep-geannuleerd') {
    $notice = ['type' => 'success', 'text' => 'Je oproep is geannuleerd. Deze oproep telt niet mee: je hebt nog ' . $subscription['callsLeft'] . ' van ' . $subscription['callsIncluded'] . ' oproepen.'];
    $noticePosition = 'after-title';
}

if ($dashboardState === 'abonnement-gestopt') {
    $counters = [
        ['value' => '0', 'label' => 'oproepen over'],
        ['value' => 'Uit', 'label' => 'automatische verlenging'],
    ];
    $canReportBreakdown = false;
    $subscription['periodText'] = 'Gestopt, de verlenging stond uit.';
    $notice = ['type' => 'warning', 'text' => 'Je abonnement is gestopt op 13/03/2027 omdat de verlenging uit stond. Pech melden kan pas weer met een nieuw abonnement.'];
    $noticePosition = 'after-title';
}

if ($dashboardState === 'factuur-open') {
    $subscription['paymentStatus'] = 'Openstaand';
    $subscription['paymentBadge'] = 'openstaand';
    $notice = ['type' => 'info', 'text' => 'Je factuur van ' . $subscription['invoiceAmount'] . ' staat nog open. Betaal voor ' . $subscription['invoiceDueDate'] . '.'];
    $noticePosition = 'after-title';
}

if ($dashboardState === 'abonnement-verlengd') {
    $subscription['period'] = '14/03/2027 tot 13/03/2028';
    $counters = [
        ['value' => '3/3', 'label' => 'oproepen over in deze periode'],
        ['value' => '365', 'label' => 'dagen tot verlenging'],
    ];
    $notice = ['type' => 'success', 'text' => 'Je abonnement is verlengd tot 13/03/2028. Je hebt weer 3 oproepen.'];
    $noticePosition = 'after-title';
}

// Waarschuwing voor het einde van het abonnement (PRD K4.1). Alleen als de automatische verlenging uit staat.
$renewalWarnings = [
    'verlengen-1-maand' => ['days' => 30, 'type' => 'info'],
    'verlengen-2-weken' => ['days' => 14, 'type' => 'warning'],
    'verlengen-1-week' => ['days' => 7, 'type' => 'warning'],
];
$showRenewButton = false;

if (isset($renewalWarnings[$dashboardState])) {
    $renewalWarning = $renewalWarnings[$dashboardState];
    $subscription['daysToRenewal'] = $renewalWarning['days'];
    $subscription['periodText'] = 'Verlengt niet automatisch.';
    $counters = [
        ['value' => $callsCounter, 'label' => 'oproepen over in deze periode'],
        ['value' => $subscription['daysToRenewal'], 'label' => 'dagen tot het einde'],
    ];
    $notice = ['type' => $renewalWarning['type'], 'text' => 'Je abonnement stopt over ' . $renewalWarning['days'] . ' dagen, op ' . $subscription['endDate'] . '. Verleng het om daarna nog pech te kunnen melden. Je krijgt dan weer ' . $subscription['callsIncluded'] . ' oproepen.'];
    $noticePosition = 'after-title';
    $showRenewButton = true;
}

if ($canCancel) {
    if ($dashboardState === 'lang-wachten') {
        $activeCall['minutesSinceCall'] = 25;
    }
    $counters = [
        ['value' => $activeCall['minutesSinceCall'] . ' min', 'label' => 'sinds je oproep'],
        ['value' => $activeCall['reportedAt'], 'label' => 'gemeld om'],
    ];
    $canReportBreakdown = false;
}

if ($dashboardState === 'lang-wachten') {
    $notice = ['type' => 'warning', 'text' => 'Er is nog geen pechverhelper vrij in je buurt. We blijven zoeken. Sta je op een gevaarlijke plek? Bel Roadly of 112.'];
    $noticePosition = 'after-text';
}

if ($dashboardState === 'status-niet-vernieuwd') {
    $notice = ['type' => 'warning', 'text' => 'We kunnen je status nu niet vernieuwen. Laatste update om ' . $activeCall['lastUpdate'] . '. Twijfel je? Bel Roadly.'];
    $noticePosition = 'after-text';
}

if ($callPhase === 'onderweg') {
    $activeCall['minutesSinceCall'] = 12;
    $counters = [
        ['value' => $activeCall['minutesSinceCall'], 'label' => 'min sinds je oproep'],
        ['value' => "±\u{00A0}" . $activeCall['expectedArrival'], 'label' => 'verwachte aankomst'],
    ];
    $canReportBreakdown = false;
}

if ($callPhase === 'bezig') {
    $activeCall['minutesSinceCall'] = 21;
    $counters = [
        ['value' => $activeCall['arrivedAt'], 'label' => 'aangekomen om'],
        ['value' => $activeCall['minutesSinceCall'], 'label' => 'min sinds je oproep'],
    ];
    $canReportBreakdown = false;
}

if ($dashboardState === 'annuleren-te-laat') {
    $notice = ['type' => 'info', 'text' => 'Annuleren lukte niet: ' . $activeCall['helperFirstName'] . ' nam je oproep net aan en is onderweg.'];
    $noticePosition = 'after-counters';
}

if ($dashboardState === 'status-veranderd') {
    $notice = ['type' => 'success', 'text' => 'Nieuwe status: ' . $activeCall['helperFirstName'] . ' heeft je oproep aangenomen.'];
    $noticePosition = 'after-counters';
}

// Afgesloten oproep: titel, uitleg en tellers verschillen tussen opgelost en garage
$closedCall = null;

if ($dashboardState === 'opgelost') {
    $closedCall = [
        'status' => 'Opgelost',
        'badge' => 'opgelost',
        'title' => 'Je kunt weer verder',
        'text' => $activeCall['helperFirstName'] . ' heeft je batterij opgeladen om 15:05. Deze oproep telt als ' . $activeCall['callNumber'] . ' van ' . $subscription['callsIncluded'] . ' in deze periode.',
        'nextStep' => 'Is er toch nog een probleem? Meld dan opnieuw pech of bel Roadly.',
    ];
    $counters = [
        ['value' => '1/3', 'label' => 'oproepen over in deze periode'],
        ['value' => '33 min', 'label' => 'van oproep tot oplossing'],
    ];
}

if ($dashboardState === 'garage') {
    $closedCall = [
        'status' => 'Doorverwezen naar garage',
        'badge' => 'garage',
        'title' => 'Je auto gaat naar een garage',
        'text' => $activeCall['helperFirstName'] . ' kon de auto niet ter plaatse herstellen: startmotor defect. De auto gaat naar de Opel-dealer in 9000 Gent. Deze oproep telt als ' . $activeCall['callNumber'] . ' van ' . $subscription['callsIncluded'] . '.',
        'nextStep' => 'De garage neemt contact met je op over de herstelling. De garage stuurt je daarvoor zelf een factuur, los van Roadly.',
    ];
    $counters = [
        ['value' => '1/3', 'label' => 'oproepen over'],
        ['value' => '15:20', 'label' => 'afgesloten om'],
    ];
}

// Klant met 2 voertuigen: per voertuig het abonnement en eventueel een lopende oproep
$vehicleCards = [];

if ($dashboardState === 'twee-voertuigen') {
    $vehicleCards = [
        ['licensePlate' => '1-ABC-234', 'type' => 'Personenwagen', 'subscriptionText' => 'Abonnement tot 13/03/2027 · 2 van 3 oproepen over', 'call' => null],
        ['licensePlate' => '2-XYZ-481', 'type' => 'Bestelwagen', 'subscriptionText' => 'Abonnement tot 09/09/2027 · 3 van 3 oproepen over', 'call' => null],
    ];
}

if ($dashboardState === 'twee-oproepen') {
    $vehicleCards = [
        ['licensePlate' => '1-ABC-234', 'type' => 'Personenwagen', 'subscriptionText' => 'Abonnement tot 13/03/2027 · 2 van 3 oproepen over', 'call' => [
            'phase' => 'onderweg',
            'text' => $activeCall['helperFirstName'] . ' nam je oproep om ' . $activeCall['acceptedAt'] . ' aan en is onderweg. Verwachte aankomst ±' . "\u{00A0}" . $activeCall['expectedArrival'] . '.',
        ]],
        ['licensePlate' => '2-XYZ-481', 'type' => 'Bestelwagen', 'subscriptionText' => 'Abonnement tot 09/09/2027 · 3 van 3 oproepen over', 'call' => [
            'phase' => 'wachten',
            'text' => 'We zoeken een pechverhelper in je buurt. Je ziet hier meteen wanneer iemand je oproep aanneemt.',
        ]],
    ];
    // Voor elk voertuig loopt al een oproep, dus een nieuwe oproep kan niet
    $canReportBreakdown = false;
}

$hasTwoVehicles = $vehicleCards !== [];
$showSafetyTips = $callPhase !== 'geen' || $dashboardState === 'twee-oproepen';
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="klant-dashboard<?php if (!$showOverview && $callPhase === 'geen') echo ' klant-dashboard--single'; ?>">
            <div class="klant-dashboard__main">
                <?php if ($notice !== null && $noticePosition === 'top'): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <!-- De betaalpagina voor een openstaande factuur komt later -->
                    <a class="button button--secondary form__button" href="abonnement.php">Factuur betalen</a>
                <?php endif; ?>

                <?php if ($callPhase === 'geen'): ?>
                    <h1>Dag <?php echo htmlspecialchars($customer['firstName'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php elseif ($callPhase === 'afgesloten'): ?>
                    <span class="badge badge--<?php echo htmlspecialchars($closedCall['badge'], ENT_QUOTES, 'UTF-8'); ?> klant-dashboard__status"><?php echo htmlspecialchars($closedCall['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <h1><?php echo htmlspecialchars($closedCall['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><?php echo htmlspecialchars($closedCall['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <h2 class="klant-dashboard__subtitle">Wat nu?</h2>
                    <p><?php echo htmlspecialchars($closedCall['nextStep'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php else: ?>
                    <h1 class="visually-hidden">Je oproep</h1>
                    <span class="badge badge--<?php echo htmlspecialchars($callStatuses[$callPhase]['badge'], ENT_QUOTES, 'UTF-8'); ?> klant-dashboard__status"><?php echo htmlspecialchars($callStatuses[$callPhase]['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-title'): ?>
                    <!-- Een waarschuwing krijgt role="alert", info en succes krijgen role="status" -->
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo htmlspecialchars($notice['type'] === 'warning' ? 'alert' : 'status', ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($dashboardState === 'abonnement-gestopt'): ?>
                    <!-- Later start dit een nieuwe registratie voor dezelfde klant -->
                    <a class="button button--primary form__button" href="registratie-abonnement.php">Nieuw abonnement nemen</a>
                <?php endif; ?>

                <?php if ($showRenewButton): ?>
                    <!-- Later verlengt een klasse het abonnement: de nieuwe periode sluit aan op de oude (PRD K4.2) -->
                    <a class="button button--primary form__button" href="abonnement.php">Verlengen</a>
                <?php endif; ?>

                <?php if ($hasTwoVehicles): ?>
                    <section class="klant-dashboard__section" aria-labelledby="vehicles-title">
                        <h2 id="vehicles-title" class="klant-dashboard__subtitle">Je voertuigen</h2>
                        <?php foreach ($vehicleCards as $index => $vehicleCard): ?>
                            <?php
                            $vehicleCall = $vehicleCard['call'];
                            $vehicleCanCancel = $vehicleCall !== null && in_array($vehicleCall['phase'], ['wachten', 'toegewezen']);
                            $vehicleHelperIsComing = $vehicleCall !== null && in_array($vehicleCall['phase'], ['onderweg', 'bezig']);
                            ?>
                            <article class="card" aria-labelledby="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="card__header">
                                    <h3 class="card__title" id="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($vehicleCard['licensePlate'] . ' · ' . $vehicleCard['type'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if ($vehicleCall !== null): ?>
                                        <span class="badge badge--<?php echo htmlspecialchars($callStatuses[$vehicleCall['phase']]['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($callStatuses[$vehicleCall['phase']]['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="card__text"><?php echo htmlspecialchars($vehicleCard['subscriptionText'], ENT_QUOTES, 'UTF-8'); ?></p>

                                <?php if ($vehicleCall !== null): ?>
                                    <p class="card__body"><?php echo htmlspecialchars($vehicleCall['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>

                                <?php if ($vehicleHelperIsComing): ?>
                                    <div class="map map--low" role="img" aria-label="Kaart met jouw locatie en die van <?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <p class="map__text">Hier komt de kaart</p>
                                    </div>
                                    <a class="button button--secondary" href="tel:<?php echo htmlspecialchars($activeCall['helperPhoneLink'], ENT_QUOTES, 'UTF-8'); ?>">Bel <?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php elseif ($vehicleCanCancel): ?>
                                    <!-- Verwerkt nog niets: later toont de klasse eerst de dialoog K07b voor dit voertuig -->
                                    <form action="dashboard.php" method="post">
                                        <input type="hidden" name="license_plate" value="<?php echo htmlspecialchars($vehicleCard['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="button button--danger form__button" type="submit" name="action" value="cancel-request">Oproep voor <?php echo htmlspecialchars($vehicleCard['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> annuleren</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php else: ?>
                    <div class="klant-dashboard__counters">
                        <?php foreach ($counters as $counter): ?>
                            <div class="counter-tile">
                                <p class="counter-tile__value"><?php echo htmlspecialchars($counter['value'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="counter-tile__label"><?php echo htmlspecialchars($counter['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-counters'): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($callPhase === 'wachten'): ?>
                    <p>We zoeken een pechverhelper in je buurt. Je ziet hier meteen wanneer iemand je oproep aanneemt. Blijf achter de vangrail met je fluohesje aan.</p>
                <?php elseif ($callPhase === 'toegewezen'): ?>
                    <p>We hebben je oproep doorgegeven aan een pechverhelper in je buurt. Zodra hij aanneemt, zie je hier zijn naam en wanneer hij aankomt.</p>
                <?php elseif ($callPhase === 'onderweg'): ?>
                    <p><?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?> nam je oproep om <?php echo htmlspecialchars($activeCall['acceptedAt'], ENT_QUOTES, 'UTF-8'); ?> aan en is onderweg. Hij belt je als hij in de buurt is. <?php echo htmlspecialchars($activeCall['location'], ENT_QUOTES, 'UTF-8'); ?>.</p>
                <?php elseif ($callPhase === 'bezig'): ?>
                    <p><?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?> is bij je en werkt aan je auto.</p>
                <?php endif; ?>

                <?php if ($helperIsComing): ?>
                    <!-- Later komt hier de echte kaart met beide locaties (PRD K3.2) -->
                    <div class="map map--low" role="img" aria-label="Kaart met jouw locatie en die van <?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="map__text">Hier komt de kaart</p>
                    </div>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-text'): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($canCancel): ?>
                    <!-- Verwerkt nog niets: later toont de klasse eerst de dialoog K07b -->
                    <form action="dashboard.php" method="post">
                        <button class="button button--danger form__button" type="submit" name="action" value="cancel-request" aria-describedby="cancel-note">Oproep annuleren</button>
                    </form>
                    <p class="note note--primary" id="cancel-note">Kan zolang niemand je oproep heeft aangenomen. Een geannuleerde oproep telt niet mee.</p>
                <?php elseif ($helperIsComing): ?>
                    <a class="button button--secondary form__button" href="tel:<?php echo htmlspecialchars($activeCall['helperPhoneLink'], ENT_QUOTES, 'UTF-8'); ?>">Bel <?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?></a>
                    <button class="button button--secondary form__button" type="button" disabled aria-describedby="cancel-note">Oproep annuleren</button>
                    <p class="note note--primary" id="cancel-note">Annuleren kan niet meer: <?php echo htmlspecialchars($activeCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?> heeft je oproep aangenomen.</p>
                <?php endif; ?>

                <?php if ($canReportBreakdown): ?>
                    <a class="emergency-button" href="pech-melden.php" aria-describedby="emergency-note">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                <?php else: ?>
                    <!-- Een link kan niet disabled zijn: zonder href en met aria-disabled werkt hij niet meer -->
                    <a class="emergency-button" role="link" aria-disabled="true" aria-describedby="emergency-note">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-disabled.svg" alt="" width="24" height="24">
                        Pech melden
                    </a>
                <?php endif; ?>

                <?php if ($canCancel || $helperIsComing): ?>
                    <p class="note note--primary" id="emergency-note">1 oproep tegelijk per voertuig. Die van <?php echo htmlspecialchars($activeCall['reportedAt'], ENT_QUOTES, 'UTF-8'); ?> loopt nog.</p>
                <?php elseif ($dashboardState === 'betaling-te-laat'): ?>
                    <p class="note note--primary" id="emergency-note">Kan pas weer als je factuur betaald is.</p>
                <?php elseif ($dashboardState === 'twee-oproepen'): ?>
                    <p class="note note--primary" id="emergency-note">Voor allebei je voertuigen loopt al een oproep.</p>
                <?php elseif ($dashboardState === 'twee-voertuigen'): ?>
                    <p class="note note--primary" id="emergency-note">Daarna kies je het voertuig en vragen we waar je staat.</p>
                <?php elseif ($callPhase === 'geen' && $showOverview): ?>
                    <p class="note note--primary" id="emergency-note">Daarna vragen we waar je staat en wat er gebeurd is.</p>
                <?php endif; ?>

                <?php if ($dashboardState === 'betaling-te-laat'): ?>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je abonnement verlengt op <?php echo htmlspecialchars($subscription['renewalDate'], ENT_QUOTES, 'UTF-8'); ?>. Je krijgt dan een nieuwe factuur van <?php echo htmlspecialchars($subscription['invoiceAmount'], ENT_QUOTES, 'UTF-8'); ?>. Niet verlengen? Zet het uit bij Abonnement.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($showSafetyTips): ?>
                <div class="klant-dashboard__aside">
                    <section class="card card--subtle card--panel" aria-labelledby="safety-title">
                        <h2 id="safety-title">Veilig wachten</h2>
                        <ul class="klant-dashboard__tips">
                            <?php foreach ($safetyTips as $tip): ?>
                                <li class="card__body"><?php echo htmlspecialchars($tip, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je abonnement <?php echo htmlspecialchars($subscription['plan'], ENT_QUOTES, 'UTF-8'); ?> verlengt op <?php echo htmlspecialchars($subscription['renewalDate'], ENT_QUOTES, 'UTF-8'); ?>.</p>
                    </div>
                </div>
            <?php elseif ($showOverview): ?>
                <div class="klant-dashboard__aside">
                    <?php if (!$hasTwoVehicles): ?>
                        <!-- Bij 2 voertuigen staat het abonnement al in elk voertuigblok -->
                        <section class="klant-dashboard__section" aria-labelledby="subscription-title">
                            <h2 id="subscription-title">Je abonnement</h2>
                            <div class="card">
                                <div class="card__header">
                                    <p class="card__title"><?php echo htmlspecialchars($subscription['plan'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <span class="badge badge--<?php echo htmlspecialchars($subscription['paymentBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['paymentStatus'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <p class="card__text"><?php echo htmlspecialchars($subscription['period'], ENT_QUOTES, 'UTF-8'); ?>. <?php echo htmlspecialchars($subscription['periodText'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </section>
                    <?php endif; ?>

                    <section class="klant-dashboard__section" aria-labelledby="last-call-title">
                        <h2 id="last-call-title">Laatste oproep</h2>
                        <div class="card">
                            <div class="card__header">
                                <p class="card__title"><?php echo htmlspecialchars($lastCall['date'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($lastCall['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <span class="badge badge--<?php echo htmlspecialchars($lastCall['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($lastCall['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <p class="card__text"><?php echo htmlspecialchars($lastCall['location'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </section>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php if ($showCancelDialog): ?>
        <!-- K07b: PHP zet open. "Nee" sluit de dialoog zonder JS dankzij method="dialog". -->
        <dialog class="dialog" open aria-labelledby="cancel-title" aria-describedby="cancel-text">
            <div class="dialog__panel">
                <h2 id="cancel-title">Oproep annuleren?</h2>
                <p id="cancel-text">Er zoekt dan niemand meer een pechverhelper voor je. Een geannuleerde oproep telt niet mee.</p>
                <div class="dialog__actions">
                    <!-- Verwerkt nog niets: later annuleert de klasse de oproep en toont ze K04c -->
                    <form action="dashboard.php" method="post">
                        <button class="button button--danger dialog__button" type="submit" name="action" value="cancel-call">Ja, annuleren</button>
                    </form>
                    <form method="dialog">
                        <button class="button button--secondary dialog__button" type="submit" autofocus>Nee, blijven wachten</button>
                    </form>
                </div>
            </div>
        </dialog>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
