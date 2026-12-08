<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later bepaalt een klasse de toestand, het voorstel en de weigeringen uit de database. De HTML hieronder blijft dan gelijk.
// Toestanden van de inbox (PRD P3, S1 en Toewijzing):
//   'geen-voorstel'    ingeklokt, er is nu geen oproep voor jou
//   'voorstel'         je krijgt een voorstel en hebt 60 s om te aanvaarden of te weigeren
//   'max-weigeringen'  voorstel zonder knop Weigeren: je weigerde deze week al 3 keer
//   'geannuleerd'      de klant annuleerde de oproep tijdens het voorstel
//   'lopende-oproep'   je hebt al een oproep, je krijgt geen nieuw voorstel
//   'niet-beschikbaar' V05  beschikbaarheid staat uit, inbox verborgen
$inboxState = 'voorstel';

$region = '9000';

// Max. 3 weigeringen per kalenderweek (PRD Toewijzing)
$maxRefusalsPerWeek = 3;
$refusalsThisWeek = 1;

// Codes zoals calls.breakdown_type en vehicle_types.vehicle_type in database/schema.sql
$breakdownTypeLabels = [
    'battery' => 'Batterij leeg',
    'tyre' => 'Lekke band',
    'engine' => 'Motorpanne',
    'other' => 'Iets anders',
];

$vehicleTypeLabels = [
    'motorfiets' => 'Motorfiets',
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen',
    'camper' => 'Camper',
];

// Het voorstel: alleen afstand, voertuigtype en gemeente. Klantgegevens zie je pas na het aanvaarden.
$offer = [
    'callId' => 101,
    'breakdownType' => 'battery',
    'distanceKm' => 4.2,
    'vehicleType' => 'personenwagen',
    'postalCode' => '9052',
    'city' => 'Zwijnaarde',
];

if ($inboxState === 'max-weigeringen') {
    $refusalsThisWeek = $maxRefusalsPerWeek;
}

$isAvailable = $inboxState !== 'niet-beschikbaar';
$hasActiveCall = $inboxState === 'lopende-oproep';
$hasOffer = $inboxState === 'voorstel' || $inboxState === 'max-weigeringen';
$canRefuse = $refusalsThisWeek < $maxRefusalsPerWeek;

// Teksten van het voorstel, klaar om te tonen
$offerTitle = $breakdownTypeLabels[$offer['breakdownType']];
$offerDistance = number_format($offer['distanceKm'], 1, ',', '') . ' km';
$offerVehicleType = $vehicleTypeLabels[$offer['vehicleType']];
$offerPlace = $offer['postalCode'] . ' ' . $offer['city'];

$warning = '';

if ($inboxState === 'geannuleerd') {
    $warning = 'De klant heeft de oproep geannuleerd. Je krijgt een nieuw voorstel zodra iemand hulp nodig heeft.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Inbox</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="pechverhelper-inbox<?php if (!$isAvailable) echo ' pechverhelper-inbox--uit'; ?>">
            <section class="pechverhelper-inbox__aside">
                <?php if ($warning !== ''): ?>
                    <div class="alert alert--warning" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($warning, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Beschikbaarheid aan- of uitzetten werkt pas later (formulier of JS). Met een lopende oproep kan het niet. -->
                <div class="card <?php echo $isAvailable ? 'card--brand' : 'card--muted'; ?>">
                    <div class="card__header card__header--control">
                        <div class="card__content">
                            <?php if ($isAvailable): ?>
                                <label class="card__title" for="availability">Beschikbaar</label>
                                <p class="card__text" id="availability-help">Je krijgt oproepen uit regio <?php echo htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?> en omgeving.</p>
                            <?php else: ?>
                                <label class="card__title" for="availability">Niet beschikbaar</label>
                                <p class="card__text" id="availability-help">Je krijgt geen oproepen.</p>
                            <?php endif; ?>
                        </div>
                        <input class="switch" id="availability" name="availability" type="checkbox" role="switch" aria-describedby="availability-help"<?php if ($isAvailable) echo ' checked'; ?><?php if ($hasActiveCall) echo ' disabled'; ?>>
                    </div>
                </div>
            </section>

            <section class="pechverhelper-inbox__content">
                <?php if (!$isAvailable): ?>
                    <h1 class="visually-hidden">Inbox</h1>

                    <div class="empty-state">
                        <h2 class="empty-state__title">Je inbox is verborgen</h2>
                        <p class="empty-state__text">Zet je beschikbaarheid aan om voorstellen te krijgen.</p>
                        <button class="button button--primary button--large" type="button">Beschikbaar worden</button>
                    </div>
                <?php elseif ($hasActiveCall): ?>
                    <h1>Inbox</h1>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je hebt een lopende oproep. Je krijgt pas een nieuw voorstel als je die hebt afgesloten.</p>
                    </div>

                    <a class="button button--primary button--large" href="oproep.php">Naar mijn oproep</a>
                <?php elseif ($hasOffer): ?>
                    <h1>Nieuw voorstel</h1>

                    <?php if (!$canRefuse): ?>
                        <div class="alert alert--info" role="status">
                            <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                            <p class="alert__text">Je hebt deze week al <?php echo htmlspecialchars($maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?> keer geweigerd. Tot maandag kun je een voorstel alleen nog aanvaarden.</p>
                        </div>
                    <?php endif; ?>

                    <article class="card" aria-labelledby="offer-title">
                        <div class="card__header">
                            <span class="badge badge--toegewezen">Toegewezen</span>
                            <!-- Vaste tekst: later telt een script af van 60 naar 0 -->
                            <p class="card__meta">Nog 60 s</p>
                        </div>
                        <h2 class="card__title card__title--large" id="offer-title"><?php echo htmlspecialchars($offerTitle, ENT_QUOTES, 'UTF-8'); ?></h2>

                        <dl class="summary summary--plain">
                            <div class="summary__row">
                                <dt class="summary__label">Afstand</dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($offerDistance, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                            <div class="summary__row">
                                <dt class="summary__label">Voertuig</dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($offerVehicleType, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                            <div class="summary__row">
                                <dt class="summary__label">Gemeente</dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($offerPlace, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        </dl>

                        <!-- Verwerkt nog niets: later bewaart een klasse het antwoord in call_offers.response -->
                        <form class="pechverhelper-inbox__offer-actions" action="inbox.php" method="post">
                            <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($offer['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button class="button button--primary button--large" type="submit" name="response" value="aanvaard">Aanvaarden</button>
                            <?php if ($canRefuse): ?>
                                <button class="button button--secondary button--large" type="submit" name="response" value="geweigerd">Weigeren</button>
                            <?php endif; ?>
                        </form>

                        <p class="card__text">Weigeringen deze week: <?php echo htmlspecialchars($refusalsThisWeek, ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($maxRefusalsPerWeek, ENT_QUOTES, 'UTF-8'); ?></p>
                    </article>
                <?php else: ?>
                    <h1>Inbox</h1>

                    <div class="empty-state">
                        <img class="empty-state__icon" src="../assets/icons/info-circle.svg" alt="" width="24" height="24">
                        <h2 class="empty-state__title">Wachten op een oproep</h2>
                        <p class="empty-state__text">Je krijgt een voorstel zodra iemand in regio <?php echo htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?> en omgeving hulp nodig heeft.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
