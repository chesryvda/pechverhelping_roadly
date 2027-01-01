<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Models\Customer;
use Roadly\Models\Invoice;
use Roadly\Models\Vehicle;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: Terug en een titel, op desktop met de topnavigatie erboven
$headerType = 'main-sub';
$headerTitle = 'Pech melden';
$headerBackPage = 'dashboard.php';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

// K05b (geen verbinding) komt nog niet voor. K05c (geen locatie) toont js/kaart.js in de browser.
$showOffline = false;

// De icoontjes staan in klant-pech-melden.css. Zonder icoon krijgt de tegel het standaardicoon (drie puntjes).
$breakdownIcons = ['battery' => 'battery', 'tyre' => 'tyre', 'engine' => 'engine', 'other' => ''];
$breakdownTypes = Call::getBreakdownTypes();
$vehicleTypes = Vehicle::getVehicleTypes();
$callsIncluded = Call::getFreeCallsPerPeriod();

$customer = false;
$vehicle = false;
$vehicleChoices = [];
$activeCallPlates = [];
$blockMessage = '';
$callNumber = 0;
$isExtraCall = false;
$error = '';

try {
    $customer = Customer::getById($customerId);
    $vehicles = Vehicle::getByCustomerId($customerId);
    if (!$customer || count($vehicles) === 0) {
        header('Location: fout.php');
        exit;
    }

    // Een factuur die te laat is: eerst betalen, daarna kan de klant weer pech melden (PRD K2)
    $overdueInvoice = Invoice::getOldestOverdue($customerId);
    if ($overdueInvoice) {
        header('Location: betalen.php?factuur=' . (int)$overdueInvoice['invoice_id']);
        exit;
    }

    // Welk voertuig: bij versturen uit het formulier, anders uit de URL. Met 1 voertuig gebeurt dat automatisch.
    $requestedVehicleId = null;
    if (!empty($_POST)) {
        // Zonder vehicle_id blijft het '': getById() vindt dan niets en de klant gaat naar fout.php
        $requestedVehicleId = '';
        if (isset($_POST['vehicle_id'])) {
            $requestedVehicleId = $_POST['vehicle_id'];
        }
    } elseif (isset($_GET['vehicle_id'])) {
        $requestedVehicleId = $_GET['vehicle_id'];
    } elseif (count($vehicles) === 1) {
        $requestedVehicleId = $vehicles[0]['vehicle_id'];
    }

    // Zonder gekozen voertuig: de keuzelijst, met per voertuig of er een oproep kan
    if ($requestedVehicleId === null) {
        foreach ($vehicles as $choice) {
            $choiceBlockReason = Call::getBlockReason($choice['vehicle_id']);
            $choiceText = $vehicleTypes[$choice['vehicle_type']] . ', ' . $choice['build_year'];
            if ($choiceBlockReason === '') {
                $subscription = Vehicle::getCurrentSubscription($choice['vehicle_id']);
                // Na de gratis oproepen kan een extra oproep: nooit minder dan 0 over
                $callsLeft = max(0, $callsIncluded - Call::countUsedBySubscriptionId($subscription['subscription_id']));
                $choiceText .= ' · ' . $callsLeft . ' van ' . $callsIncluded . ' oproepen over';
            }

            $vehicleChoices[] = [
                'vehicle_id' => $choice['vehicle_id'],
                'license_plate' => $choice['license_plate'],
                'text' => $choiceText,
                'block_reason' => $choiceBlockReason,
            ];

            if (Vehicle::hasActiveCall($choice['vehicle_id'])) {
                $activeCallPlates[] = $choice['license_plate'];
            }
        }
    } else {
        // getById() zoekt het voertuig alleen bij deze klant: een id van een andere klant geeft false
        $vehicle = Vehicle::getById($requestedVehicleId, $customerId);
        if (!$vehicle) {
            header('Location: fout.php');
            exit;
        }

        $blockMessage = Call::getBlockReason($vehicle['vehicle_id']);
        if ($blockMessage === '') {
            $subscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
            $callNumber = Call::getCallNumber($subscription['subscription_id']);
            $isExtraCall = Call::isExtraCall($subscription['subscription_id']);
        }
    }

    if (!empty($_POST) && $vehicle && $blockMessage === '') {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer opnieuw.');
        }

        // Zonder gekozen tegel stuurt het formulier geen breakdown_type mee
        $breakdownType = '';
        if (isset($_POST['breakdown_type'])) {
            $breakdownType = $_POST['breakdown_type'];
        }
        $description = '';
        if (isset($_POST['description'])) {
            $description = trim($_POST['description']);
        }
        $contactPhone = '';
        if (isset($_POST['contact_phone'])) {
            $contactPhone = $_POST['contact_phone'];
        }
        $locationDetail = '';
        if (isset($_POST['location_detail'])) {
            $locationDetail = trim($_POST['location_detail']);
        }

        // De locatie vult js/kaart.js in. De setters van Call controleren ze, want het formulier is aan te passen.
        $latitude = '';
        if (isset($_POST['latitude'])) {
            $latitude = $_POST['latitude'];
        }
        $longitude = '';
        if (isset($_POST['longitude'])) {
            $longitude = $_POST['longitude'];
        }
        $street = '';
        if (isset($_POST['street'])) {
            $street = trim($_POST['street']);
        }
        $postalCode = '';
        if (isset($_POST['postal_code'])) {
            $postalCode = $_POST['postal_code'];
        }
        $city = '';
        if (isset($_POST['city'])) {
            $city = $_POST['city'];
        }

        // Het abonnement en de nummerplaat komen uit de database, niet uit het formulier
        $call = new Call();
        $call->setSubscriptionId($subscription['subscription_id']);
        $call->setLicensePlate($vehicle['license_plate']);
        $call->setBreakdownType($breakdownType);
        $call->setDescription($description);
        $call->setContactPhone($contactPhone);
        $call->setLatitude($latitude);
        $call->setLongitude($longitude);
        $call->setStreet($street);
        $call->setPostalCode($postalCode);
        $call->setCity($city);
        $call->setLocationDetail($locationDetail);

        // Extra oproep: nog niet opslaan. De klant ziet eerst de prijs op pech-bevestiging.php.
        // De gecontroleerde gegevens wachten tot dan in de sessie, zodat niemand ze tussendoor aanpast.
        if ($isExtraCall) {
            $_SESSION['pending_call'] = [
                'vehicle_id' => $vehicle['vehicle_id'],
                'breakdown_type' => $call->getBreakdownType(),
                'description' => $call->getDescription(),
                'contact_phone' => $call->getContactPhone(),
                'latitude' => $call->getLatitude(),
                'longitude' => $call->getLongitude(),
                'street' => $call->getStreet(),
                'postal_code' => $call->getPostalCode(),
                'city' => $call->getCity(),
                'location_detail' => $call->getLocationDetail(),
            ];
            header('Location: pech-bevestiging.php');
            exit;
        }

        $call->save();

        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('pech-melden.php: ' . $e->getMessage());
    $error = 'Je oproep kon niet worden verstuurd. Probeer opnieuw of bel Roadly.';
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Wat de klant al invulde blijft staan na een fout. Het telefoonnummer van het account staat standaard ingevuld (PRD K2.6).
$formValues = ['location_detail' => '', 'breakdown_type' => '', 'description' => '', 'contact_phone' => ''];
if ($customer) {
    $formValues['contact_phone'] = $customer['phone'];
}
if (!empty($_POST)) {
    $formValues = array_merge($formValues, $_POST);
}

$showVehicleChoice = $customer && !$vehicle;
// Alleen bij het formulier laadt de pagina de kaart en zoekt ze de locatie
$showReportForm = $customer && $vehicle && $blockMessage === '' && !$showOffline;
$hasChoosableVehicle = false;
foreach ($vehicleChoices as $choice) {
    if ($choice['block_reason'] === '') {
        $hasChoosableVehicle = true;
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($showOffline ? 'Geen verbinding' : 'Pech melden', ENT_QUOTES, 'UTF-8'); ?> - Roadly</title>
    <?php if ($showReportForm): ?>
        <link rel="stylesheet" href="../js/leaflet/leaflet.css">
    <?php endif; ?>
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
                <a class="button button--secondary form__button" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                    Bel Roadly
                </a>
                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php elseif (!$customer): ?>
            <!-- Databasefout bij het ophalen: alleen de melding -->
            <section class="form" aria-labelledby="report-error-title">
                <h1 id="report-error-title">Pech melden</h1>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <a class="button button--secondary form__button" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                    Bel Roadly
                </a>
                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php elseif ($showVehicleChoice): ?>
            <section class="form form--compact" aria-labelledby="vehicle-choice-title">
                <h1 id="vehicle-choice-title">Met welk voertuig sta je in panne?</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert alert--error" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- GET: kiezen slaat nog niets op. De server controleert het voertuig opnieuw bij het versturen. -->
                <form class="form__fields form__fields--compact" action="pech-melden.php" method="get">
                    <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="vehicle-choice-title">
                        <?php foreach ($vehicleChoices as $choice): ?>
                            <?php if ($choice['block_reason'] !== ''): ?>
                                <label class="choice-card choice-card--disabled">
                                    <input class="choice-card__input" type="radio" name="vehicle_id" value="<?php echo htmlspecialchars($choice['vehicle_id'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                    <span class="choice-card__content">
                                        <span class="choice-card__top"><?php echo htmlspecialchars($choice['license_plate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="choice-card__text"><?php echo htmlspecialchars($choice['block_reason'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                </label>
                            <?php else: ?>
                                <label class="choice-card">
                                    <input class="choice-card__input" type="radio" name="vehicle_id" value="<?php echo htmlspecialchars($choice['vehicle_id'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <span class="choice-card__content">
                                        <span class="choice-card__top"><?php echo htmlspecialchars($choice['license_plate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="choice-card__text"><?php echo htmlspecialchars($choice['text'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach ($activeCallPlates as $licensePlate): ?>
                        <p class="note note--primary">Sta je met <?php echo htmlspecialchars($licensePlate, ENT_QUOTES, 'UTF-8'); ?> in panne? <a href="dashboard.php">Bekijk je lopende oproep</a>.</p>
                    <?php endforeach; ?>

                    <?php if ($hasChoosableVehicle): ?>
                        <button class="button button--primary form__button" type="submit">Verder</button>
                    <?php endif; ?>
                </form>

                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php elseif ($blockMessage !== ''): ?>
            <!-- Geen oproep mogelijk voor dit voertuig: geen abonnement of al een lopende oproep -->
            <section class="form" aria-labelledby="blocked-title">
                <h1 id="blocked-title">Pech melden voor <?php echo htmlspecialchars($vehicle['license_plate'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($blockMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <a class="button button--primary form__button" href="dashboard.php">Naar je dashboard</a>
                <a class="button button--secondary form__button" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                    Bel Roadly
                </a>
                <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
            </section>
        <?php else: ?>
            <section class="form form--compact" aria-labelledby="report-title">
                <h1 id="report-title">Waar sta je?</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert alert--error" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- K05c: zonder locatie vindt niemand de klant, dus geen oproep en geen adres zelf typen (beslissing 08/12).
                     js/kaart.js toont dit blok en zet de juiste zin in de melding. -->
                <div class="klant-pech-melden__missing" id="location-missing" hidden>
                    <div class="alert alert--warning" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                        <p class="alert__text" id="location-missing-text">Zonder locatie kan je geen oproep doen.</p>
                    </div>

                    <h2 class="klant-pech-melden__subtitle">Zo zet je je locatie aan</h2>
                    <ol class="klant-pech-melden__steps">
                        <li>Tik op het slotje links van het webadres bovenaan.</li>
                        <li>Zet Locatie op Toestaan. Staat locatie op je gsm zelf uit? Zet ze dan ook aan in de instellingen van je gsm.</li>
                        <li>Tik hieronder op Opnieuw zoeken.</li>
                    </ol>

                    <button class="button button--primary form__button js-location-retry" type="button">Opnieuw zoeken</button>
                    <a class="button button--secondary form__button" href="<?php echo htmlspecialchars($roadlyTelLink, ENT_QUOTES, 'UTF-8'); ?>">
                        <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                        Bel Roadly
                    </a>
                    <p class="note note--primary"><strong>In gevaar? Bel 112.</strong></p>
                </div>

                <form class="form__fields form__fields--compact klant-pech-melden__found" id="report-form" action="pech-melden.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vehicle_id" value="<?php echo htmlspecialchars($vehicle['vehicle_id'], ENT_QUOTES, 'UTF-8'); ?>">

                    <!-- js/kaart.js vult de locatie in. De server controleert ze opnieuw in de setters van Call. -->
                    <input type="hidden" id="latitude" name="latitude" value="">
                    <input type="hidden" id="longitude" name="longitude" value="">
                    <input type="hidden" id="street" name="street" value="">
                    <input type="hidden" id="postal-code" name="postal_code" value="">
                    <input type="hidden" id="city" name="city" value="">

                    <!-- PRD K2.4: speld op de kaart met de naam van de gemeente -->
                    <div class="map map--low klant-pech-melden__map" id="report-map" role="img" aria-label="Kaart met je locatie">
                        <p class="map__text">Je locatie zoeken…</p>
                    </div>

                    <div class="card card--brand klant-pech-melden__location" aria-live="polite">
                        <p class="card__title" id="location-title">Je locatie zoeken…</p>
                        <p class="card__text" id="location-text">Even geduld, je toestel vraagt misschien of het je locatie mag delen.</p>
                    </div>

                    <button class="button button--tertiary js-location-retry" type="button">Opnieuw zoeken</button>

                    <div class="input">
                        <label class="input__label" for="location-detail">Kilometerpaal of straat (optioneel)</label>
                        <div class="input__box">
                            <input class="input__control" id="location-detail" name="location_detail" type="text" value="<?php echo htmlspecialchars($formValues['location_detail'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="location-detail-hint">
                        </div>
                        <p class="input__hint" id="location-detail-hint">Staat op de witte paaltjes langs de snelweg.</p>
                    </div>

                    <fieldset class="choice-tile-group">
                        <legend class="choice-tile-group__legend">Wat is er gebeurd?</legend>

                        <?php $isFirstType = true; ?>
                        <?php foreach ($breakdownTypes as $value => $label): ?>
                            <label class="choice-tile">
                                <input class="choice-tile__input" type="radio" name="breakdown_type" value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['breakdown_type'] === $value) echo ' checked'; ?><?php if ($isFirstType) echo ' required'; ?>>
                                <span class="choice-tile__icon klant-pech-melden__icon<?php if ($breakdownIcons[$value] !== '') echo ' klant-pech-melden__icon--' . htmlspecialchars($breakdownIcons[$value], ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
                                <span class="choice-tile__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                            <?php $isFirstType = false; ?>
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
                            <input class="input__control" id="contact-phone" name="contact_phone" type="tel" inputmode="tel" autocomplete="tel" value="<?php echo htmlspecialchars($formValues['contact_phone'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="contact-phone-hint" required>
                        </div>
                        <p class="input__hint" id="contact-phone-hint">De pechverhelper belt dit nummer. Rijdt iemand anders met de auto? Vul dan het nummer van de bestuurder in.</p>
                    </div>

                    <div class="card card--subtle klant-pech-melden__vehicle">
                        <p class="card__label">Voertuig</p>
                        <p class="card__meta"><?php echo htmlspecialchars($vehicle['license_plate'] . ' · ' . $vehicleTypes[$vehicle['vehicle_type']] . ', ' . $vehicle['build_year'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <!-- Staat uit tot js/kaart.js je locatie vond -->
                    <button class="emergency-button" id="report-submit" type="submit" aria-describedby="call-count" disabled>
                        <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                        Pech melden
                    </button>

                    <?php if ($isExtraCall): ?>
                        <p class="note note--primary" id="call-count">Je <?php echo htmlspecialchars($callsIncluded, ENT_QUOTES, 'UTF-8'); ?> inbegrepen oproepen zijn gebruikt. Dit wordt een extra oproep: je ziet eerst wat ze kost.</p>
                    <?php else: ?>
                        <p class="note note--primary" id="call-count">Dit is oproep <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($callsIncluded, ENT_QUOTES, 'UTF-8'); ?> in deze periode. Inbegrepen in je abonnement.</p>
                    <?php endif; ?>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <?php if ($showReportForm): ?>
        <script src="../js/leaflet/leaflet.js"></script>
        <script src="../js/kaart.js"></script>
        <script>startReportLocation();</script>
    <?php endif; ?>
</body>
</html>
