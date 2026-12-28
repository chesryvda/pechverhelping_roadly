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
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Tijdelijk: later uit de sessie na het aanmelden
$customerId = 1;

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
    foreach ($vehicles as $vehicle) {
        $blockReason = Vehicle::getBlockReason($vehicle['vehicle_id']);
        $card = [
            'vehicleId' => $vehicle['vehicle_id'],
            'title' => 'Geen lopend abonnement',
            'hasSubscription' => false,
            'planRows' => [],
            'invoice' => null,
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
            // De volgende periode start de dag na de einddatum
            $renewalDate = Format::date($subscription['end_date'] . ' +1 day');

            $card['hasSubscription'] = true;
            $card['title'] = 'Roadly Basis';
            $card['planRows'] = [
                'Periode' => Format::date($subscription['start_date']) . ' tot ' . $endDate,
                'Prijs' => Format::money(Price::withVat($subscription['price'])) . ' per jaar',
                'Oproepen' => Call::countUsedBySubscriptionId($subscription['subscription_id']) . ' van ' . Call::getFreeCallsPerPeriod() . ' gebruikt',
            ];

            // De verlenging wordt vervangen door waarschuwingen en een knop Verlengen (KA4)
            $card['isRenewalOn'] = (bool)$subscription['auto_renewal'];
            $card['renewFrom'] = Format::date($subscription['end_date'] . ' -1 month');
            $card['renewalText'] = 'Staat aan. Je abonnement verlengt op ' . $renewalDate . ' en je krijgt dan een factuur. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $endDate . '.';
            if (!$card['isRenewalOn']) {
                $card['renewalText'] = 'Staat uit. Je abonnement stopt op ' . $endDate . '. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $endDate . '.';
            }

            // Alleen de factuur van dit abonnement. Het volledige overzicht en "Te laat" komen in KA5.
            $invoice = Invoice::getBySubscriptionId($subscription['subscription_id']);
            if ($invoice) {
                $amount = Format::money(Price::withVat($invoice['amount']));
                $card['invoice'] = [
                    'title' => 'Abonnement ' . date('Y', strtotime($subscription['start_date'])) . '-' . date('Y', strtotime($subscription['end_date'])),
                    'text' => $amount . ' · te betalen voor ' . Format::date(Invoice::getDueDate($invoice['invoice_date'])),
                    'status' => 'Openstaand',
                    'badge' => 'openstaand',
                ];
                if ($invoice['paid_at'] !== null) {
                    $card['invoice']['text'] = $amount . ' · betaald op ' . Format::date($invoice['paid_at']);
                    $card['invoice']['status'] = 'Betaald';
                    $card['invoice']['badge'] = 'betaald';
                }
            }
        }

        // Bij 2 voertuigen staat de nummerplaat in de titel, zodat de klant ziet welk blok bij welk voertuig hoort
        if ($hasTwoVehicles) {
            $card['title'] = $card['title'] . ' · ' . $vehicle['license_plate'];
        }
        $vehicleCards[] = $card;
    }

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

                <?php if ($index === 0 && $successMessage !== ''): ?>
                    <div class="alert alert--success" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <section class="card" aria-labelledby="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h2 class="card__title" id="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <?php if ($card['invoice'] !== null): ?>
                            <span class="badge badge--<?php echo htmlspecialchars($card['invoice']['badge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['invoice']['status'], ENT_QUOTES, 'UTF-8'); ?></span>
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

                <?php if ($card['hasSubscription']): ?>
                <!-- De schakelaar doet nog niets: KA4 vervangt dit blok door waarschuwingen en een knop Verlengen -->
                <div class="card">
                    <div class="card__header card__header--control">
                        <label class="card__title" for="auto-renewal-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Automatische verlenging</label>
                        <input class="switch" id="auto-renewal-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>" name="auto_renewal" type="checkbox" role="switch" aria-describedby="auto-renewal-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($card['isRenewalOn']) echo ' checked'; ?>>
                    </div>
                    <p class="card__text" id="auto-renewal-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($card['renewalText'], ENT_QUOTES, 'UTF-8'); ?></p>

                    <?php if (!$card['isRenewalOn']): ?>
                        <p class="card__body">Zelf verlengen kan vanaf <?php echo htmlspecialchars($card['renewFrom'], ENT_QUOTES, 'UTF-8'); ?>.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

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

                <?php if ($card['invoice'] !== null): ?>
                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <h2 id="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Factuur</h2>
                    <ul class="klant-abonnement__invoice-list">
                        <li class="list-row">
                            <div class="list-row__content">
                                <p class="list-row__title"><?php echo htmlspecialchars($card['invoice']['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="list-row__text"><?php echo htmlspecialchars($card['invoice']['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <span class="badge badge--<?php echo htmlspecialchars($card['invoice']['badge'], ENT_QUOTES, 'UTF-8'); ?> list-row__badge"><?php echo htmlspecialchars($card['invoice']['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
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
