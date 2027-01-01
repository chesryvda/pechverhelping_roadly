<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Models\Helper;
use Roadly\Models\Assignment;
use Roadly\Format;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

// Dossier afsluiten met Opgelost (PRD P3). Doorverwezen naar garage gaat via afsluiten.php.
$callClosed = false;

if (isset($_POST['close_status'])) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $callId = 0;
        if (isset($_POST['call_id'])) {
            $callId = $_POST['call_id'];
        }

        // Bij Opgelost vraagt de pagina geen probleem en geen garage
        if (Assignment::closeCall($callId, $helperId, $_POST['close_status'], '', '')) {
            // Afgesloten: hij is weer beschikbaar en krijgt in de inbox nieuwe voorstellen
            header('Location: inbox.php');
            exit;
        }

        // Tweede klik (of een oud tabblad): de oproep was al afgesloten, er veranderde niets
        $callClosed = true;
    } catch (PDOException $e) {
        $error = 'Het dossier kon niet worden afgesloten. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$helper = Helper::getById($helperId);

// Bestaat deze pechverhelper niet, dan tonen we de foutpagina (404) en stoppen we hier
if (!$helper) {
    include __DIR__ . '/fout.php';
    exit;
}

// De lopende oproep (onderweg of bezig) uit de database. Klant en voertuig ziet alleen wie de oproep aanvaardde.
$call = Helper::getActiveCall($helperId);

// Geen lopende oproep en niets te melden: terug naar de inbox
if (!$call && !$callClosed && !isset($error)) {
    header('Location: inbox.php');
    exit;
}

if ($call) {
    $isAtCustomer = $call['status'] === 'bezig';

    // De labels bij de codes van calls.breakdown_type en calls.status staan in Call
    $callTitle = Call::getBreakdownTypeLabel($call['breakdown_type']);
    $statusLabel = Call::getStatusLabel($call['status']);

    $customerName = $call['customer_first_name'] . ' ' . $call['customer_last_name'];
    $minutesSinceCall = Call::getMinutesSince($call['created_at']);
    $locationText = Call::getLocationText($call);

    // Bezig: het uur van aankomst, anders het uur van aanvaarden (via Format, nooit zelf een formaat typen)
    if ($isAtCustomer && $call['arrived_at'] !== null) {
        $counterDateTime = $call['arrived_at'];
        $counterLabel = 'aangekomen om';
    } else {
        $counterDateTime = $call['accepted_at'];
        $counterLabel = 'geaccepteerd om';
    }

    // Een beschrijving is optioneel (K05)
    $description = $call['description'];
    if ($description === null || trim($description) === '') {
        $description = 'De klant gaf geen beschrijving.';
    }

    // Codes zoals vehicle_types.vehicle_type in database/schema.sql
    $vehicleTypeLabels = Helper::getVehicleTypeLabels();
    $vehicleDetails = [
        'Nummerplaat' => $call['license_plate'],
        'Soort' => $vehicleTypeLabels[$call['vehicle_type']],
        'Bouwjaar' => $call['build_year'],
    ];

    // Jouw laatste locatie voor de kaart, of leeg als die er (nog) niet is
    $helperLat = '';
    $helperLng = '';
    if ($helper['current_lat'] !== null && $helper['current_lng'] !== null) {
        $helperLat = $helper['current_lat'];
        $helperLng = $helper['current_lng'];
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Mijn oproep</title>
    <link rel="stylesheet" href="../css/main.css">
    <?php if ($call): ?>
        <link rel="stylesheet" href="../js/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php if ($call): ?>
            <div class="pechverhelper-oproep">
                <section class="pechverhelper-oproep__details">
                    <span class="badge badge--<?php echo htmlspecialchars($call['status'], ENT_QUOTES, 'UTF-8'); ?> pechverhelper-oproep__status"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    <h1><?php echo htmlspecialchars($callTitle, ENT_QUOTES, 'UTF-8'); ?></h1>

                    <div class="pechverhelper-oproep__counters">
                        <div class="counter-tile">
                            <p class="counter-tile__value"><time datetime="<?php echo htmlspecialchars($counterDateTime, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(Format::time($counterDateTime), ENT_QUOTES, 'UTF-8'); ?></time></p>
                            <p class="counter-tile__label"><?php echo htmlspecialchars($counterLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="counter-tile">
                            <p class="counter-tile__value"><?php echo htmlspecialchars($minutesSinceCall, ENT_QUOTES, 'UTF-8'); ?> min</p>
                            <p class="counter-tile__label">sinds de oproep</p>
                        </div>
                    </div>

                    <?php if ($isAtCustomer): ?>
                        <div class="alert alert--info" role="status">
                            <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                            <p class="alert__text">Je bent bij de klant. Sluit het dossier af zodra je klaar bent.</p>
                        </div>
                    <?php endif; ?>

                    <!-- js/pechverhelper/oproep-kaart.js toont hier de kaart met de locaties uit de data-attributen -->
                    <div class="map pechverhelper-oproep__map" id="call-map" role="img" aria-label="Kaart met jouw locatie en die van de klant"
                         data-customer-lat="<?php echo htmlspecialchars($call['latitude'], ENT_QUOTES, 'UTF-8'); ?>"
                         data-customer-lng="<?php echo htmlspecialchars($call['longitude'], ENT_QUOTES, 'UTF-8'); ?>"
                         data-helper-lat="<?php echo htmlspecialchars($helperLat, ENT_QUOTES, 'UTF-8'); ?>"
                         data-helper-lng="<?php echo htmlspecialchars($helperLng, ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="map__text">Kaart laden…</p>
                    </div>

                    <section class="card">
                        <h2 class="card__label">Klant</h2>
                        <p class="card__title"><?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <!-- Telefoon van de oproep, niet per se die van het account (calls.contact_phone) -->
                        <p class="card__text">Telefoon voor deze oproep</p>
                        <p class="card__body"><?php echo htmlspecialchars($call['contact_phone'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <a class="button button--secondary button--large" href="tel:<?php echo htmlspecialchars($call['contact_phone'], ENT_QUOTES, 'UTF-8'); ?>">Bel <?php echo htmlspecialchars($call['customer_first_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                    </section>

                    <section class="card">
                        <h2 class="card__label">Locatie</h2>
                        <p class="card__title"><?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?></p>
                    </section>

                    <section class="card">
                        <h2 class="card__label">Beschrijving van de klant</h2>
                        <p class="card__body"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></p>
                    </section>

                    <section class="card">
                        <h2 class="card__label">Voertuig</h2>
                        <dl class="summary summary--plain">
                            <?php foreach ($vehicleDetails as $label => $value): ?>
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

                    <?php if (isset($error)): ?>
                        <div class="alert alert--error" role="alert">
                            <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                            <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Assignment::closeCall() controleert alles opnieuw op de server, ook een tweede klik -->
                    <form class="pechverhelper-oproep__form" action="oproep.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($call['call_id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--primary button--large" type="submit" name="close_status" value="opgelost">Opgelost</button>
                    </form>

                    <a class="button button--secondary button--large" href="afsluiten.php">Doorverwezen naar garage</a>

                    <p class="note note--small">Je kunt een aanvaarde oproep niet annuleren. Alleen de klant kan annuleren, zolang niemand de oproep heeft aangenomen.</p>
                </section>
            </div>
        <?php else: ?>
            <!-- Geen lopende oproep meer: na een tweede klik (V06c) of een fout -->
            <div class="pechverhelper-oproep">
                <h1>Mijn oproep</h1>

                <?php if (isset($error)): ?>
                    <div class="alert alert--error" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Deze oproep is al afgesloten. Er is niets dubbel aangerekend.</p>
                    </div>
                <?php endif; ?>

                <a class="button button--primary button--large" href="inbox.php">Naar mijn inbox</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <?php if ($call): ?>
        <!-- Onderweg deelt locatie.js je locatie (nodig voor automatisch Bezig binnen ±100 m) en blijft het scherm aan -->
        <input type="hidden" id="csrf-token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <script src="../js/pechverhelper/locatie.js"></script>
        <!-- De kaart: eerst Leaflet en kaart.js (van Brozy), dan het script van deze pagina -->
        <script src="../js/leaflet/leaflet.js"></script>
        <script src="../js/kaart.js"></script>
        <script src="../js/pechverhelper/oproep-kaart.js"></script>
    <?php endif; ?>
</body>
</html>
