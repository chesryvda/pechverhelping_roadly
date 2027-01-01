<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Models\Report;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De periode uit de link (?periode=jaar, maand of alles). Zonder of met een onbekende periode: dit jaar.
$periods = Report::getPeriods();
$period = 'jaar';
if (isset($_GET['periode']) && array_key_exists($_GET['periode'], $periods)) {
    $period = $_GET['periode'];
}

// Toewijzen (AD2): de dialoog openen (&toewijzen=id) en het formulier verwerken.
// Het adres houdt de periode vast: na Annuleren of Toewijzen blijft dezelfde periode gekozen.
$assignPage = 'dashboard.php?periode=' . $period;
include __DIR__ . '/../includes/admin-assign.php';
$periodFilters = [];
foreach ($periods as $periodCode => $periodLabel) {
    $periodFilters[] = ['label' => $periodLabel, 'url' => 'dashboard.php?periode=' . $periodCode, 'isActive' => $period === $periodCode];
}

// De kerncijfers (PRD §4), excl. btw
$income = Report::getIncome($period);
$incomeTotal = $income['subscription_total'] + $income['extra_call_total'];
$handledCalls = Report::countHandledCalls($period);
$costTotal = $handledCalls * Price::getCallCost();
$customerCount = Report::countCustomersWithSubscription($period);

$subscriptionsText = $income['subscription_count'] . ' abonnementen';
if ($income['subscription_count'] == 1) {
    $subscriptionsText = '1 abonnement';
}
$extraCallsText = $income['extra_call_count'] . ' extra oproepen';
if ($income['extra_call_count'] == 1) {
    $extraCallsText = '1 extra oproep';
}

$kpis = [
    ['label' => 'Inkomsten', 'value' => Format::money($incomeTotal), 'caption' => $subscriptionsText . ' ' . Format::money($income['subscription_total']) . ' + ' . $extraCallsText . ' ' . Format::money($income['extra_call_total'])],
    ['label' => 'Kosten', 'value' => Format::money($costTotal), 'caption' => $handledCalls . ' afgehandelde oproepen (opgelost + garage) × ' . Format::money(Price::getCallCost())],
    ['label' => 'Winst', 'value' => Format::money($incomeTotal - $costTotal), 'caption' => 'Inkomsten min kosten'],
    ['label' => 'Per klant', 'value' => Report::getAverageCallsText($period), 'caption' => 'Gemiddeld aantal oproepen: ' . $handledCalls . ' afgehandeld / ' . $customerCount . ' klanten'],
];

// Oproepen per status in de periode: elke status, ook als er 0 zijn
$statusCounts = Report::countCallsByStatus($period);
$callsPerStatus = [];
$totalCalls = 0;
foreach (Call::getStatuses() as $statusCode => $statusLabel) {
    $count = 0;
    if (isset($statusCounts[$statusCode])) {
        $count = $statusCounts[$statusCode];
    }
    $callsPerStatus[] = ['status' => $statusLabel, 'badge' => $statusCode, 'count' => $count];
    $totalCalls = $totalCalls + $count;
}

// Winst per klant (A-07): de 10 klanten met de laagste winst eerst, zodat de admin ziet wie verlies maakt
$profitCustomers = [];
foreach (Report::getProfitPerCustomer($period, 10) as $row) {
    $profitCustomers[] = [
        'customerId' => $row['customer_id'],
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'profit' => Format::money($row['profit']),
        'details' => Format::money($row['income']) . ' inkomsten · ' . $row['handled_calls'] . ' afgehandelde oproepen',
        'isLoss' => $row['profit'] < 0,
    ];
}

// De langste balk is de status met de meeste oproepen, zoals in Figma
$highestStatusCount = max(1, max(array_column($callsPerStatus, 'count')));

// "Nu actief" (AD1): de lopende oproepen uit de database, de oudste eerst.
// js/admin/nu-actief.js vernieuwt de lijst elke 10 seconden via admin/nu-actief.php (#96).
$activeCalls = Call::getActiveListForAdmin();

// Live vernieuwen: het uur van deze gegevens, voor de melding als vernieuwen niet lukt
$lastUpdate = Format::time(date('Y-m-d H:i:s'));
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin dashboard</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper admin-page">
        <h1>Overzicht</h1>

        <?php if ($assignError !== '' && $assignCall === null): ?>
            <!-- Toewijzen lukte niet en de oproep wacht niet meer: de melding staat hier, want de dialoog gaat niet open -->
            <div class="alert alert--error" role="alert">
                <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                <p class="alert__text"><?php echo htmlspecialchars($assignError, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        <?php endif; ?>

        <nav class="admin-filter" aria-label="Periode">
            <?php foreach ($periodFilters as $filter): ?>
                <a href="<?php echo htmlspecialchars($filter['url'], ENT_QUOTES, 'UTF-8'); ?>" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <p class="note note--small">Bedragen zonder btw.</p>

        <section class="admin-dashboard__kpis" aria-label="Kerncijfers">
            <?php foreach ($kpis as $kpi): ?>
                <article class="counter-tile counter-tile--kpi">
                    <h2 class="counter-tile__title"><?php echo htmlspecialchars($kpi['label'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p class="counter-tile__value"><?php echo htmlspecialchars($kpi['value'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="counter-tile__label"><?php echo htmlspecialchars($kpi['caption'], ENT_QUOTES, 'UTF-8'); ?></p>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="admin-dashboard__panels">
            <section class="card card--panel">
                <h2>Oproepen per status</h2>
                <p class="card__text">Hoeveel oproepen staan waar? <?php echo htmlspecialchars($totalCalls, ENT_QUOTES, 'UTF-8'); ?> in totaal.</p>

                <ul class="admin-dashboard__statuses">
                    <?php foreach ($callsPerStatus as $statusRow): ?>
                        <li class="admin-dashboard__status">
                            <div class="admin-dashboard__status-head">
                                <span class="badge badge--<?php echo htmlspecialchars($statusRow['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusRow['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="admin-dashboard__status-count"><?php echo htmlspecialchars($statusRow['count'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <progress class="admin-dashboard__bar" value="<?php echo htmlspecialchars($statusRow['count'], ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo htmlspecialchars($highestStatusCount, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($statusRow['status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusRow['count'], ENT_QUOTES, 'UTF-8'); ?> oproepen</progress>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="card card--panel">
                <h2>Nu actief</h2>
                <p class="card__text">Oproepen die nog niet afgesloten zijn.</p>

                <!-- js/admin/nu-actief.js toont dit als de lijst niet vernieuwd kan worden -->
                <div class="alert alert--warning" id="refresh-error" role="alert" hidden>
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text">We kunnen de lijst nu niet vernieuwen. Laatste update om <span id="last-update"><?php echo htmlspecialchars($lastUpdate, ENT_QUOTES, 'UTF-8'); ?></span>.</p>
                </div>

                <p class="note note--small" id="no-active-calls"<?php if (!empty($activeCalls)) echo ' hidden'; ?>>Er lopen nu geen oproepen.</p>

                <!-- data-assign-page: de link Toewijzen houdt de periode vast. js/admin/nu-actief.js zet er &toewijzen= en de id van de oproep achter. -->
                <ul id="active-calls" data-assign-page="<?php echo htmlspecialchars($assignPage, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php foreach ($activeCalls as $call): ?>
                        <li class="admin-dashboard__active-call">
                            <div class="admin-dashboard__active-text">
                                <p class="admin-dashboard__active-title js-call-title"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="note note--small js-call-details"><?php echo htmlspecialchars($call['location'], ENT_QUOTES, 'UTF-8'); ?> · pechverhelper: <?php echo htmlspecialchars($call['helper'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="admin-dashboard__active-side">
                                <span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?> js-call-badge"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ($call['canAssign']): ?>
                                    <!-- Opent de dialoog Toewijzen voor deze oproep (AD2) -->
                                    <a class="button button--secondary js-call-assign" href="<?php echo htmlspecialchars($assignPage . '&toewijzen=' . $call['callId'], ENT_QUOTES, 'UTF-8'); ?>">Toewijzen</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- Een lege rij: js/admin/nu-actief.js kopieert ze per oproep en vult ze in met textContent -->
                <template id="active-call-template">
                    <li class="admin-dashboard__active-call">
                        <div class="admin-dashboard__active-text">
                            <p class="admin-dashboard__active-title js-call-title"></p>
                            <p class="note note--small js-call-details"></p>
                        </div>
                        <div class="admin-dashboard__active-side">
                            <span class="badge js-call-badge"></span>
                            <a class="button button--secondary js-call-assign" href="">Toewijzen</a>
                        </div>
                    </li>
                </template>
            </section>

            <!-- Winst per klant (A-07): staat niet in Figma, zelfde opmaak als "Nu actief" -->
            <section class="card card--panel">
                <h2>Winst per klant</h2>
                <p class="card__text">De klanten met de laagste winst eerst. Met Verlies kost de klant Roadly meer dan hij oplevert.</p>

                <?php if (empty($profitCustomers)): ?>
                    <p class="note note--small">Geen klanten met inkomsten of oproepen in deze periode.</p>
                <?php endif; ?>

                <ul>
                    <?php foreach ($profitCustomers as $customer): ?>
                        <li class="admin-dashboard__active-call admin-dashboard__active-call--link">
                            <div class="admin-dashboard__active-text">
                                <p class="admin-dashboard__active-title"><a class="admin-table__link" href="klant-detail.php?id=<?php echo htmlspecialchars($customer['customerId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?></a></p>
                                <p class="note note--small"><?php echo htmlspecialchars($customer['details'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="admin-dashboard__active-side">
                                <?php if ($customer['isLoss']): ?>
                                    <span class="badge badge--te-laat">Verlies</span>
                                <?php endif; ?>
                                <span class="admin-dashboard__status-count"><?php echo htmlspecialchars($customer['profit'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>

        <a href="admin-toevoegen.php" class="button button--tertiary admin-page__action">Admin toevoegen</a>
    </main>

    <?php if ($assignCall !== null): ?>
        <?php include __DIR__ . "/../includes/admin-assign-dialog.php"; ?>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
    <script src="../js/admin/nu-actief.js"></script>
</body>
</html>
