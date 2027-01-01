<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;
use Roadly\Models\Call;
use Roadly\Models\Invoice;
use Roadly\Models\Subscription;
use Roadly\Models\Vehicle;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

try {
    $vehicles = Vehicle::getByCustomerId($customerId);
    if (count($vehicles) === 0) {
        header('Location: fout.php');
        exit;
    }

    $vehicleTypes = Vehicle::getVehicleTypes();
    $hasTwoVehicles = count($vehicles) > 1;

    // Elk voertuig heeft een eigen abonnement, met eigen datums en een eigen factuur (PRD Lidmaatschap)
    $vehicleCards = [];
    $invoiceStatuses = [
        'paid' => ['label' => 'Betaald', 'badge' => 'betaald'],
        'open' => ['label' => 'Openstaand', 'badge' => 'openstaand'],
        'overdue' => ['label' => 'Te laat', 'badge' => 'te-laat'],
    ];
    foreach ($vehicles as $vehicle) {
        $blockReason = Vehicle::getBlockReason($vehicle['vehicle_id']);
        $card = [
            'vehicleId' => $vehicle['vehicle_id'],
            'licensePlate' => $vehicle['license_plate'],
            'title' => 'Geen lopend abonnement',
            'hasSubscription' => false,
            'planRows' => [],
            'invoices' => [],
            'periodInvoice' => null,
            'renewal' => Subscription::getRenewalNotice($vehicle['vehicle_id']),
            'vehicleRows' => [
                'Nummerplaat' => $vehicle['license_plate'],
                'Type' => $vehicleTypes[$vehicle['vehicle_type']],
                'Bouwjaar' => $vehicle['build_year'],
            ],
            'canChangeVehicle' => $blockReason === '',
            'vehicleText' => $blockReason === '' ? 'Nog 1 keer mogelijk in deze periode.' : $blockReason,
        ];

        $subscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
        if ($subscription) {
            $endDate = Format::date($subscription['end_date']);
            $card['hasSubscription'] = true;
            $card['title'] = 'Roadly Basis';
            $card['planRows'] = [
                'Periode' => Format::date($subscription['start_date']) . ' tot ' . $endDate,
                'Prijs' => Format::money(Price::withVat($subscription['price'])) . ' per jaar',
                'Oproepen' => Call::countUsedBySubscriptionId($subscription['subscription_id']) . ' van ' . Call::getFreeCallsPerPeriod() . ' gebruikt',
            ];
        } else {
            $lastSubscription = Vehicle::getLastSubscription($vehicle['vehicle_id']);
            if ($lastSubscription) {
                $card['title'] = 'Verlopen op ' . Format::date($lastSubscription['end_date']);
            }
        }

        // Het label op de kaart: de factuur van de lopende periode
        $periodInvoice = false;
        if ($subscription) {
            $periodInvoice = Invoice::getBySubscriptionId($subscription['subscription_id']);
        }
        if ($periodInvoice) {
            $card['periodInvoice'] = $invoiceStatuses[Invoice::getStatus($periodInvoice)];
        }

        // Alle facturen van dit voertuig, ook de oude en die van extra oproepen
        foreach (Invoice::getByVehicleId($vehicle['vehicle_id']) as $invoice) {
            $status = Invoice::getStatus($invoice);
            $amount = Format::money(Price::withVat($invoice['amount']));
            $dueDate = Format::date(Invoice::getDueDate($invoice['invoice_date']));

            $title = 'Extra oproep ' . Format::date($invoice['invoice_date']);
            if ($invoice['subscription_id'] !== null) {
                $title = 'Abonnement ' . date('Y', strtotime($invoice['start_date'])) . '-' . date('Y', strtotime($invoice['end_date']));
            }

            $text = $amount . ' · te betalen ten laatste op ' . $dueDate;
            if ($status === 'overdue') {
                $text = $amount . ' · had ten laatste op ' . $dueDate . ' betaald moeten zijn';
            }
            if ($status === 'paid') {
                $text = $amount . ' · betaald op ' . Format::date($invoice['paid_at']);
            }

            $card['invoices'][] = [
                'invoiceId' => $invoice['invoice_id'],
                'title' => $title,
                'text' => $text,
                'status' => $invoiceStatuses[$status]['label'],
                'badge' => $invoiceStatuses[$status]['badge'],
                'canPay' => $status !== 'paid',
            ];
        }

        // Bij 2 voertuigen staat de nummerplaat in de titel, zodat de klant ziet welk blok bij welk voertuig hoort
        if ($hasTwoVehicles) {
            $card['title'] = $card['title'] . ' · ' . $vehicle['license_plate'];
        }
        $vehicleCards[] = $card;
    }

    $hasOverdueInvoice = (bool)Invoice::getOldestOverdue($customerId);
    $canAddVehicle = Vehicle::canAddForCustomer($customerId);
    $newSubscriptionPrice = Subscription::getPriceForCustomer($customerId);
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('abonnement.php: ' . $e->getMessage());
    header('Location: fout.php');
    exit;
}

// Prijs met btw van een tweede abonnement, naast de gewone prijs
$hasDiscount = $newSubscriptionPrice < Price::getSubscriptionPrice();
$secondVehiclePrice = Format::money(Price::withVat($newSubscriptionPrice));
$regularPrice = Format::money(Price::withVat(Price::getSubscriptionPrice()));

// Net een voertuig toegevoegd: de melding één keer tonen en meteen uit de sessie halen
$successMessage = '';
if (isset($_SESSION['vehicle_added'])) {
    unset($_SESSION['vehicle_added']);
    $successMessage = 'Je tweede voertuig is toegevoegd. Het abonnement is meteen actief.';
}
// Net verlengd: hetzelfde
if (isset($_SESSION['subscription_renewed'])) {
    unset($_SESSION['subscription_renewed']);
    $successMessage = 'Je abonnement is verlengd. Je krijgt 3 nieuwe oproepen in de nieuwe periode.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php foreach ($vehicleCards as $index => $card): ?>
        <div class="klant-abonnement">
            <div class="klant-abonnement__main">
                <?php if ($index === 0): ?>
                    <h1><?php echo htmlspecialchars($hasTwoVehicles ? 'Je abonnementen' : 'Je abonnement', ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php endif; ?>

                <?php if ($index === 0 && $hasOverdueInvoice): ?>
                    <div class="alert alert--warning" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je hebt een factuur die te laat is. Betaal ze om weer pech te kunnen melden.</p>
                    </div>
                <?php endif; ?>

                <?php if ($index === 0 && $successMessage !== ''): ?>
                    <div class="alert alert--success" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <section class="card" aria-labelledby="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h2 class="card__title" id="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <?php if ($card['periodInvoice']): ?>
                            <span class="badge badge--<?php echo htmlspecialchars($card['periodInvoice']['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['periodInvoice']['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($card['hasSubscription']): ?>
                    <dl class="summary summary--plain">
                        <?php foreach ($card['planRows'] as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <?php endif; ?>
                </section>

                <section class="card" aria-labelledby="renewal-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <h2 class="card__title" id="renewal-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Verlengen</h2>
                    <?php if ($card['renewal']['type'] !== ''): ?>
                        <div class="alert alert--<?php echo htmlspecialchars($card['renewal']['type'], ENT_QUOTES, 'UTF-8'); ?>" role="status">
                            <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($card['renewal']['type'], ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                            <p class="alert__text"><?php echo htmlspecialchars($card['renewal']['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    <?php else: ?>
                        <p class="card__text"><?php echo htmlspecialchars($card['renewal']['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <p class="card__text">Je abonnement verlengt niet automatisch. Ongebruikte oproepen vervallen aan het einde van elke periode.</p>
                    <?php if ($card['renewal']['canRenew']): ?>
                        <a class="button button--primary" href="verlengen.php?vehicle_id=<?php echo htmlspecialchars($card['vehicleId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> verlengen</a>
                    <?php endif; ?>
                </section>

                <?php if ($index === 0 && $canAddVehicle): ?>
                    <section class="card" aria-labelledby="add-vehicle-title">
                        <h2 class="card__title" id="add-vehicle-title">Tweede voertuig</h2>
                        <p class="card__text">Een abonnement voor een tweede voertuig kost <?php echo htmlspecialchars($secondVehiclePrice, ENT_QUOTES, 'UTF-8'); ?> per jaar<?php if ($hasDiscount): ?> in plaats van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?>, omdat je al een abonnement van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?> hebt<?php endif; ?>. Het krijgt eigen datums en 3 eigen oproepen.</p>
                        <a class="button button--secondary" href="voertuig-toevoegen.php">Tweede voertuig toevoegen</a>
                    </section>
                <?php endif; ?>
            </div>

            <div class="klant-abonnement__aside">
                <section class="card" aria-labelledby="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h2 class="card__title" id="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Je voertuig</h2>
                    </div>
                    <dl class="summary summary--plain">
                        <?php foreach ($card['vehicleRows'] as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ($card['canChangeVehicle']): ?>
                        <a class="button button--secondary" href="voertuig-wijzigen.php?vehicle_id=<?php echo htmlspecialchars($card['vehicleId'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Nummerplaat wijzigen</a>
                    <?php else: ?>
                        <!-- Uitgeschakeld: geen href, de reden staat eronder -->
                        <a class="button button--secondary" role="link" aria-disabled="true" aria-describedby="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Nummerplaat wijzigen</a>
                    <?php endif; ?>
                    <p class="card__body" id="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['vehicleText'], ENT_QUOTES, 'UTF-8'); ?></p>
                </section>

                <?php if (count($card['invoices']) > 0): ?>
                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <h2 id="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Facturen</h2>
                    <ul class="klant-abonnement__invoice-list">
                        <?php foreach ($card['invoices'] as $invoice): ?>
                            <li class="list-row">
                                <div class="list-row__content">
                                    <p class="list-row__title"><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="list-row__text"><?php echo htmlspecialchars($invoice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <?php if ($invoice['canPay']): ?>
                                        <a class="button button--secondary klant-abonnement__pay" href="betalen.php?factuur=<?php echo htmlspecialchars($invoice['invoiceId'], ENT_QUOTES, 'UTF-8'); ?>">Betalen<span class="visually-hidden">: <?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></span></a>
                                    <?php endif; ?>
                                </div>
                                <span class="badge badge--<?php echo htmlspecialchars($invoice['badge'], ENT_QUOTES, 'UTF-8'); ?> list-row__badge"><?php echo htmlspecialchars($invoice['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
