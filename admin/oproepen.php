<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
$statusFilters = [
    ['label' => 'Alle', 'isActive' => true],
    ['label' => 'Wachten op hulp', 'isActive' => false],
    ['label' => 'Onderweg', 'isActive' => false],
    ['label' => 'Opgelost', 'isActive' => false],
    ['label' => 'Garage', 'isActive' => false],
    ['label' => 'Geannuleerd', 'isActive' => false],
];

// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
$calls = [
    ['date' => '02/12 14:51', 'customer' => 'Jonas Maes', 'licensePlate' => '2-KLM-778', 'region' => '9050', 'helper' => '–', 'status' => 'Wachten op hulp', 'badge' => 'wachten', 'cost' => '–'],
    ['date' => '02/12 14:32', 'customer' => 'Sofie Peeters', 'licensePlate' => '1-ABC-234', 'region' => '9052', 'helper' => 'Kevin Claes', 'status' => 'Onderweg', 'badge' => 'onderweg', 'cost' => '–'],
    ['date' => '01/12 08:10', 'customer' => 'Lotte De Smet', 'licensePlate' => '1-TRV-402', 'region' => '9000', 'helper' => 'Kevin Claes', 'status' => 'Opgelost', 'badge' => 'opgelost', 'cost' => "€\u{00A0}100,00"],
    ['date' => '30/11 17:45', 'customer' => 'Ahmed El Idrissi', 'licensePlate' => '1-HXP-915', 'region' => '9820', 'helper' => 'Ruben Peeters', 'status' => 'Doorverwezen naar garage', 'badge' => 'garage', 'cost' => "€\u{00A0}100,00"],
    ['date' => '29/11 22:03', 'customer' => 'Emma Janssens', 'licensePlate' => '2-BCD-311', 'region' => '9040', 'helper' => '–', 'status' => 'Geannuleerd', 'badge' => 'geannuleerd', 'cost' => "€\u{00A0}0,00"],
    ['date' => '28/11 12:20', 'customer' => 'Thomas Wouters', 'licensePlate' => '1-ZRA-560', 'region' => '9070', 'helper' => 'Ruben Peeters', 'status' => 'Opgelost', 'badge' => 'opgelost', 'cost' => "€\u{00A0}100,00"],
];

// $calls = []; // Haal // weg om de lege staat A03b te zien

$pagination = ['from' => 1, 'to' => 6, 'total' => 279, 'hasPrevious' => false, 'hasNext' => true];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin oproepen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper admin-page">
        <h1>Oproepen</h1>

        <!-- Filters zijn voorlopig alleen visueel -->
        <nav class="admin-filter" aria-label="Status">
            <?php foreach ($statusFilters as $filter): ?>
                <a href="#" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($calls)): ?>
            <div class="empty-state">
                <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                <h2 class="empty-state__title">Geen geannuleerde oproepen</h2>
                <p class="empty-state__text">Er zijn geen geannuleerde oproepen. Kies een andere status.</p>
            </div>
            <a href="#" class="button button--tertiary admin-page__action">Filters wissen</a>
        <?php else: ?>
            <p class="note note--small">Een opgeloste oproep of een oproep naar de garage kost het bedrijf €&nbsp;100. Een geannuleerde oproep kost niets.</p>

            <div class="admin-table">
                <table class="admin-table__table">
                    <thead class="admin-table__head">
                        <tr>
                            <th class="admin-table__heading" scope="col">
                                <a href="#" class="admin-table__sort">
                                    Datum
                                    <img src="../assets/icons/arrows-sort.svg" alt="sorteren" width="16" height="16">
                                </a>
                            </th>
                            <th class="admin-table__heading" scope="col">Klant</th>
                            <th class="admin-table__heading" scope="col">Nummerplaat</th>
                            <th class="admin-table__heading" scope="col">Regio</th>
                            <th class="admin-table__heading admin-table__heading--hide-tablet" scope="col">Pechverhelper</th>
                            <th class="admin-table__heading admin-table__heading--status" scope="col">Status</th>
                            <th class="admin-table__heading admin-table__heading--hide-tablet" scope="col">Kost bedrijf</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table__body">
                        <?php foreach ($calls as $call): ?>
                            <tr class="admin-table__row">
                                <th class="admin-table__cell admin-table__cell--title" scope="row"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></th>
                                <td class="admin-table__cell" data-label="Datum"><?php echo htmlspecialchars($call['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Klant"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Nummerplaat"><?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell" data-label="Regio"><?php echo htmlspecialchars($call['region'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Pechverhelper"><?php echo htmlspecialchars($call['helper'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell" data-label="Status"><span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Kost bedrijf"><?php echo htmlspecialchars($call['cost'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginering is voorlopig alleen visueel -->
            <nav class="admin-pagination" aria-label="Paginering">
                <?php if ($pagination['hasPrevious']): ?>
                    <a href="#" class="button button--secondary">Vorige</a>
                <?php else: ?>
                    <a class="button button--secondary" role="link" aria-disabled="true">Vorige</a>
                <?php endif; ?>

                <p class="admin-pagination__count"><?php echo htmlspecialchars($pagination['from'], ENT_QUOTES, 'UTF-8'); ?>–<?php echo htmlspecialchars($pagination['to'], ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($pagination['total'], ENT_QUOTES, 'UTF-8'); ?></p>

                <?php if ($pagination['hasNext']): ?>
                    <a href="#" class="button button--secondary">Volgende</a>
                <?php else: ?>
                    <a class="button button--secondary" role="link" aria-disabled="true">Volgende</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
