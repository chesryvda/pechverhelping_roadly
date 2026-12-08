<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
$statusFilters = [
    ['label' => 'Alle', 'isActive' => true],
    ['label' => 'Wachten op hulp', 'isActive' => false],
    ['label' => 'Toegewezen', 'isActive' => false],
    ['label' => 'Onderweg', 'isActive' => false],
    ['label' => 'Bezig', 'isActive' => false],
    ['label' => 'Opgelost', 'isActive' => false],
    ['label' => 'Garage', 'isActive' => false],
    ['label' => 'Geannuleerd', 'isActive' => false],
];

// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
// callId is de kolom calls.call_id: het formulier Toewijzen stuurt die mee
$calls = [
    ['callId' => 279, 'date' => '02/12 14:55', 'customer' => 'Pieter Goossens', 'licensePlate' => '1-DFG-845', 'region' => '9030', 'helper' => 'Ruben Peeters', 'status' => 'Toegewezen', 'badge' => 'toegewezen', 'cost' => '–'],
    ['callId' => 278, 'date' => '02/12 14:51', 'customer' => 'Jonas Maes', 'licensePlate' => '2-KLM-778', 'region' => '9050', 'helper' => '–', 'status' => 'Wachten op hulp', 'badge' => 'wachten', 'cost' => '–'],
    ['callId' => 277, 'date' => '02/12 14:32', 'customer' => 'Sofie Peeters', 'licensePlate' => '1-ABC-234', 'region' => '9052', 'helper' => 'Kevin Claes', 'status' => 'Onderweg', 'badge' => 'onderweg', 'cost' => '–'],
    ['callId' => 276, 'date' => '02/12 13:40', 'customer' => 'Lien Martens', 'licensePlate' => '1-PQS-207', 'region' => '9800', 'helper' => 'Bram Hermans', 'status' => 'Bezig', 'badge' => 'bezig', 'cost' => '–'],
    ['callId' => 275, 'date' => '01/12 08:10', 'customer' => 'Lotte De Smet', 'licensePlate' => '1-TRV-402', 'region' => '9000', 'helper' => 'Kevin Claes', 'status' => 'Opgelost', 'badge' => 'opgelost', 'cost' => "€\u{00A0}100,00"],
    ['callId' => 274, 'date' => '30/11 17:45', 'customer' => 'Ahmed El Idrissi', 'licensePlate' => '1-HXP-915', 'region' => '9820', 'helper' => 'Ruben Peeters', 'status' => 'Doorverwezen naar garage', 'badge' => 'garage', 'cost' => "€\u{00A0}100,00"],
    ['callId' => 273, 'date' => '29/11 22:03', 'customer' => 'Emma Janssens', 'licensePlate' => '2-BCD-311', 'region' => '9040', 'helper' => '–', 'status' => 'Geannuleerd', 'badge' => 'geannuleerd', 'cost' => "€\u{00A0}0,00"],
    ['callId' => 272, 'date' => '28/11 12:20', 'customer' => 'Thomas Wouters', 'licensePlate' => '1-ZRA-560', 'region' => '9070', 'helper' => 'Ruben Peeters', 'status' => 'Opgelost', 'badge' => 'opgelost', 'cost' => "€\u{00A0}100,00"],
];

// $calls = []; // Haal // weg om de lege staat A03b te zien

$pagination = ['from' => 1, 'to' => 8, 'total' => 279, 'hasPrevious' => false, 'hasNext' => true];

// Nepdata: pechverhelpers die nu een oproep kunnen krijgen (PRD S1): ingeklokt, niet in pauze,
// geen actieve oproep en ze kunnen het voertuigtype vervoeren. helperId is de kolom helpers.helper_id.
$availableHelpers = [
    ['helperId' => 12, 'name' => 'Ines Desmet', 'region' => '9000'],
    ['helperId' => 15, 'name' => 'Wout Verstraete', 'region' => '9050'],
];

// Toestand van de pagina: later bepaalt PHP dit na een klik op Toewijzen
$callsState = 'lijst';
// $callsState = 'toewijzen-dialoog'; // Haal // weg om de dialoog Toewijzen te zien
// $callsState = 'geen-pechverhelper'; // Haal // weg om de dialoog zonder beschikbare pechverhelper te zien

if ($callsState === 'geen-pechverhelper') {
    $availableHelpers = [];
}

// De dialoog toont de eerste oproep die nog op hulp wacht
$assignCall = null;
foreach ($calls as $call) {
    if ($call['badge'] === 'wachten') {
        $assignCall = $call;
        break;
    }
}
$showAssignDialog = $callsState !== 'lijst' && $assignCall !== null;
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
                            <th class="admin-table__heading admin-table__heading--action" scope="col">Actie</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table__body">
                        <?php foreach ($calls as $call): ?>
                            <?php $canAssign = $call['badge'] === 'wachten' && $call['helper'] === '–'; ?>
                            <tr class="admin-table__row">
                                <th class="admin-table__cell admin-table__cell--title" scope="row"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></th>
                                <td class="admin-table__cell" data-label="Datum"><?php echo htmlspecialchars($call['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Klant"><?php echo htmlspecialchars($call['customer'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Nummerplaat"><?php echo htmlspecialchars($call['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell" data-label="Regio"><?php echo htmlspecialchars($call['region'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Pechverhelper"><?php echo htmlspecialchars($call['helper'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="admin-table__cell" data-label="Status"><span class="badge badge--<?php echo htmlspecialchars($call['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td class="admin-table__cell admin-table__cell--hide-tablet" data-label="Kost bedrijf"><?php echo htmlspecialchars($call['cost'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php if ($canAssign): ?>
                                    <td class="admin-table__cell admin-table__cell--action">
                                        <!-- Verwerkt nog niets: later opent PHP hierna de dialoog Toewijzen voor deze oproep -->
                                        <form action="oproepen.php" method="post">
                                            <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($call['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button class="button button--secondary" type="submit" name="action" value="choose-helper">Toewijzen</button>
                                        </form>
                                    </td>
                                <?php else: ?>
                                    <!-- Lege cel: verborgen op mobiel, zodat de kaart geen lege regel krijgt -->
                                    <td class="admin-table__cell admin-table__cell--hide-mobile"></td>
                                <?php endif; ?>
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

    <?php if ($showAssignDialog): ?>
        <!-- PHP zet open. "Annuleren" en "Sluiten" sluiten de dialoog zonder JS dankzij method="dialog". -->
        <dialog class="dialog" open aria-labelledby="assign-title" aria-describedby="assign-text">
            <div class="dialog__panel">
                <h2 id="assign-title">Oproep toewijzen</h2>

                <?php if (!empty($availableHelpers)): ?>
                    <p id="assign-text"><?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> · regio <?php echo htmlspecialchars($assignCall['region'], ENT_QUOTES, 'UTF-8'); ?>. De pechverhelper krijgt de oproep als voorstel en heeft 60 seconden om te antwoorden.</p>

                    <!-- De keuzelijst hoort bij het formulier hieronder via form="assign-form" -->
                    <div class="input">
                        <label class="input__label" for="helper-id">Pechverhelper</label>
                        <div class="input__box input__box--select">
                            <select class="input__control input__control--select" id="helper-id" name="helper_id" form="assign-form" required>
                                <option value="">Kies een pechverhelper</option>
                                <?php foreach ($availableHelpers as $helper): ?>
                                    <option value="<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · regio <?php echo htmlspecialchars($helper['region'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="dialog__actions">
                        <!-- Verwerkt nog niets: later stuurt de klasse het voorstel en krijgt de oproep status Toegewezen -->
                        <form id="assign-form" action="oproepen.php" method="post">
                            <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($assignCall['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button class="button button--primary dialog__button" type="submit" name="action" value="assign-call">Toewijzen</button>
                        </form>
                        <form method="dialog">
                            <button class="button button--secondary dialog__button" type="submit">Annuleren</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p id="assign-text">Er is nu geen pechverhelper beschikbaar voor <?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>. De oproep blijft op Wachten op hulp. Probeer het straks opnieuw.</p>

                    <div class="dialog__actions">
                        <form method="dialog">
                            <button class="button button--secondary dialog__button" type="submit" autofocus>Sluiten</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </dialog>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
