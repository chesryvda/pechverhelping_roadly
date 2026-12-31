<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
include __DIR__ . '/../includes/csrf.php';

// Toewijzen (AD2): de dialoog openen (?toewijzen=id) en het formulier verwerken
$assignPage = 'dashboard.php';
include __DIR__ . '/../includes/admin-assign.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata (AD5): de periode, de cijfers en de oproepen per status. Later vervangen door gegevens uit een klasse.
$periodFilters = [
    ['label' => 'Dit jaar', 'isActive' => true],
    ['label' => 'Deze maand', 'isActive' => false],
    ['label' => 'Alles', 'isActive' => false],
];

$incomeFilters = [
    ['label' => 'Alle inkomsten', 'isActive' => true],
    ['label' => 'Abonnementen', 'isActive' => false],
    ['label' => 'Extra oproepen', 'isActive' => false],
];

// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
$kpis = [
    ['label' => 'Inkomsten', 'value' => "€\u{00A0}31.120", 'caption' => "150 abonnementen €\u{00A0}30.000 + 14 extra oproepen €\u{00A0}1.120"],
    ['label' => 'Kosten', 'value' => "€\u{00A0}25.300", 'caption' => "253 afgehandelde oproepen (opgelost + garage) × €\u{00A0}100"],
    ['label' => 'Winst', 'value' => "€\u{00A0}5.820", 'caption' => 'Inkomsten min kosten'],
    ['label' => 'Per klant', 'value' => '1,7', 'caption' => 'Gemiddeld aantal oproepen: 253 afgehandeld / 150 klanten'],
];

$totalCalls = 279;

$callsPerStatus = [
    ['status' => 'Wachten op hulp', 'badge' => 'wachten', 'count' => 1],
    ['status' => 'Toegewezen', 'badge' => 'toegewezen', 'count' => 1],
    ['status' => 'Onderweg', 'badge' => 'onderweg', 'count' => 1],
    ['status' => 'Bezig', 'badge' => 'bezig', 'count' => 1],
    ['status' => 'Opgelost', 'badge' => 'opgelost', 'count' => 212],
    ['status' => 'Doorverwezen naar garage', 'badge' => 'garage', 'count' => 41],
    ['status' => 'Geannuleerd', 'badge' => 'geannuleerd', 'count' => 22],
];

// De langste balk is de status met de meeste oproepen, zoals in Figma
$highestStatusCount = max(array_column($callsPerStatus, 'count'));

// "Nu actief" (AD1): de lopende oproepen uit de database, de oudste eerst.
// callId is de kolom calls.call_id: het formulier Toewijzen stuurt die mee.
$activeCalls = [];
foreach (Call::getActiveForAdmin() as $row) {
    $helperName = 'nog niemand';
    if ($row['helper_first_name'] !== null) {
        $helperName = $row['helper_first_name'] . ' ' . $row['helper_last_name'];
    }

    $activeCalls[] = [
        'callId' => $row['call_id'],
        'customer' => $row['customer_first_name'] . ' ' . $row['customer_last_name'],
        'licensePlate' => $row['license_plate'],
        'region' => $row['postal_code'],
        'location' => $row['postal_code'] . ' ' . $row['city'],
        'helper' => $helperName,
        'status' => Call::getStatusLabel($row['status']),
        'badge' => $row['status'],
    ];
}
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

        <!-- Filters zijn voorlopig alleen visueel -->
        <nav class="admin-filter admin-filter--divided" aria-label="Periode">
            <?php foreach ($periodFilters as $filter): ?>
                <a href="#" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <nav class="admin-filter" aria-label="Soort inkomsten">
            <?php foreach ($incomeFilters as $filter): ?>
                <a href="#" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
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

                <?php if (empty($activeCalls)): ?>
                    <p class="note note--small">Er lopen nu geen oproepen.</p>
                <?php endif; ?>

                <ul>
                    <?php foreach ($activeCalls as $call): ?>
                        <?php $canAssign = $call['badge'] === 'wachten' && $call['helper'] === 'nog niemand'; ?>
                        <li class="admin-dashboard__active-call">
                            <div class="admin-dashboard__active-text">
                                <p class="admin-dashboard__active-title"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="note note--small"><?php echo htmlspecialchars($call['location'], ENT_QUOTES, 'UTF-8'); ?> · pechverhelper: <?php echo htmlspecialchars($call['helper'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="admin-dashboard__active-side">
                                <span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ($canAssign): ?>
                                    <!-- Opent de dialoog Toewijzen voor deze oproep (AD2) -->
                                    <a class="button button--secondary" href="dashboard.php?toewijzen=<?php echo htmlspecialchars($call['callId'], ENT_QUOTES, 'UTF-8'); ?>">Toewijzen</a>
                                <?php endif; ?>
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
</body>
</html>
