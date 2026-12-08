<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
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
    ['status' => 'Wachten op hulp', 'badge' => 'wachten', 'count' => 3],
    ['status' => 'Onderweg', 'badge' => 'onderweg', 'count' => 5],
    ['status' => 'Opgelost', 'badge' => 'opgelost', 'count' => 212],
    ['status' => 'Doorverwezen naar garage', 'badge' => 'garage', 'count' => 41],
    ['status' => 'Geannuleerd', 'badge' => 'geannuleerd', 'count' => 18],
];

// De langste balk is de status met de meeste oproepen, zoals in Figma
$highestStatusCount = max(array_column($callsPerStatus, 'count'));

$activeCalls = [
    ['customer' => 'Sofie Peeters', 'licensePlate' => '1-ABC-234', 'location' => '9052 Zwijnaarde', 'helper' => 'Kevin Claes', 'status' => 'Onderweg', 'badge' => 'onderweg'],
    ['customer' => 'Jonas Maes', 'licensePlate' => '2-KLM-778', 'location' => '9050 Gentbrugge', 'helper' => 'nog niemand', 'status' => 'Wachten op hulp', 'badge' => 'wachten'],
    ['customer' => 'Lien Martens', 'licensePlate' => '1-PQS-207', 'location' => '9800 Deinze', 'helper' => 'Ruben Peeters', 'status' => 'Onderweg', 'badge' => 'onderweg'],
];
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

                <ul>
                    <?php foreach ($activeCalls as $call): ?>
                        <li class="admin-dashboard__active-call">
                            <div class="admin-dashboard__active-text">
                                <p class="admin-dashboard__active-title"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="note note--small"><?php echo htmlspecialchars($call['location'], ENT_QUOTES, 'UTF-8'); ?> · pechverhelper: <?php echo htmlspecialchars($call['helper'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
