<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Vehicle;
use Roadly\Models\Invoice;
use Roadly\Models\Call;
use Roadly\Format;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Zoeken op naam of nummerplaat (?search=…) en filter op betaling (?status=paid, open of overdue)
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}
$statusDisplay = Invoice::getStatusDisplay();
$status = '';
if (isset($_GET['status']) && array_key_exists($_GET['status'], $statusDisplay)) {
    $status = $_GET['status'];
}

// 1 rij = 1 auto met zijn laatste abonnement. Een klant met 2 auto's staat er dus 2 keer in.
// De betaalstatus is de slechtste factuur van die auto (abonnement en extra oproepen).
$allRows = [];
$customerIds = [];
foreach (Vehicle::getAllForAdmin($search) as $vehicle) {
    $subscription = Vehicle::getLastSubscription($vehicle['vehicle_id']);
    $periodEnd = '–';
    $calls = '–';
    if ($subscription) {
        $periodEnd = Format::date($subscription['end_date']);
        $calls = Call::getUsageText($subscription['subscription_id']);
    }
    $paymentStatus = Invoice::getWorstStatus(Invoice::getByVehicleId($vehicle['vehicle_id']));

    $allRows[] = [
        'customerId' => $vehicle['customer_id'],
        'name' => $vehicle['first_name'] . ' ' . $vehicle['last_name'],
        'licensePlate' => $vehicle['license_plate'],
        'email' => $vehicle['email'],
        'periodEnd' => $periodEnd,
        'calls' => $calls,
        'paymentStatus' => $paymentStatus,
        'payment' => $statusDisplay[$paymentStatus]['label'],
        'badge' => $statusDisplay[$paymentStatus]['badge'],
    ];
    $customerIds[$vehicle['customer_id']] = true;
}
$totalCustomers = count($customerIds);
$totalSubscriptions = count($allRows);
// "1 klant", maar "2 klanten"
$customersText = $totalCustomers . ' klanten';
if ($totalCustomers === 1) {
    $customersText = '1 klant';
}
$subscriptionsText = $totalSubscriptions . ' abonnementen';
if ($totalSubscriptions === 1) {
    $subscriptionsText = '1 abonnement';
}

// De filter op betaling: de status wordt per auto berekend, dus filteren gebeurt hier en niet in de query
$filteredRows = [];
foreach ($allRows as $row) {
    if ($status === '' || $row['paymentStatus'] === $status) {
        $filteredRows[] = $row;
    }
}

// De links van de filters houden de zoekterm vast
$searchUrl = 'klanten.php?search=' . urlencode($search);
$paymentFilters = [
    ['label' => 'Alle', 'url' => $searchUrl, 'isActive' => $status === ''],
];
foreach ($statusDisplay as $statusCode => $display) {
    $paymentFilters[] = ['label' => $display['label'], 'url' => $searchUrl . '&status=' . $statusCode, 'isActive' => $status === $statusCode];
}

// Paginering: evenveel per pagina als bij de oproepen. De links houden de zoekterm en de filter vast.
$pageSize = Call::getAdminPageSize();
$lastPage = max(1, (int)ceil(count($filteredRows) / $pageSize));
$page = 1;
if (isset($_GET['pagina']) && ctype_digit($_GET['pagina']) && $_GET['pagina'] > 0) {
    $page = min((int)$_GET['pagina'], $lastPage);
}
$customers = array_slice($filteredRows, ($page - 1) * $pageSize, $pageSize);

$pageUrl = $searchUrl . '&status=' . $status . '&pagina=';
$pagination = [
    'from' => ($page - 1) * $pageSize + 1,
    'to' => ($page - 1) * $pageSize + count($customers),
    'total' => count($filteredRows),
    'hasPrevious' => $page > 1,
    'hasNext' => $page < $lastPage,
    'previousUrl' => $pageUrl . ($page - 1),
    'nextUrl' => $pageUrl . ($page + 1),
];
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

        <!-- Enter verstuurt het formulier. De gekozen filter op betaling blijft behouden. -->
        <form action="klanten.php" method="get" role="search">
            <?php if ($status !== ''): ?>
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
            <?php endif; ?>
            <div class="input">
                <label class="input__label" for="search">Zoeken</label>
                <div class="input__box">
                    <input class="input__control" id="search" name="search" maxlength="100" type="search" placeholder="Naam of nummerplaat" autocomplete="off" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
        </form>

        <nav class="admin-filter" aria-label="Betaling">
            <?php foreach ($paymentFilters as $filter): ?>
                <a href="<?php echo htmlspecialchars($filter['url'], ENT_QUOTES, 'UTF-8'); ?>" class="admin-filter__item<?php if ($filter['isActive']) echo ' admin-filter__item--active'; ?>"<?php if ($filter['isActive']) echo ' aria-current="true"'; ?>><?php echo htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
        </nav>

        <p class="note note--small"><?php echo htmlspecialchars($customersText, ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($subscriptionsText, ENT_QUOTES, 'UTF-8'); ?></p>

        <?php if (empty($customers)): ?>
            <div class="empty-state">
                <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                <h2 class="empty-state__title">Geen klanten gevonden</h2>
                <p class="empty-state__text">Er zijn geen klanten die bij je zoekterm of filter passen.</p>
            </div>
            <?php if ($search !== '' || $status !== ''): ?>
                <a href="klanten.php" class="button button--tertiary admin-page__action">Filters wissen</a>
            <?php endif; ?>
        <?php else: ?>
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
                        <!-- De naam is de link; met CSS wordt de hele rij klikbaar -->
                        <?php $detailUrl = 'klant-detail.php?id=' . $customer['customerId']; ?>
                        <tr class="admin-table__row admin-table__row--link">
                            <th class="admin-table__cell admin-table__cell--title" scope="row"><a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="admin-table__link"><?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($customer['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></a></th>
                            <td class="admin-table__cell admin-table__cell--hide-mobile" data-label="Naam"><a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="admin-table__link"><?php echo htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8'); ?></a></td>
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

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
