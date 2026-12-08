<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse de lopende oproep van de aangemelde pechverhelper uit de database.
// Klant en voertuig ziet alleen de pechverhelper die de oproep accepteerde.
// Toestanden van deze pagina (PRD P3):
//   'onderweg'    aanvaard, je rijdt naar de klant
//   'bezig'       binnen ±100 m van de klant, je bent aan het werk
//   'afgesloten'  V06c het dossier is al afgesloten, bv. na een dubbele klik
$callState = 'onderweg';

// Codes zoals calls.status en calls.breakdown_type in database/schema.sql
$statusLabels = [
    'onderweg' => 'Onderweg',
    'bezig' => 'Bezig',
    'opgelost' => 'Opgelost',
];

$breakdownTypeLabels = [
    'battery' => 'Batterij leeg',
    'tyre' => 'Lekke band',
    'engine' => 'Motorpanne',
    'other' => 'Iets anders',
];

$call = [
    'id' => 101,
    'status' => 'onderweg',
    'breakdownType' => 'battery',
    'acceptedAt' => '14:41',
    'arrivedAt' => '14:58',
    'minutesSinceCall' => 12,
    'customerName' => 'Sofie Peeters',
    'customerFirstName' => 'Sofie',
    // Telefoon van de oproep, niet per se die van het account (calls.contact_phone)
    'contactPhone' => '+32478123456',
    'road' => 'E17 richting Antwerpen, km 52,3',
    'place' => '9052 Zwijnaarde',
    'description' => 'Start niet meer na tankbeurt.',
    'vehicle' => [
        'Nummerplaat' => '1-ABC-234',
        'Soort' => 'Personenwagen',
        'Bouwjaar' => '2019',
    ],
];

if ($callState === 'bezig') {
    $call['status'] = 'bezig';
}

if ($callState === 'afgesloten') {
    $call['status'] = 'opgelost';
}

$callClosed = $callState === 'afgesloten';
$isAtCustomer = $call['status'] === 'bezig';

$callTitle = $breakdownTypeLabels[$call['breakdownType']];
$statusLabel = $statusLabels[$call['status']];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Mijn oproep</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="pechverhelper-oproep">
            <section class="pechverhelper-oproep__details">
                <span class="badge badge--<?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?> pechverhelper-oproep__status"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                <h1><?php echo htmlspecialchars($callTitle, ENT_QUOTES, 'UTF-8'); ?></h1>

                <div class="pechverhelper-oproep__counters">
                    <div class="counter-tile">
                        <?php if ($isAtCustomer): ?>
                            <p class="counter-tile__value"><time datetime="<?php echo htmlspecialchars($call['arrivedAt'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['arrivedAt'], ENT_QUOTES, 'UTF-8'); ?></time></p>
                            <p class="counter-tile__label">aangekomen om</p>
                        <?php else: ?>
                            <p class="counter-tile__value"><time datetime="<?php echo htmlspecialchars($call['acceptedAt'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($call['acceptedAt'], ENT_QUOTES, 'UTF-8'); ?></time></p>
                            <p class="counter-tile__label">geaccepteerd om</p>
                        <?php endif; ?>
                    </div>
                    <div class="counter-tile">
                        <p class="counter-tile__value"><?php echo htmlspecialchars($call['minutesSinceCall'], ENT_QUOTES, 'UTF-8'); ?> min</p>
                        <p class="counter-tile__label">sinds de oproep</p>
                    </div>
                </div>

                <?php if ($isAtCustomer): ?>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Je bent bij de klant. Sluit het dossier af zodra je klaar bent.</p>
                    </div>
                <?php endif; ?>

                <!-- Vlak voor de kaart: later toont een script jouw locatie en die van de klant -->
                <div class="map" role="img" aria-label="Kaart met jouw locatie en die van de klant">
                    <p class="map__text">Hier komt de kaart</p>
                </div>

                <section class="card">
                    <h2 class="card__label">Klant</h2>
                    <p class="card__title"><?php echo htmlspecialchars($call['customerName'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="card__text">Telefoon voor deze oproep</p>
                    <p class="card__body"><?php echo htmlspecialchars($call['contactPhone'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <a class="button button--secondary button--large" href="tel:<?php echo htmlspecialchars($call['contactPhone'], ENT_QUOTES, 'UTF-8'); ?>">Bel <?php echo htmlspecialchars($call['customerFirstName'], ENT_QUOTES, 'UTF-8'); ?></a>
                </section>

                <section class="card">
                    <h2 class="card__label">Locatie</h2>
                    <p class="card__title"><?php echo htmlspecialchars($call['road'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="card__body"><?php echo htmlspecialchars($call['place'], ENT_QUOTES, 'UTF-8'); ?></p>
                </section>

                <section class="card">
                    <h2 class="card__label">Beschrijving van de klant</h2>
                    <p class="card__body"><?php echo htmlspecialchars($call['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                </section>

                <section class="card">
                    <h2 class="card__label">Voertuig</h2>
                    <dl class="summary summary--plain">
                        <?php foreach ($call['vehicle'] as $label => $value): ?>
                            <div class="summary__row">
                                <dt class="summary__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                                <dd class="summary__value"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            </section>

            <section class="pechverhelper-oproep__actions">
                <h2>Dossier afsluiten</h2>

                <?php if ($callClosed): ?>
                    <div class="alert alert--info" role="status" id="call-closed-info">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Deze oproep is al afgesloten. Er is niets dubbel aangerekend.</p>
                    </div>
                <?php endif; ?>

                <!-- Verwerkt nog niets: later sluit de klasse het dossier af en verlaagt ze de teller van de klant -->
                <form class="pechverhelper-oproep__form" action="oproep.php" method="post">
                    <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($call['id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if ($callClosed): ?>
                        <button class="button button--primary button--large" type="submit" name="status" value="opgelost" disabled aria-describedby="call-closed-info">Opgelost</button>
                    <?php else: ?>
                        <button class="button button--primary button--large" type="submit" name="status" value="opgelost">Opgelost</button>
                    <?php endif; ?>
                </form>

                <?php if ($callClosed): ?>
                    <!-- Een link kan niet disabled zijn: zonder href en met aria-disabled werkt hij niet meer -->
                    <a class="button button--secondary button--large" aria-disabled="true" aria-describedby="call-closed-info">Doorverwezen naar garage</a>
                <?php else: ?>
                    <a class="button button--secondary button--large" href="afsluiten.php">Doorverwezen naar garage</a>
                <?php endif; ?>

                <p class="note note--small">Je kunt een aanvaarde oproep niet annuleren. Alleen de klant kan annuleren, zolang niemand de oproep heeft aangenomen.</p>
            </section>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
