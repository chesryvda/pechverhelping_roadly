<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Filter: ?status=onderweg (een code uit Call::getStatuses()). Geen of een onbekende status = alle oproepen.
$status = '';
if (isset($_GET['status']) && array_key_exists($_GET['status'], Call::getStatuses())) {
    $status = $_GET['status'];
}

// Pagina: ?pagina=2. Geen getal of te groot = de eerste of de laatste pagina.
$page = 1;
if (isset($_GET['pagina']) && ctype_digit($_GET['pagina']) && $_GET['pagina'] > 0) {
    $page = (int)$_GET['pagina'];
}
$totalCalls = Call::countForAdmin($status);
$pageSize = Call::getAdminPageSize();
$lastPage = max(1, (int)ceil($totalCalls / $pageSize));
if ($page > $lastPage) {
    $page = $lastPage;
}

// Toewijzen (AD2): de dialoog openen (&toewijzen=id) en het formulier verwerken.
// Het adres houdt de filter en de pagina vast: na Annuleren of Toewijzen sta je weer op dezelfde lijst.
$assignPage = 'oproepen.php?status=' . $status . '&pagina=' . $page;
include __DIR__ . '/../includes/admin-assign.php';

// De filters bovenaan: "Alle" en één per status. De link houdt de filter vast, de paginering begint opnieuw.
$statusFilters = [
    ['label' => 'Alle', 'url' => 'oproepen.php', 'isActive' => $status === ''],
];
foreach (Call::getStatuses() as $statusCode => $statusLabel) {
    $statusFilters[] = ['label' => $statusLabel, 'url' => 'oproepen.php?status=' . $statusCode, 'isActive' => $status === $statusCode];
}

// De rijen van de tabel. callId is de kolom calls.call_id: het formulier Toewijzen stuurt die mee.
$calls = [];
foreach (Call::getAllForAdmin($status, $page) as $row) {
    $helperName = '–';
    if ($row['helper_first_name'] !== null) {
        $helperName = $row['helper_first_name'] . ' ' . $row['helper_last_name'];
    }

    $cost = Call::getCostForAdmin($row['status']);
    $costText = '–';
    if ($cost !== null) {
        $costText = Format::money($cost);
    }

    $calls[] = [
        'callId' => $row['call_id'],
        'date' => Format::dateTime($row['created_at']),
        'customer' => $row['customer_first_name'] . ' ' . $row['customer_last_name'],
        'licensePlate' => $row['license_plate'],
        'region' => $row['postal_code'] . ' ' . $row['city'],
        'helper' => $helperName,
        'status' => Call::getStatusLabel($row['status']),
        'badge' => $row['status'],
        'cost' => $costText,
    ];
}

// Lege staat A03b: zonder oproepen, of zonder oproepen met deze status
$emptyTitle = 'Nog geen oproepen';
$emptyText = 'Zodra een klant pech meldt, verschijnt de oproep hier.';
if ($status !== '') {
    $emptyTitle = 'Geen oproepen met de status ' . Call::getStatusLabel($status);
    $emptyText = 'Er zijn geen oproepen met deze status. Kies een andere status.';
}

// Paginering: "1–20 van 45". De links houden de filter vast.
$pageUrl = 'oproepen.php?';
if ($status !== '') {
    $pageUrl = 'oproepen.php?status=' . $status . '&';
}
$pagination = [
    'from' => ($page - 1) * $pageSize + 1,
    'to' => ($page - 1) * $pageSize + count($calls),
    'total' => $totalCalls,
    'hasPrevious' => $page > 1,
    'hasNext' => $page < $lastPage,
    'previousUrl' => $pageUrl . 'pagina=' . ($page - 1),
    'nextUrl' => $pageUrl . 'pagina=' . ($page + 1),
];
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

        <?php if ($assignError !== '' && $assignCall === null): ?>
            <!-- Toewijzen lukte niet en de oproep wacht niet meer: de melding staat hier, want de dialoog gaat niet open -->
            <div class="alert alert--error" role="alert">
                <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                <p class="alert__text"><?php echo htmlspecialchars($assignError, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        <?php endif; ?>

        <nav class="admin-filter" aria-label="Status">
            <?php foreach ($statusFilters as $filter): ?>
                <a href="<?php echo htmlspecialchars($filter['url'], ENT_QUOTES, 'UTF-8'); ?>" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($calls)): ?>
            <div class="empty-state">
                <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                <h2 class="empty-state__title"><?php echo htmlspecialchars($emptyTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
                <p class="empty-state__text"><?php echo htmlspecialchars($emptyText, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <?php if ($status !== ''): ?>
                <a href="oproepen.php" class="button button--tertiary admin-page__action">Filters wissen</a>
            <?php endif; ?>
        <?php else: ?>
            <p class="note note--small">Een opgeloste oproep of een oproep naar de garage kost het bedrijf <?php echo htmlspecialchars(Format::money(Price::getCallCost()), ENT_QUOTES, 'UTF-8'); ?>. Een geannuleerde oproep kost niets.</p>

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
                                        <!-- Opent de dialoog Toewijzen voor deze oproep (AD2) -->
                                        <a class="button button--secondary" href="<?php echo htmlspecialchars($assignPage . '&toewijzen=' . $call['callId'], ENT_QUOTES, 'UTF-8'); ?>">Toewijzen</a>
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

            <nav class="admin-pagination" aria-label="Paginering">
                <?php if ($pagination['hasPrevious']): ?>
                    <a href="<?php echo htmlspecialchars($pagination['previousUrl'], ENT_QUOTES, 'UTF-8'); ?>" class="button button--secondary">Vorige</a>
                <?php else: ?>
                    <a class="button button--secondary" role="link" aria-disabled="true">Vorige</a>
                <?php endif; ?>

                <p class="admin-pagination__count"><?php echo htmlspecialchars($pagination['from'], ENT_QUOTES, 'UTF-8'); ?>–<?php echo htmlspecialchars($pagination['to'], ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($pagination['total'], ENT_QUOTES, 'UTF-8'); ?></p>

                <?php if ($pagination['hasNext']): ?>
                    <a href="<?php echo htmlspecialchars($pagination['nextUrl'], ENT_QUOTES, 'UTF-8'); ?>" class="button button--secondary">Volgende</a>
                <?php else: ?>
                    <a class="button button--secondary" role="link" aria-disabled="true">Volgende</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>

    <?php if ($assignCall !== null): ?>
        <?php include __DIR__ . "/../includes/admin-assign-dialog.php"; ?>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
