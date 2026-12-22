<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse het abonnement, het voertuig en de facturen uit de database.
// Toestanden (Figma):
//   'beheren'               K11  gewone toestand, verlenging staat aan
//   'voertuig-al-gewijzigd' K11c de klant wijzigde de nummerplaat al in deze periode
//   'verlenging-dialoog'    K11d de klant zet de verlenging uit en moet bevestigen
//   'verlenging-uit'        K11e de verlenging staat uit, het einde is nog meer dan 1 maand weg
//   'verlengen-mogelijk'    de verlenging staat uit en het is de laatste maand: zelf verlengen kan (PRD K4.2)
//   'tijdens-oproep'        K11g de nummerplaat wijzigen kan niet zolang er een oproep loopt
//   'twee-voertuigen'       de klant heeft een tweede abonnement met korting (PRD K4.4, Lidmaatschap)
$subscriptionState = 'beheren';

// Elk abonnement hoort bij één voertuig, met eigen datums en eigen facturen (PRD Lidmaatschap).
// \u{00A0} is een vaste spatie: het euroteken blijft zo altijd naast het bedrag staan
$subscriptions = [
    [
        'subscriptionId' => 1,
        'plan' => 'Roadly Basis',
        'paymentStatus' => 'Betaald',
        'paymentBadge' => 'betaald',
        'period' => '14/03/2026 tot 13/03/2027',
        'price' => "€\u{00A0}242,00 per jaar",
        'calls' => '2 van 3 gebruikt',
        'renewalDate' => '14/03/2027',
        'endDate' => '13/03/2027',
        'isRenewalOn' => true,
        // Zelf verlengen kan vanaf de eerste waarschuwing, 1 maand voor het einde (PRD K4.2)
        'renewFrom' => '13/02/2027',
        'canRenewNow' => false,
        'vehicle' => [
            'licensePlate' => '1-ABC-234',
            'type' => 'Personenwagen',
            'buildYear' => '2019',
            'changedOn' => '03/05/2026',
        ],
        'invoices' => [
            ['title' => 'Abonnement 2026-2027', 'text' => "€\u{00A0}242,00 · betaald op 14/03/2026", 'status' => 'Betaald', 'badge' => 'betaald'],
        ],
        'canChangeVehicle' => true,
        'vehicleText' => 'Nog 1 keer mogelijk in deze periode.',
    ],
];

// De nummerplaat wijzigen kan 1 keer per periode en niet tijdens een oproep
// K11c: na een wijziging staat het nieuwe voertuig op het abonnement
if ($subscriptionState === 'voertuig-al-gewijzigd') {
    $subscriptions[0]['vehicle']['licensePlate'] = '2-XYZ-481';
    $subscriptions[0]['vehicle']['buildYear'] = '2021';
    $subscriptions[0]['canChangeVehicle'] = false;
    $subscriptions[0]['vehicleText'] = 'Je wijzigde je voertuig al op ' . $subscriptions[0]['vehicle']['changedOn'] . '. Opnieuw mogelijk vanaf ' . $subscriptions[0]['renewalDate'] . '.';
}

if ($subscriptionState === 'tijdens-oproep') {
    $subscriptions[0]['canChangeVehicle'] = false;
    $subscriptions[0]['vehicleText'] = 'Kan niet zolang je oproep loopt. Daarna nog 1 keer mogelijk in deze periode.';
}

if ($subscriptionState === 'verlenging-uit') {
    $subscriptions[0]['isRenewalOn'] = false;
}

if ($subscriptionState === 'verlengen-mogelijk') {
    $subscriptions[0]['isRenewalOn'] = false;
    $subscriptions[0]['canRenewNow'] = true;
}

// Tweede abonnement: 170 € excl. btw (205,70 € incl. btw), omdat er al een actief abonnement van 200 € loopt
if ($subscriptionState === 'twee-voertuigen') {
    $subscriptions[] = [
        'subscriptionId' => 2,
        'plan' => 'Roadly Basis',
        'paymentStatus' => 'Openstaand',
        'paymentBadge' => 'openstaand',
        'period' => '10/09/2026 tot 09/09/2027',
        'price' => "€\u{00A0}205,70 per jaar (15\u{00A0}% korting)",
        'calls' => '0 van 3 gebruikt',
        'renewalDate' => '10/09/2027',
        'endDate' => '09/09/2027',
        'isRenewalOn' => true,
        'renewFrom' => '09/08/2027',
        'canRenewNow' => false,
        'vehicle' => [
            'licensePlate' => '2-XYZ-481',
            'type' => 'Bestelwagen',
            'buildYear' => '2021',
            'changedOn' => '',
        ],
        'invoices' => [
            ['title' => 'Abonnement 2026-2027', 'text' => "€\u{00A0}205,70 · te betalen voor 10/10/2026", 'status' => 'Openstaand', 'badge' => 'openstaand'],
        ],
        'canChangeVehicle' => true,
        'vehicleText' => 'Nog 1 keer mogelijk in deze periode.',
    ];
}

$hasTwoSubscriptions = count($subscriptions) > 1;
// Max. 2 actieve abonnementen per klant
$canAddVehicle = !$hasTwoSubscriptions;
// Prijs incl. btw van een tweede abonnement, naast de gewone prijs
// Vaste prijzen uit Price: met korting en de gewone prijs, allebei met btw
$secondVehicleOffer = [
    'price' => Format::money(Price::withVat(Price::getDiscountSubscriptionPrice())),
    'regularPrice' => Format::money(Price::withVat(Price::getSubscriptionPrice())),
];
$showRenewalDialog = $subscriptionState === 'verlenging-dialoog';

// Teksten en rijen per abonnement, zodat de HTML hieronder alleen nog moet tonen
foreach ($subscriptions as $index => $subscription) {
    // Bij 2 abonnementen staat de nummerplaat in de titel, zodat de klant ziet welk blok bij welk voertuig hoort
    $subscriptions[$index]['title'] = $subscription['plan'];
    if ($hasTwoSubscriptions) {
        $subscriptions[$index]['title'] = $subscription['plan'] . ' · ' . $subscription['vehicle']['licensePlate'];
    }

    $renewalText = 'Staat aan. Je abonnement verlengt op ' . $subscription['renewalDate'] . ' en je krijgt dan een factuur. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $subscription['endDate'] . '.';
    if (!$subscription['isRenewalOn']) {
        $renewalText = 'Staat uit. Je abonnement stopt op ' . $subscription['endDate'] . '. Tot dan kun je de verlenging weer aanzetten. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op ' . $subscription['endDate'] . '.';
    }
    $subscriptions[$index]['renewalText'] = $renewalText;

    $subscriptions[$index]['planRows'] = [
        'Periode' => $subscription['period'],
        'Prijs' => $subscription['price'],
        'Oproepen' => $subscription['calls'],
    ];

    $subscriptions[$index]['vehicleRows'] = [
        'Nummerplaat' => $subscription['vehicle']['licensePlate'],
        'Type' => $subscription['vehicle']['type'],
        'Bouwjaar' => $subscription['vehicle']['buildYear'],
    ];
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
        <?php foreach ($subscriptions as $index => $subscription): ?>
        <div class="klant-abonnement">
            <div class="klant-abonnement__main">
                <?php if ($index === 0): ?>
                    <h1><?php echo htmlspecialchars($hasTwoSubscriptions ? 'Je abonnementen' : 'Je abonnement', ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php endif; ?>

                <?php if (!$subscription['isRenewalOn']): ?>
                    <div class="alert alert--success" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                        <p class="alert__text">De automatische verlenging staat uit.</p>
                    </div>
                <?php endif; ?>

                <section class="card" aria-labelledby="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h2 class="card__title" id="plan-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <span class="badge badge--<?php echo htmlspecialchars($subscription['paymentBadge'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['paymentStatus'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <dl class="summary summary--plain">
                        <?php foreach ($subscription['planRows'] as $label => $value): ?>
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
                        <label class="card__title" for="auto-renewal-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Automatische verlenging</label>
                        <input class="switch" id="auto-renewal-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>" name="auto_renewal" type="checkbox" role="switch" aria-describedby="auto-renewal-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($subscription['isRenewalOn']) echo ' checked'; ?>>
                    </div>
                    <p class="card__text" id="auto-renewal-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['renewalText'], ENT_QUOTES, 'UTF-8'); ?></p>

                    <?php if (!$subscription['isRenewalOn'] && $subscription['canRenewNow']): ?>
                        <!-- Verwerkt nog niets: later verlengt een klasse het abonnement, aansluitend op de oude periode -->
                        <form action="abonnement.php" method="post">
                            <input type="hidden" name="subscription_id" value="<?php echo htmlspecialchars($subscription['subscriptionId'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button class="button button--primary form__button" type="submit" name="action" value="renew">Verlengen</button>
                        </form>
                    <?php elseif (!$subscription['isRenewalOn']): ?>
                        <p class="card__body">Zelf verlengen kan vanaf <?php echo htmlspecialchars($subscription['renewFrom'], ENT_QUOTES, 'UTF-8'); ?>.</p>
                    <?php endif; ?>
                </div>

                <?php if ($canAddVehicle): ?>
                    <section class="card" aria-labelledby="add-vehicle-title">
                        <h2 class="card__title" id="add-vehicle-title">Tweede voertuig</h2>
                        <p class="card__text">Een abonnement voor een tweede voertuig kost <?php echo htmlspecialchars($secondVehicleOffer['price'], ENT_QUOTES, 'UTF-8'); ?> per jaar in plaats van <?php echo htmlspecialchars($secondVehicleOffer['regularPrice'], ENT_QUOTES, 'UTF-8'); ?>, omdat je al een abonnement van <?php echo htmlspecialchars($secondVehicleOffer['regularPrice'], ENT_QUOTES, 'UTF-8'); ?> hebt. Het krijgt eigen datums en 3 eigen oproepen.</p>
                        <!-- Later een eigen flow om een voertuig en abonnement toe te voegen -->
                        <a class="button button--secondary" href="registratie-abonnement.php">Tweede voertuig toevoegen</a>
                    </section>
                <?php endif; ?>
            </div>

            <div class="klant-abonnement__aside">
                <section class="card" aria-labelledby="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card__header">
                        <h2 class="card__title" id="vehicle-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Je voertuig</h2>
                    </div>
                    <dl class="summary summary--plain">
                        <?php foreach ($subscription['vehicleRows'] as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ($subscription['canChangeVehicle']): ?>
                        <a class="button button--secondary" href="voertuig-wijzigen.php" aria-describedby="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Nummerplaat wijzigen</a>
                    <?php else: ?>
                        <!-- Uitgeschakeld: geen href, de reden staat eronder -->
                        <a class="button button--secondary" role="link" aria-disabled="true" aria-describedby="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Nummerplaat wijzigen</a>
                    <?php endif; ?>
                    <p class="card__body" id="vehicle-text-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($subscription['vehicleText'], ENT_QUOTES, 'UTF-8'); ?></p>
                </section>

                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">
                    <h2 id="invoices-title-<?php echo htmlspecialchars($index, ENT_QUOTES, 'UTF-8'); ?>">Facturen</h2>
                    <ul class="klant-abonnement__invoice-list">
                        <?php foreach ($subscription['invoices'] as $invoice): ?>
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
        <?php endforeach; ?>
    </main>

    <?php if ($showRenewalDialog): ?>
        <!-- K11d: PHP zet open. "Aan laten" sluit de dialoog zonder JS dankzij method="dialog". -->
        <dialog class="dialog" open aria-labelledby="renewal-title" aria-describedby="renewal-dialog-text">
            <div class="dialog__panel">
                <h2 id="renewal-title">Automatische verlenging uitzetten?</h2>
                <p id="renewal-dialog-text">Je abonnement stopt dan op <?php echo htmlspecialchars($subscriptions[0]['endDate'], ENT_QUOTES, 'UTF-8'); ?>. Tot dan kun je gewoon pech melden.</p>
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
