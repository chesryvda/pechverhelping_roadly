<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later vervangen door gegevens uit een klasse. De HTML hieronder blijft dan gelijk.
$paymentFilters = [
    ['label' => 'Alle', 'isActive' => true],
    ['label' => 'Betaald', 'isActive' => false],
    ['label' => 'Openstaand', 'isActive' => false],
    ['label' => 'Te laat', 'isActive' => false],
];

$totalCustomers = 150;
$totalSubscriptions = 182;

// 1 rij = 1 abonnement (1 voertuig). Een klant met 2 voertuigen staat er dus 2 keer in.
// De betaalstatus is die van de facturen van dat abonnement.
$customers = [
    ['name' => 'Sofie Peeters', 'licensePlate' => '1-ABC-234', 'email' => 'sofie.peeters@telenet.be', 'periodEnd' => '13/03/2027', 'calls' => '2 van 3', 'payment' => 'Betaald', 'badge' => 'betaald'],
    ['name' => 'Sofie Peeters', 'licensePlate' => '2-SPX-118', 'email' => 'sofie.peeters@telenet.be', 'periodEnd' => '25/11/2027', 'calls' => '0 van 3', 'payment' => 'Openstaand', 'badge' => 'openstaand'],
    ['name' => 'Jonas Maes', 'licensePlate' => '2-KLM-778', 'email' => 'jonas.maes@gmail.com', 'periodEnd' => '04/09/2027', 'calls' => '1 van 3', 'payment' => 'Openstaand', 'badge' => 'openstaand'],
    ['name' => 'Lotte De Smet', 'licensePlate' => '1-TRV-402', 'email' => 'lotte.desmet@outlook.be', 'periodEnd' => '21/01/2027', 'calls' => '3 + 1 extra', 'payment' => 'Betaald', 'badge' => 'betaald'],
    ['name' => 'Ahmed El Idrissi', 'licensePlate' => '1-HXP-915', 'email' => 'ahmed.elidrissi@proximus.be', 'periodEnd' => '30/06/2027', 'calls' => '1 van 3', 'payment' => 'Te laat', 'badge' => 'te-laat'],
    ['name' => 'Emma Janssens', 'licensePlate' => '2-BCD-311', 'email' => 'emma.janssens@telenet.be', 'periodEnd' => '11/02/2027', 'calls' => '0 van 3', 'payment' => 'Betaald', 'badge' => 'betaald'],
    ['name' => 'Thomas Wouters', 'licensePlate' => '1-ZRA-560', 'email' => 'thomas.wouters@telenet.be', 'periodEnd' => '07/08/2027', 'calls' => '1 van 3', 'payment' => 'Betaald', 'badge' => 'betaald'],
    ['name' => 'Thomas Wouters', 'licensePlate' => '1-WTR-993', 'email' => 'thomas.wouters@telenet.be', 'periodEnd' => '02/05/2027', 'calls' => '1 van 3', 'payment' => 'Betaald', 'badge' => 'betaald'],
];

$pagination = ['from' => 1, 'to' => 8, 'total' => $totalSubscriptions, 'hasPrevious' => false, 'hasNext' => true];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin klanten</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper admin-page">
        <h1>Klanten</h1>

        <!-- Zoeken werkt nog niet: later filtert een klasse de klanten op naam of nummerplaat. Enter verstuurt het formulier. -->
        <form action="klanten.php" method="get" role="search">
            <div class="input">
                <label class="input__label" for="search">Zoeken</label>
                <div class="input__box">
                    <input class="input__control" id="search" name="search" type="search" placeholder="Naam of nummerplaat" autocomplete="off">
                </div>
            </div>
        </form>

        <!-- Filters zijn voorlopig alleen visueel -->
        <nav class="admin-filter" aria-label="Betaling">
            <?php foreach ($paymentFilters as $filter): ?>
                <a href="#" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <p class="note note--small"><?php echo htmlspecialchars($totalCustomers, ENT_QUOTES, 'UTF-8'); ?> klanten · <?php echo htmlspecialchars($totalSubscriptions, ENT_QUOTES, 'UTF-8'); ?> abonnementen</p>

        <div class="admin-table">
            <table class="admin-table__table">
                <thead class="admin-table__head">
                    <tr>
                        <th class="admin-table__heading" scope="col">Naam</th>
                        <th class="admin-table__heading" scope="col">Nummerplaat</th>
                        <th class="admin-table__heading admin-table__heading--hide-tablet" scope="col">E-mail</th>
                        <th class="admin-table__heading" scope="col">Periode tot</th>
                        <th class="admin-table__heading" scope="col">Oproepen</th>
                        <th class="admin-table__heading" scope="col">Betaling</th>
                    </tr>
                </thead>
                <tbody class="admin-table__body">
                    <?php foreach ($customers as $customer): ?>
                        <!-- De naam is de link; met CSS wordt de hele rij klikbaar. Later: klant-detail.php?id=... -->
                        <tr class="admin-table__row admin-table__row--link">
                            <th class="admin-table__cell admin-table__cell--title" scope="row"><a href="klant-detail.php" class="admin-table__link"><?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($customer['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></a></th>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Naam"><a href="klant-detail.php" class="admin-table__link"><?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Nummerplaat"><?php echo htmlspecialchars($customer['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell admin-table__cell--hide-tablet admin-table__cell--break" data-label="E-mail"><?php echo htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Periode tot"><?php echo htmlspecialchars($customer['periodEnd'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Oproepen"><?php echo htmlspecialchars($customer['calls'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="admin-table__cell" data-label="Betaling"><span class="badge badge--<?php echo htmlspecialchars($customer['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($customer['payment'], ENT_QUOTES, 'UTF-8'); ?></span></td>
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
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
