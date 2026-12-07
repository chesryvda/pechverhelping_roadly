<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse het abonnement, het voertuig en de facturen uit de database.
// Toestanden (Figma):
//   'beheren'               K11  gewone toestand, verlenging staat aan
//   'voertuig-al-gewijzigd' K11c de klant wijzigde de nummerplaat al in deze periode
//   'verlenging-dialoog'    K11d de klant zet de verlenging uit en moet bevestigen
//   'verlenging-uit'        K11e de verlenging staat uit
//   'tijdens-oproep'        K11g de nummerplaat wijzigen kan niet zolang er een oproep loopt
$subscriptionState = 'beheren';

// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
$subscription = [
    'plan' => 'Roadly Basis',
    'paymentStatus' => 'Betaald',
    'paymentBadge' => 'betaald',
    'period' => '14/03/2026 tot 13/03/2027',
    'price' => "€\u{00A0}242,00 per jaar",
    'calls' => '2 van 3 gebruikt',
    'renewalDate' => '14/03/2027',
    'endDate' => '13/03/2027',
];

$vehicle = [
    'licensePlate' => '1-ABC-234',
    'type' => 'Personenwagen',
    'buildYear' => '2019',
    'changedOn' => '03/05/2026',
];

$invoices = [
    ['title' => 'Abonnement 2026-2027', 'text' => "€\u{00A0}242,00 · betaald op 14/03/2026", 'status' => 'Betaald', 'badge' => 'betaald'],
];

// K11c: na een wijziging staat het nieuwe voertuig op het abonnement
if ($subscriptionState === 'voertuig-al-gewijzigd') {
    $vehicle['licensePlate'] = '2-XYZ-481';
    $vehicle['buildYear'] = '2021';
}

$isRenewalOn = $subscriptionState !== 'verlenging-uit';
$showRenewalDialog = $subscriptionState === 'verlenging-dialoog';

$renewalText = 'Staat aan. Je abonnement verlengt op ' . $subscription['renewalDate'] . ' en je krijgt dan een factuur. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $subscription['endDate'] . '.';
if (!$isRenewalOn) {
    $renewalText = 'Staat uit. Je abonnement stopt op ' . $subscription['endDate'] . '. Tot dan kun je de verlenging weer aanzetten. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $subscription['endDate'] . '.';
}

// De nummerplaat wijzigen kan 1 keer per periode en niet tijdens een oproep
$canChangeVehicle = true;
$vehicleText = 'Nog 1 keer mogelijk in deze periode.';

if ($subscriptionState === 'voertuig-al-gewijzigd') {
    $canChangeVehicle = false;
    $vehicleText = 'Je wijzigde je voertuig al op ' . $vehicle['changedOn'] . '. Opnieuw mogelijk vanaf ' . $subscription['renewalDate'] . '.';
}

if ($subscriptionState === 'tijdens-oproep') {
    $canChangeVehicle = false;
    $vehicleText = 'Kan niet zolang je oproep loopt. Daarna nog 1 keer mogelijk in deze periode.';
}

$planRows = [
    'Periode' => $subscription['period'],
    'Prijs' => $subscription['price'],
    'Oproepen' => $subscription['calls'],
];

$vehicleRows = [
    'Nummerplaat' => $vehicle['licensePlate'],
    'Type' => $vehicle['type'],
    'Bouwjaar' => $vehicle['buildYear'],
];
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
        <div class="klant-abonnement">
            <div class="klant-abonnement__main">
                <h1>Je abonnement</h1>

                <?php if (!$isRenewalOn): ?>
                    <div class="alert alert--success" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                        <p class="alert__text">De automatische verlenging staat uit.</p>
                    </div>
                <?php endif; ?>

                <section class="card" aria-labelledby="plan-title">
                    <div class="card__header">
                        <h2 class="card__title" id="plan-title"><?php echo htmlspecialchars($subscription['plan'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <span class="badge badge--<?php echo htmlspecialchars($subscription['paymentBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['paymentStatus'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <dl class="summary summary--plain">
                        <?php foreach ($planRows as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>

                <!-- Verlenging aan- of uitzetten werkt pas later (formulier of JS). Uitzetten toont eerst de dialoog K11d. -->
                <div class="card">
                    <div class="card__header card__header--control">
                        <label class="card__title" for="auto-renewal">Automatische verlenging</label>
                        <input class="switch" id="auto-renewal" name="auto_renewal" type="checkbox" role="switch" aria-describedby="auto-renewal-text"<?php if ($isRenewalOn) echo ' checked'; ?>>
                    </div>
                    <p class="card__text" id="auto-renewal-text"><?php echo htmlspecialchars($renewalText, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>

            <div class="klant-abonnement__aside">
                <section class="card" aria-labelledby="vehicle-title">
                    <div class="card__header">
                        <h2 class="card__title" id="vehicle-title">Je voertuig</h2>
                    </div>
                    <dl class="summary summary--plain">
                        <?php foreach ($vehicleRows as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ($canChangeVehicle): ?>
                        <a class="button button--secondary" href="voertuig-wijzigen.php" aria-describedby="vehicle-text">Nummerplaat wijzigen</a>
                    <?php else: ?>
                        <!-- Uitgeschakeld: geen href, de reden staat eronder -->
                        <a class="button button--secondary" role="link" aria-disabled="true" aria-describedby="vehicle-text">Nummerplaat wijzigen</a>
                    <?php endif; ?>
                    <p class="card__body" id="vehicle-text"><?php echo htmlspecialchars($vehicleText, ENT_QUOTES, 'UTF-8'); ?></p>
                </section>

                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title">
                    <h2 id="invoices-title">Facturen</h2>
                    <ul class="klant-abonnement__invoice-list">
                        <?php foreach ($invoices as $invoice): ?>
                            <li class="list-row">
                                <div class="list-row__content">
                                    <p class="list-row__title"><?php echo htmlspecialchars($invoice['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="list-row__text"><?php echo htmlspecialchars($invoice['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <span class="badge badge--<?php echo htmlspecialchars($invoice['badge'], ENT_QUOTES, 'UTF-8'); ?> list-row__badge"><?php echo htmlspecialchars($invoice['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </div>
        </div>
    </main>

    <?php if ($showRenewalDialog): ?>
        <!-- K11d: PHP zet open. "Aan laten" sluit de dialoog zonder JS dankzij method="dialog". -->
        <dialog class="dialog" open aria-labelledby="renewal-title" aria-describedby="renewal-dialog-text">
            <div class="dialog__panel">
                <h2 id="renewal-title">Automatische verlenging uitzetten?</h2>
                <p id="renewal-dialog-text">Je abonnement stopt dan op <?php echo htmlspecialchars($subscription['endDate'], ENT_QUOTES, 'UTF-8'); ?>. Tot dan kun je gewoon pech melden.</p>
                <div class="dialog__actions">
                    <!-- Verwerkt nog niets: later zet de klasse de verlenging uit en toont ze K11e -->
                    <form action="abonnement.php" method="post">
                        <button class="button button--primary dialog__button" type="submit" name="action" value="renewal-off">Verlenging uitzetten</button>
                    </form>
                    <form method="dialog">
                        <button class="button button--secondary dialog__button" type="submit" autofocus>Aan laten</button>
                    </form>
                </div>
            </div>
        </dialog>
    <?php endif; ?>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
