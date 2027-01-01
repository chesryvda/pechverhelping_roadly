<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;
use Roadly\Models\Call;
use Roadly\Models\Customer;
use Roadly\Models\Invoice;
use Roadly\Models\Subscription;
use Roadly\Models\Vehicle;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

// "Ja, annuleren" in de dialoog K07b (PRD K3.3). Daarna een redirect, zodat herladen niet opnieuw annuleert.
$cancelError = '';
if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer opnieuw.');
        }

        $postedCallId = '';
        if (isset($_POST['call_id'])) {
            $postedCallId = $_POST['call_id'];
        }

        // Alleen een oproep van deze klant: een id van een andere klant geeft false
        $callToCancel = Call::getByIdForCustomer($postedCallId, $customerId);
        if (!$callToCancel) {
            header('Location: fout.php');
            exit;
        }

        // cancel() lukt alleen als de status nog wachten of toegewezen is
        $call = new Call();
        $call->setId($callToCancel['call_id']);
        $cancelResult = 'annuleren-te-laat';
        if ($call->cancel($customerId)) {
            $cancelResult = 'geannuleerd';
        }

        header('Location: dashboard.php?melding=' . $cancelResult . '&call_id=' . urlencode($callToCancel['call_id']));
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        error_log('dashboard.php: ' . $e->getMessage());
        $cancelError = 'Je oproep kon niet worden geannuleerd. Probeer opnieuw of bel Roadly.';
    } catch (Exception $e) {
        $cancelError = $e->getMessage();
    }
}

try {
    $customer = Customer::getById($customerId);
    $vehicles = Vehicle::getByCustomerId($customerId);
    if (!$customer || count($vehicles) === 0) {
        header('Location: fout.php');
        exit;
    }

    // Per voertuig: het lopende abonnement, de oproepen die nog over zijn en de lopende oproep
    $vehicleTypes = Vehicle::getVehicleTypes();
    $callsIncluded = Call::getFreeCallsPerPeriod();
    $vehicleCards = [];
    $activeCalls = [];

    foreach ($vehicles as $vehicle) {
        $vehicleSubscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
        $vehicleCallsLeft = 0;
        $subscriptionText = 'Geen lopend abonnement';
        // Melding voor het einde van het abonnement en de knop Verlengen (KA4)
        $renewal = Subscription::getRenewalNotice($vehicle['vehicle_id']);
        if ($vehicleSubscription) {
            // Na 3 oproepen betaalt de klant een extra oproep: nooit minder dan 0 over
            $vehicleCallsLeft = max(0, $callsIncluded - Call::countUsedBySubscriptionId($vehicleSubscription['subscription_id']));
            $subscriptionText = 'Abonnement tot ' . Format::date($vehicleSubscription['end_date']) . ' · ' . $vehicleCallsLeft . ' van ' . $callsIncluded . ' oproepen over';
        }

        $vehicleActiveCall = Call::getActiveByVehicleId($vehicle['vehicle_id']);
        $vehicleCall = null;
        if ($vehicleActiveCall) {
            $activeCalls[] = $vehicleActiveCall;

            // Zolang niemand aanvaardde, is er geen pechverhelper: dan lege tekst (js/oproep-volgen.js vult ze later in)
            $vehicleHelperFirstName = '';
            $vehicleHelperPhone = '';
            if ($vehicleActiveCall['first_name'] !== null) {
                $vehicleHelperFirstName = $vehicleActiveCall['first_name'];
                $vehicleHelperPhone = $vehicleActiveCall['phone'];
            }

            $vehicleCall = [
                'callId' => $vehicleActiveCall['call_id'],
                'phase' => Call::getPhase($vehicleActiveCall['status']),
                'text' => Call::getStatusText($vehicleActiveCall),
                'isLongWait' => Call::isLongWait($vehicleActiveCall['status'], $vehicleActiveCall['created_at']),
                'helperFirstName' => $vehicleHelperFirstName,
                'helperPhone' => $vehicleHelperPhone,
            ];
        }

        $vehicleCards[] = [
            'vehicleId' => $vehicle['vehicle_id'],
            'renewal' => $renewal,
            'isRenewed' => (bool)Vehicle::getNextSubscription($vehicle['vehicle_id']),
            'licensePlate' => $vehicle['license_plate'],
            'type' => $vehicleTypes[$vehicle['vehicle_type']],
            'subscriptionText' => $subscriptionText,
            'subscription' => $vehicleSubscription,
            'callsLeft' => $vehicleCallsLeft,
            'activeCall' => $vehicleActiveCall,
            'call' => $vehicleCall,
        ];
    }

    $lastClosedCall = Call::getLastClosedByCustomerId($customerId);

    // Openstaande facturen: te laat blokkeert pech melden
    $overdueInvoice = Invoice::getOldestOverdue($customerId);
    $openInvoice = Invoice::getOldestOpen($customerId);

    // "Oproep annuleren" opent de dialoog, alleen voor een oproep van deze klant
    $callToConfirm = false;
    if (isset($_GET['annuleren'])) {
        $callToConfirm = Call::getByIdForCustomer($_GET['annuleren'], $customerId);
    }

    // Melding na het annuleren. De oproep uit de URL zoeken we alleen bij deze klant.
    $cancelMessage = '';
    $cancelledCall = false;
    $cancelledCallsLeft = 0;
    if (isset($_GET['melding']) && isset($_GET['call_id'])) {
        $cancelMessage = $_GET['melding'];
        $cancelledCall = Call::getByIdForCustomer($_GET['call_id'], $customerId);
        if ($cancelledCall) {
            $cancelledCallsLeft = max(0, $callsIncluded - Call::countUsedBySubscriptionId($cancelledCall['subscription_id']));
        }
    }
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('dashboard.php: ' . $e->getMessage());
    header('Location: fout.php');
    exit;
}

// Toestanden (Figma). getDashboardState() berekent er nu deze uit de database:
//   'geen-oproep'      K04  gewoon dashboard
//   'wachten'          K07  nog geen pechverhelper
//   'toegewezen'       een pechverhelper kreeg de oproep voorgesteld en heeft 60 s om te antwoorden
//   'onderweg'         K08  een pechverhelper heeft de oproep aangenomen
//   'bezig'            de pechverhelper is bij de klant (±100 m) en werkt aan de auto
//   'twee-voertuigen'  PRD K3.5: per nummerplaat een eigen blok, niet voor elk voertuig loopt een oproep
//   'twee-oproepen'    voor elk voertuig loopt een oproep
// De andere toestanden hieronder zijn nog niet actief: hun blok staat klaar voor het issue dat ze invult.
$firstCallStatus = null;
if (count($activeCalls) > 0) {
    $firstCallStatus = $activeCalls[0]['status'];
}
$dashboardState = Call::getDashboardState(count($vehicles), count($activeCalls), $firstCallStatus);

$hasTwoVehicles = count($vehicles) == 2;

// Met 1 voertuig tonen de tellers en de tekst het abonnement en de oproep van dat voertuig
$subscription = $vehicleCards[0]['subscription'];
$callsLeft = $vehicleCards[0]['callsLeft'];
$activeCall = false;
if (!$hasTwoVehicles) {
    $activeCall = $vehicleCards[0]['activeCall'];
}

// Geen lopend abonnement en geen lopende oproep: het abonnement is gestopt (K04d)
if (!$hasTwoVehicles && !$subscription && !$activeCall) {
    $dashboardState = 'abonnement-gestopt';
}

$callsCounter = $callsLeft . '/' . $callsIncluded;
$daysLeft = 0;
$daysLeftLabel = 'dagen tot het einde';
$subscriptionPeriod = '';
$periodText = '';
$endDate = '';
$subscriptionEndText = '';

if ($subscription) {
    $daysLeft = Subscription::getDaysLeft($subscription['end_date']);
    $subscriptionPeriod = Format::date($subscription['start_date']) . ' tot ' . Format::date($subscription['end_date']);
    $endDate = Format::date($subscription['end_date']);

    $periodText = 'Verlengt niet automatisch.';
    $subscriptionEndText = 'loopt tot ' . $endDate;
    if ($vehicleCards[0]['isRenewed']) {
        $periodText = $vehicleCards[0]['renewal']['text'];
        $daysLeftLabel = 'dagen tot je nieuwe periode';
    }
}

// Gegevens van de lopende oproep (1 voertuig)
$reportedAt = '';
$callLocation = '';
$callText = '';
$isLongWait = false;
$helperFirstName = '';
$helperPhone = '';

if ($activeCall) {
    $reportedAt = Format::time($activeCall['created_at']);
    $callLocation = Call::getLocationText($activeCall);
    $callText = Call::getStatusText($activeCall);
    $isLongWait = Call::isLongWait($activeCall['status'], $activeCall['created_at']);
    if ($activeCall['first_name'] !== null) {
        $helperFirstName = $activeCall['first_name'];
        $helperPhone = $activeCall['phone'];
    }
}

// Live volgen (KB5): het uur van deze gegevens, voor de melding als vernieuwen niet lukt
$lastUpdate = Format::time(date('Y-m-d H:i:s'));

$safetyTips = [
    'Zet je fluohesje aan voor je uitstapt.',
    'Wacht achter de vangrail, niet in je auto.',
    'Plaats je gevarendriehoek 30 m achter je auto. Op de snelweg 100 m.',
    'In gevaar? Bel 112.',
];

// Welke soort oproep loopt er? 'geen', 'wachten', 'toegewezen', 'onderweg', 'bezig' of 'afgesloten'
$callPhase = 'geen';
if ($activeCall) {
    $callPhase = Call::getPhase($activeCall['status']);
}

// Nog niet actief: de afgesloten oproep tonen meteen na het afsluiten (K09, issue voor afsluiten)
if (in_array($dashboardState, ['opgelost', 'garage'])) {
    $callPhase = 'afgesloten';
}

// Annuleren kan alleen zolang niemand de oproep aanvaard heeft (PRD K3.3)
$canCancel = in_array($callPhase, ['wachten', 'toegewezen']);
$helperIsComing = in_array($callPhase, ['onderweg', 'bezig']);

// Standaard: geen oproep (K04)
$counters = [
    ['value' => $callsCounter, 'label' => 'oproepen over in deze periode'],
    ['value' => $daysLeft, 'label' => $daysLeftLabel],
];
$canReportBreakdown = true;
$showOverview = true;
$notice = null;
$noticePosition = '';
// De dialoog K07b alleen zolang de oproep nog geannuleerd kan worden
$showCancelDialog = $callToConfirm && in_array($callToConfirm['status'], ['wachten', 'toegewezen']);

// K04c: de oproep is geannuleerd en telt niet mee
if ($cancelledCall && $cancelMessage === 'geannuleerd' && $cancelledCall['status'] === 'geannuleerd') {
    $notice = ['type' => 'success', 'text' => 'Je oproep is geannuleerd. Deze oproep telt niet mee: je hebt nog ' . $cancelledCallsLeft . ' van ' . $callsIncluded . ' oproepen.'];
    $noticePosition = 'after-title';
}

if ($dashboardState === 'abonnement-gestopt') {
    $counters = [
        ['value' => '0', 'label' => 'oproepen over'],
        ['value' => $daysLeft, 'label' => $daysLeftLabel],
    ];
    $canReportBreakdown = false;
    $notice = ['type' => 'warning', 'text' => $vehicleCards[0]['renewal']['text']];
    $noticePosition = 'after-title';
}

// Waarschuwing voor het einde van het abonnement (PRD K4.1). Bij 2 voertuigen staat ze in het blok van het voertuig.
// Een lopende oproep en de melding na het annuleren gaan voor.
$showRenewButton = $dashboardState === 'abonnement-gestopt';
if ($dashboardState === 'geen-oproep' && $notice === null && $vehicleCards[0]['renewal']['canRenew']) {
    $notice = ['type' => $vehicleCards[0]['renewal']['type'], 'text' => $vehicleCards[0]['renewal']['text']];
    $noticePosition = 'after-title';
    $showRenewButton = true;
}

// Tijdens een lopende oproep: tellers per fase (gemeld, aangenomen of aangekomen), en geen nieuwe oproep
if ($canCancel || $helperIsComing) {
    $counters = Call::getCallCounters($activeCall);
    $canReportBreakdown = false;
}

// Annuleren lukte niet: een pechverhelper nam de oproep net aan
if ($cancelledCall && $cancelMessage === 'annuleren-te-laat') {
    $lateText = 'Annuleren lukte niet: je oproep is al aangenomen.';
    if ($cancelledCall['first_name'] !== null) {
        $lateText = 'Annuleren lukte niet: ' . $cancelledCall['first_name'] . ' nam je oproep net aan en is onderweg.';
    }
    $notice = ['type' => 'info', 'text' => $lateText];
    $noticePosition = 'after-counters';
}

// Annuleren kon niet verwerkt worden (sessie verlopen of databasefout)
if ($cancelError !== '') {
    $notice = ['type' => 'warning', 'text' => $cancelError];
    $noticePosition = 'after-counters';
}

// Nog niet actief (K09, issue voor afsluiten): titel, uitleg en tellers verschillen tussen opgelost en garage
$closedCall = null;

if ($dashboardState === 'opgelost') {
    $closedCall = [
        'title' => 'Je kunt weer verder',
        'text' => 'Je pech is om ' . Format::time($lastClosedCall['closed_at']) . ' ter plaatse opgelost: ' . $lastClosedCall['problem'],
        'nextStep' => 'Is er toch nog een probleem? Meld dan opnieuw pech of bel Roadly.',
    ];
    $counters = [
        ['value' => $callsCounter, 'label' => 'oproepen over in deze periode'],
        ['value' => Format::time($lastClosedCall['closed_at']), 'label' => 'afgesloten om'],
    ];
}

if ($dashboardState === 'garage') {
    $closedCall = [
        'title' => 'Je auto gaat naar een garage',
        'text' => 'De auto kon niet ter plaatse hersteld worden: ' . $lastClosedCall['problem'] . ' De auto gaat naar ' . $lastClosedCall['garage'] . '.',
        'nextStep' => 'De garage neemt contact met je op over de herstelling. De garage stuurt je daarvoor zelf een factuur, los van Roadly.',
    ];
    $counters = [
        ['value' => $callsCounter, 'label' => 'oproepen over'],
        ['value' => Format::time($lastClosedCall['closed_at']), 'label' => 'afgesloten om'],
    ];
}

// Voor elk voertuig loopt al een oproep, dus een nieuwe oproep kan niet
if ($dashboardState === 'twee-oproepen') {
    $canReportBreakdown = false;
}

// Betaalmelding (PRD Facturen en betaling), los van de andere meldingen.
// Met 1 voertuig en een lopende oproep niet boven de oproep: die wordt gewoon afgewerkt.
$paymentNotice = null;
$hasRunningCall = !$hasTwoVehicles && $activeCall;
if ($overdueInvoice) {
    $canReportBreakdown = false;
    if (!$hasRunningCall) {
        $amount = Format::money(Price::withVat($overdueInvoice['amount']));
        $paymentNotice = ['type' => 'warning', 'invoiceId' => $overdueInvoice['invoice_id'], 'text' => 'Je factuur van ' . $amount . ' is niet op tijd betaald. Betaal ze eerst, daarna kun je weer pech melden.'];
    }
} elseif ($openInvoice && !$hasRunningCall) {
    $amount = Format::money(Price::withVat($openInvoice['amount']));
    $dueDate = Format::date(Invoice::getDueDate($openInvoice['invoice_date']));
    $paymentNotice = ['type' => 'info', 'invoiceId' => $openInvoice['invoice_id'], 'text' => 'Je factuur van ' . $amount . ' staat nog open. Betaal ze ten laatste op ' . $dueDate . '.'];
}

// Veilig wachten tonen zodra er voor een voertuig een oproep loopt
$showSafetyTips = $callPhase !== 'geen' || count($activeCalls) > 0;

// Live volgen (KB5): alleen met een lopende oproep laadt de pagina de kaart en js/oproep-volgen.js
$followCalls = count($activeCalls) > 0;
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
    <?php if ($followCalls): ?>
        <link rel="stylesheet" href="../js/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="klant-dashboard<?php if (!$showOverview && $callPhase === 'geen') echo ' klant-dashboard--single'; ?>">
            <!-- Met 1 voertuig en een lopende oproep: data-call-id en data-status zijn voor js/oproep-volgen.js -->
            <div class="klant-dashboard__main"<?php if (!$hasTwoVehicles && $activeCall): ?> data-call-id="<?php echo htmlspecialchars($activeCall['call_id'], ENT_QUOTES, 'UTF-8'); ?>" data-status="<?php echo htmlspecialchars($activeCall['status'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                <?php if ($callPhase === 'geen'): ?>
                    <h1>Dag <?php echo htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php elseif ($callPhase === 'afgesloten'): ?>
                    <span class="badge badge--<?php echo htmlspecialchars($dashboardState, ENT_QUOTES, 'UTF-8'); ?> klant-dashboard__status"><?php echo htmlspecialchars(Call::getStatusLabel($dashboardState), ENT_QUOTES, 'UTF-8'); ?></span>
                    <h1><?php echo htmlspecialchars($closedCall['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><?php echo htmlspecialchars($closedCall['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <h2 class="klant-dashboard__subtitle">Wat nu?</h2>
                    <p><?php echo htmlspecialchars($closedCall['nextStep'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php else: ?>
                    <h1 class="visually-hidden">Je oproep</h1>
                    <span class="badge badge--<?php echo htmlspecialchars($callPhase, ENT_QUOTES, 'UTF-8'); ?> klant-dashboard__status js-call-badge"><?php echo htmlspecialchars(Call::getStatusLabel($callPhase), ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>

                <?php if ($paymentNotice !== null): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($paymentNotice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo htmlspecialchars($paymentNotice['type'] === 'warning' ? 'alert' : 'status', ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($paymentNotice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($paymentNotice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <a class="button button--secondary form__button" href="betalen.php?factuur=<?php echo htmlspecialchars($paymentNotice['invoiceId'], ENT_QUOTES, 'UTF-8'); ?>">Factuur betalen</a>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-title'): ?>
                    <!-- Een waarschuwing krijgt role="alert", info en succes krijgen role="status" -->
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo htmlspecialchars($notice['type'] === 'warning' ? 'alert' : 'status', ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($showRenewButton): ?>
                    <!-- "Pech melden" blijft de opvallendste knop, behalve als het abonnement verlopen is -->
                    <a class="button <?php echo $dashboardState === 'abonnement-gestopt' ? 'button--primary' : 'button--secondary'; ?> form__button" href="verlengen.php?vehicle_id=<?php echo htmlspecialchars($vehicleCards[0]['vehicleId'], ENT_QUOTES, 'UTF-8'); ?>">Abonnement verlengen</a>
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
                            <!-- Met een lopende oproep: data-call-id en data-status zijn voor js/oproep-volgen.js -->
                            <article class="card" aria-labelledby="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($vehicleCall !== null): ?> data-call-id="<?php echo htmlspecialchars($vehicleCall['callId'], ENT_QUOTES, 'UTF-8'); ?>" data-status="<?php echo htmlspecialchars($vehicleCall['phase'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                                <div class="card__header">
                                    <h3 class="card__title" id="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($vehicleCard['licensePlate'] . ' · ' . $vehicleCard['type'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if ($vehicleCall !== null): ?>
                                        <span class="badge badge--<?php echo htmlspecialchars($vehicleCall['phase'], ENT_QUOTES, 'UTF-8'); ?> js-call-badge"><?php echo htmlspecialchars(Call::getStatusLabel($vehicleCall['phase']), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="card__text"><?php echo htmlspecialchars($vehicleCard['subscriptionText'], ENT_QUOTES, 'UTF-8'); ?></p>

                                <?php if ($vehicleCall === null && $vehicleCard['renewal']['canRenew']): ?>
                                    <div class="alert alert--<?php echo htmlspecialchars($vehicleCard['renewal']['type'], ENT_QUOTES, 'UTF-8'); ?>" role="status">
                                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($vehicleCard['renewal']['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                                        <p class="alert__text"><?php echo htmlspecialchars($vehicleCard['renewal']['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                    <a class="button button--secondary" href="verlengen.php?vehicle_id=<?php echo htmlspecialchars($vehicleCard['vehicleId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($vehicleCard['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> verlengen</a>
                                <?php endif; ?>

                                <?php if ($vehicleCall !== null): ?>
                                    <p class="card__body js-call-text"><?php echo htmlspecialchars($vehicleCall['text'], ENT_QUOTES, 'UTF-8'); ?></p>

                                    <!-- Live volgen: js/oproep-volgen.js toont de blokken die bij de status horen -->
                                    <div class="alert alert--success js-new-status" role="status" hidden>
                                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                                        <p class="alert__text"></p>
                                    </div>
                                    <div class="alert alert--warning js-long-wait" role="alert"<?php if (!$vehicleCall['isLongWait']) echo ' hidden'; ?>>
                                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                                        <p class="alert__text">Er is nog geen pechverhelper vrij in je buurt. We blijven zoeken. Sta je op een gevaarlijke plek? Bel Roadly of 112.</p>
                                    </div>

                                    <p class="card__body js-arrival-block" hidden>Verwachte aankomst: <strong class="js-arrival">volgt</strong></p>
                                    <div class="map map--low js-helper-block js-call-map" role="img" aria-label="Kaart met jouw locatie en die van <?php echo htmlspecialchars($vehicleCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?>"<?php if (!$vehicleHelperIsComing) echo ' hidden'; ?>>
                                        <p class="map__text">Kaart laden…</p>
                                    </div>
                                    <a class="button button--secondary js-helper-block js-helper-call" href="tel:<?php echo htmlspecialchars($vehicleCall['helperPhone'], ENT_QUOTES, 'UTF-8'); ?>"<?php if (!$vehicleHelperIsComing) echo ' hidden'; ?>>Bel <span class="js-helper-name"><?php echo htmlspecialchars($vehicleCall['helperFirstName'], ENT_QUOTES, 'UTF-8'); ?></span></a>

                                    <!-- GET: opent alleen de dialoog K07b voor dit voertuig, annuleert nog niets -->
                                    <form class="js-cancel-block" action="dashboard.php" method="get"<?php if (!$vehicleCanCancel) echo ' hidden'; ?>>
                                        <input type="hidden" name="annuleren" value="<?php echo htmlspecialchars($vehicleCall['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="button button--danger form__button" type="submit">Oproep voor <?php echo htmlspecialchars($vehicleCard['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> annuleren</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php else: ?>
                    <div class="klant-dashboard__counters">
                        <?php foreach ($counters as $counter): ?>
                            <div class="counter-tile js-counter">
                                <p class="counter-tile__value"><?php echo htmlspecialchars($counter['value'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="counter-tile__label"><?php echo htmlspecialchars($counter['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($followCalls): ?>
                    <!-- js/oproep-volgen.js toont dit als de status niet vernieuwd kan worden -->
                    <div class="alert alert--warning" id="refresh-error" role="alert" hidden>
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text">We kunnen je status nu niet vernieuwen. Laatste update om <span id="last-update"><?php echo htmlspecialchars($lastUpdate, ENT_QUOTES, 'UTF-8'); ?></span>. Twijfel je? Bel Roadly.</p>
                    </div>
                <?php endif; ?>

                <?php if (!$hasTwoVehicles && $activeCall): ?>
                    <div class="alert alert--success js-new-status" role="status" hidden>
                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                        <p class="alert__text"></p>
                    </div>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-counters'): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!$hasTwoVehicles && $activeCall): ?>
                    <!-- De zin komt uit Call::getStatusText(). js/oproep-volgen.js toont het stuk dat bij de status hoort (data-phase-extra). -->
                    <p>
                        <span class="js-call-text"><?php echo htmlspecialchars($callText, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span data-phase-extra="wachten"<?php if ($callPhase !== 'wachten') echo ' hidden'; ?>>Blijf achter de vangrail met je fluohesje aan.</span>
                        <span data-phase-extra="toegewezen"<?php if ($callPhase !== 'toegewezen') echo ' hidden'; ?>>Zodra hij aanneemt, zie je hier zijn naam en wanneer hij aankomt.</span>
                        <span data-phase-extra="onderweg"<?php if ($callPhase !== 'onderweg') echo ' hidden'; ?>>Hij belt je als hij in de buurt is. <?php echo htmlspecialchars($callLocation, ENT_QUOTES, 'UTF-8'); ?>.</span>
                    </p>

                    <p class="js-arrival-block" hidden>Verwachte aankomst: <strong class="js-arrival">volgt</strong></p>
                    <div class="map map--low js-helper-block js-call-map" role="img" aria-label="Kaart met jouw locatie en die van <?php echo htmlspecialchars($helperFirstName, ENT_QUOTES, 'UTF-8'); ?>"<?php if (!$helperIsComing) echo ' hidden'; ?>>
                        <p class="map__text">Kaart laden…</p>
                    </div>

                    <div class="alert alert--warning js-long-wait" role="alert"<?php if (!$isLongWait) echo ' hidden'; ?>>
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text">Er is nog geen pechverhelper vrij in je buurt. We blijven zoeken. Sta je op een gevaarlijke plek? Bel Roadly of 112.</p>
                    </div>
                <?php endif; ?>

                <?php if ($notice !== null && $noticePosition === 'after-text'): ?>
                    <div class="alert alert--<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!$hasTwoVehicles && $activeCall): ?>
                    <!-- Wachten of toegewezen: annuleren kan. GET opent alleen de dialoog K07b, annuleert nog niets. -->
                    <form class="js-cancel-block" action="dashboard.php" method="get"<?php if (!$canCancel) echo ' hidden'; ?>>
                        <input type="hidden" name="annuleren" value="<?php echo htmlspecialchars($activeCall['call_id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--danger form__button" type="submit" aria-describedby="cancel-note">Oproep annuleren</button>
                    </form>
                    <p class="note note--primary js-cancel-block" id="cancel-note"<?php if (!$canCancel) echo ' hidden'; ?>>Kan zolang niemand je oproep heeft aangenomen. Een geannuleerde oproep telt niet mee.</p>

                    <!-- Onderweg of bezig: bellen kan, annuleren niet meer -->
                    <a class="button button--secondary form__button js-helper-block js-helper-call" href="tel:<?php echo htmlspecialchars($helperPhone, ENT_QUOTES, 'UTF-8'); ?>"<?php if (!$helperIsComing) echo ' hidden'; ?>>Bel <span class="js-helper-name"><?php echo htmlspecialchars($helperFirstName, ENT_QUOTES, 'UTF-8'); ?></span></a>
                    <button class="button button--secondary form__button js-helper-block" type="button" disabled aria-describedby="cancel-closed-note"<?php if (!$helperIsComing) echo ' hidden'; ?>>Oproep annuleren</button>
                    <p class="note note--primary js-helper-block" id="cancel-closed-note"<?php if (!$helperIsComing) echo ' hidden'; ?>>Annuleren kan niet meer: <span class="js-helper-name"><?php echo htmlspecialchars($helperFirstName, ENT_QUOTES, 'UTF-8'); ?></span> heeft je oproep aangenomen.</p>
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
                    <p class="note note--primary" id="emergency-note">1 oproep tegelijk per voertuig. Die van <?php echo htmlspecialchars($reportedAt, ENT_QUOTES, 'UTF-8'); ?> loopt nog.</p>
                <?php elseif ($overdueInvoice): ?>
                    <p class="note note--primary" id="emergency-note">Kan pas weer als je factuur betaald is.</p>
                <?php elseif ($dashboardState === 'twee-oproepen'): ?>
                    <p class="note note--primary" id="emergency-note">Voor allebei je voertuigen loopt al een oproep.</p>
                <?php elseif ($dashboardState === 'twee-voertuigen'): ?>
                    <p class="note note--primary" id="emergency-note">Daarna kies je het voertuig en vragen we waar je staat.</p>
                <?php elseif ($callPhase === 'geen' && $showOverview): ?>
                    <p class="note note--primary" id="emergency-note">Daarna vragen we waar je staat en wat er gebeurd is.</p>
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

                    <?php if (!$hasTwoVehicles && $subscription): ?>
                        <div class="alert alert--info" role="status">
                            <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                            <p class="alert__text">Je abonnement Roadly Basis <?php echo htmlspecialchars($subscriptionEndText, ENT_QUOTES, 'UTF-8'); ?>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($showOverview): ?>
                <div class="klant-dashboard__aside">
                    <?php if (!$hasTwoVehicles && $subscription): ?>
                        <!-- Bij 2 voertuigen staat het abonnement al in elk voertuigblok -->
                        <section class="klant-dashboard__section" aria-labelledby="subscription-title">
                            <h2 id="subscription-title">Je abonnement</h2>
                            <div class="card">
                                <div class="card__header">
                                    <p class="card__title">Roadly Basis</p>
                                    <!-- De badge met de betaalstatus komt met KA5 -->
                                </div>
                                <p class="card__text"><?php echo htmlspecialchars($subscriptionPeriod, ENT_QUOTES, 'UTF-8'); ?>. <?php echo htmlspecialchars($periodText, ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($lastClosedCall): ?>
                        <section class="klant-dashboard__section" aria-labelledby="last-call-title">
                            <h2 id="last-call-title">Laatste oproep</h2>
                            <div class="card">
                                <div class="card__header">
                                    <p class="card__title"><?php echo htmlspecialchars(Format::date($lastClosedCall['created_at']), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(Call::getBreakdownTypeLabel($lastClosedCall['breakdown_type']), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <span class="badge badge--<?php echo htmlspecialchars($lastClosedCall['status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Call::getStatusLabel($lastClosedCall['status']), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <p class="card__text"><?php echo htmlspecialchars(Call::getLocationText($lastClosedCall), ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </section>
                    <?php endif; ?>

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
                    <!-- Annuleert de oproep. De server controleert opnieuw van wie ze is en of het nog kan. -->
                    <form action="dashboard.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($callToConfirm['call_id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--danger dialog__button" type="submit">Ja, annuleren</button>
                    </form>
                    <form method="dialog">
                        <button class="button button--secondary dialog__button" type="submit" autofocus>Nee, blijven wachten</button>
                    </form>
                </div>
            </div>
        </dialog>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <?php if ($followCalls): ?>
        <!-- Live volgen (PRD K3): elke 5 seconden de status en de kaart vernieuwen, zonder te herladen -->
        <script src="../js/leaflet/leaflet.js"></script>
        <script src="../js/kaart.js"></script>
        <script src="../js/oproep-volgen.js"></script>
        <script>startFollowingCalls();</script>
    <?php endif; ?>
</body>
</html>
