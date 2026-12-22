<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: Terug en een titel, op desktop met de topnavigatie erboven
$headerType = 'main-sub';
$headerTitle = 'Pech melden';
$headerBackPage = 'dashboard.php';

// Nepdata: later zoekt het toestel de locatie (navigator.geolocation) en maakt een klasse de oproep aan.
// Toestanden (Figma):
//   'formulier'             K05  de locatie is automatisch gevonden
//   'geen-verbinding'       K05b de oproep kon niet verstuurd worden, de gegevens blijven bewaard
//   'locatie-niet-gevonden' K05c het toestel deelt de locatie niet: geen oproep mogelijk, uitleg hoe je ze aanzet (beslissing 08/12)
//   'voertuig-kiezen'       de klant heeft 2 voertuigen en kiest eerst met welk (PRD K2.3)
//   'oproep-loopt-al'       idem, maar voor een van de voertuigen loopt al een oproep
$reportState = 'formulier';

// Telefoonnummer van Roadly: nepdata, het echte nummer komt later uit de instellingen
$roadlyPhoneLink = '+3290000000';

$location = [
    'road' => 'E17 richting Antwerpen',
    'place' => '9052 Zwijnaarde',
    'accuracy' => '20 m',
];

$vehicle = [
    'licensePlate' => '1-ABC-234',
    'type' => 'Personenwagen',
    'buildYear' => '2019',
];

$callNumber = 2;
$callsIncluded = 3;

// Klant met 2 voertuigen: eerst kiezen. Met 1 voertuig gebeurt dat automatisch.
// De keuze legt ook het abonnement vast waarop de oproep telt (calls.subscription_id).
$vehicles = [
    ['subscriptionId' => 1, 'licensePlate' => '1-ABC-234', 'type' => 'Personenwagen', 'buildYear' => '2019', 'callsText' => '2 van 3 oproepen over', 'hasActiveCall' => false],
    ['subscriptionId' => 2, 'licensePlate' => '2-XYZ-481', 'type' => 'Bestelwagen', 'buildYear' => '2021', 'callsText' => '3 van 3 oproepen over', 'hasActiveCall' => false],
];

if ($reportState === 'oproep-loopt-al') {
    $vehicles[0]['hasActiveCall'] = true;
}

$showVehicleChoice = in_array($reportState, ['voertuig-kiezen', 'oproep-loopt-al']);

// De icoontjes staan in klant-pech-melden.css. Zonder 'icon' krijgt de tegel het standaardicoon (drie puntjes).
$breakdownTypes = [
    ['value' => 'battery', 'label' => 'Batterij leeg', 'icon' => 'battery'],
    ['value' => 'tyre', 'label' => 'Lekke band', 'icon' => 'tyre'],
    ['value' => 'engine', 'label' => 'Motorpanne', 'icon' => 'engine'],
    ['value' => 'other', 'label' => 'Iets anders', 'icon' => ''],
];

// Telefoonnummer van het account: staat standaard ingevuld bij de oproep (PRD K2.6)
$accountPhone = '0478 12 34 56';

// Wat de klant al invulde blijft staan, bv. na K05b
$formValues = ['locationDetail' => '', 'breakdownType' => '', 'description' => '', 'contactPhone' => $accountPhone];

$locationFound = $reportState !== 'locatie-niet-gevonden';
$showOffline = $reportState === 'geen-verbinding';
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($showOffline ? 'Geen verbinding' : 'Pech melden', ENT_QUOTES, 'UTF-8'); ?> - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php if ($showOffline): ?>
            <!-- K05b: de ingevulde gegevens blijven later bewaard en worden opnieuw verstuurd -->
            <section class="form" aria-labelledby="offline-title">
                <img src="../assets/icons/wifi-off.svg" alt="" width="32" height="32">
                <h1 id="offline-title">Geen verbinding</h1>
                <p>Je oproep is nog niet verstuurd. We proberen het opnieuw zodra je bereik hebt. Je ingevulde gegevens blijven bewaard.</p>
                <a class="button button--primary form__button" href="pech-melden.php">Opnieuw proberen</a>
                <a class="button button--secondary form__button" href="tel:<?php echo htmlspecialchars($roadlyPhoneLink, ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                    Bel Roadly
                </a>
                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php elseif ($showVehicleChoice): ?>
            <section class="form form--compact" aria-labelledby="vehicle-choice-title">
                <h1 id="vehicle-choice-title">Met welk voertuig sta je in panne?</h1>

                <!-- Verwerkt nog niets: later toont de pagina na de keuze het formulier K05 voor dit voertuig -->
                <form class="form__fields form__fields--compact" action="pech-melden.php" method="post">
                    <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="vehicle-choice-title">
                        <?php foreach ($vehicles as $choice): ?>
                            <?php if ($choice['hasActiveCall']): ?>
                                <label class="choice-card choice-card--disabled">
                                    <input class="choice-card__input" type="radio" name="subscription_id" value="<?php echo htmlspecialchars($choice['subscriptionId'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                    <span class="choice-card__content">
                                        <span class="choice-card__top"><?php echo htmlspecialchars($choice['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="choice-card__text">Er loopt al een oproep voor dit voertuig.</span>
                                    </span>
                                </label>
                            <?php else: ?>
                                <label class="choice-card">
                                    <input class="choice-card__input" type="radio" name="subscription_id" value="<?php echo htmlspecialchars($choice['subscriptionId'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <span class="choice-card__content">
                                        <span class="choice-card__top"><?php echo htmlspecialchars($choice['licensePlate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="choice-card__text"><?php echo htmlspecialchars($choice['type'] . ', ' . $choice['buildYear'] . ' · ' . $choice['callsText'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($reportState === 'oproep-loopt-al'): ?>
                        <p class="note note--primary">Sta je met <?php echo htmlspecialchars($vehicles[0]['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> in panne? <a href="dashboard.php">Bekijk je lopende oproep</a>.</p>
                    <?php endif; ?>

                    <button class="button button--primary form__button" type="submit">Verder</button>
                </form>

                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php else: ?>
            <section class="form form--compact" aria-labelledby="report-title">
                <h1 id="report-title">Waar sta je?</h1>

                <?php if (!$locationFound): ?>
                    <!-- K05c: zonder locatie vindt niemand de klant, dus geen oproep en geen adres zelf typen (beslissing 08/12) -->
                    <div class="alert alert--warning" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text">Zonder locatie kan je geen oproep doen. Je toestel deelt je locatie nu niet.</p>
                    </div>

                    <h2 class="klant-pech-melden__subtitle">Zo zet je je locatie aan</h2>
                    <ol class="klant-pech-melden__steps">
                        <li>Tik op het slotje links van het webadres bovenaan.</li>
                        <li>Zet Locatie op Toestaan. Staat locatie op je gsm zelf uit? Zet ze dan ook aan in de instellingen van je gsm.</li>
                        <li>Tik hieronder op Opnieuw zoeken.</li>
                    </ol>

                    <!-- Doet nog niets: later vraagt JS de locatie opnieuw via navigator.geolocation -->
                    <button class="button button--primary form__button" type="button">Opnieuw zoeken</button>
                    <a class="button button--secondary form__button" href="tel:<?php echo htmlspecialchars($roadlyPhoneLink, ENT_QUOTES, 'UTF-8'); ?>">
                        <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                        Bel Roadly
                    </a>
                    <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
                <?php else: ?>
                <!-- Verwerkt nog niets: later maakt een klasse de oproep aan en gaat de klant naar pech-bevestiging.php -->
                <form class="form__fields form__fields--compact" action="pech-melden.php" method="post">
                    <!-- Later komt hier de echte kaart met een speld op je locatie (PRD K2.4) -->
                    <div class="map map--low" role="img" aria-label="Kaart met je locatie in <?php echo htmlspecialchars($location['place'], ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="map__text">Hier komt de kaart</p>
                    </div>

                    <div class="card card--brand klant-pech-melden__location">
                        <p class="card__title"><?php echo htmlspecialchars($location['road'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="card__text"><?php echo htmlspecialchars($location['place'], ENT_QUOTES, 'UTF-8'); ?> · automatisch gevonden, tot op <?php echo htmlspecialchars($location['accuracy'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <!-- Doet nog niets: later vraagt JS de locatie opnieuw via navigator.geolocation -->
                    <button class="button button--tertiary" type="button">Opnieuw zoeken</button>

                    <div class="input">
                        <label class="input__label" for="location-detail">Kilometerpaal of straat (optioneel)</label>
                        <div class="input__box">
                            <input class="input__control" id="location-detail" name="location_detail" type="text" value="<?php echo htmlspecialchars($formValues['locationDetail'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="location-detail-hint">
                        </div>
                        <p class="input__hint" id="location-detail-hint">Staat op de witte paaltjes langs de snelweg.</p>
                    </div>

                    <fieldset class="choice-tile-group">
                        <legend class="choice-tile-group__legend">Wat is er gebeurd?</legend>

                        <?php foreach ($breakdownTypes as $index => $type): ?>
                            <label class="choice-tile">
                                <input class="choice-tile__input" type="radio" name="breakdown_type" value="<?php echo htmlspecialchars($type['value'], ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['breakdownType'] === $type['value']) echo ' checked'; ?><?php if ($index === 0) echo ' required'; ?>>
                                <span class="choice-tile__icon klant-pech-melden__icon<?php if ($type['icon'] !== '') echo ' klant-pech-melden__icon--' . htmlspecialchars($type['icon'], ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
                                <span class="choice-tile__label"><?php echo htmlspecialchars($type['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <div class="input">
                        <label class="input__label" for="description">Beschrijving (optioneel)</label>
                        <div class="input__box input__box--textarea">
                            <textarea class="input__control input__control--textarea" id="description" name="description" aria-describedby="description-hint"><?php echo htmlspecialchars($formValues['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                        <p class="input__hint" id="description-hint">Hoe meer je vertelt, hoe beter de pechverhelper zich voorbereidt.</p>
                    </div>

                    <div class="input">
                        <label class="input__label" for="contact-phone">Telefoonnummer voor deze oproep</label>
                        <div class="input__box">
                            <input class="input__control" id="contact-phone" name="contact_phone" type="tel" inputmode="tel" autocomplete="tel" value="<?php echo htmlspecialchars($formValues['contactPhone'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="contact-phone-hint" required>
                        </div>
                        <p class="input__hint" id="contact-phone-hint">De pechverhelper belt dit nummer. Rijdt iemand anders met de auto? Vul dan het nummer van de bestuurder in.</p>
                    </div>

                    <div class="card card--subtle klant-pech-melden__vehicle">
                        <p class="card__label">Voertuig</p>
                        <p class="card__meta"><?php echo htmlspecialchars($vehicle['licensePlate'] . ' · ' . $vehicle['type'] . ', ' . $vehicle['buildYear'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <button class="emergency-button" type="submit" aria-describedby="call-count">
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                        Pech melden
                    </button>

                    <p class="note note--primary" id="call-count">Dit is oproep <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($callsIncluded, ENT_QUOTES, 'UTF-8'); ?> in deze periode. Inbegrepen in je abonnement.</p>
                </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
