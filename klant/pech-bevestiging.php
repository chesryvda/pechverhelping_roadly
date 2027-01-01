<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;
use Roadly\Models\Call;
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
$headerBackPage = 'pech-melden.php';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

// pech-melden.php zet de gecontroleerde gegevens in de sessie. Zonder die gegevens is er niets te bevestigen.
if (!isset($_SESSION['pending_call'])) {
    header('Location: pech-melden.php');
    exit;
}
$pendingCall = $_SESSION['pending_call'];

$callsIncluded = Call::getFreeCallsPerPeriod();
$callNumber = 0;
$extraCallsUsed = 0;
$error = '';

try {
    // Een factuur die te laat is: eerst betalen (PRD K2)
    $overdueInvoice = Invoice::getOldestOverdue($customerId);
    if ($overdueInvoice) {
        unset($_SESSION['pending_call']);
        header('Location: betalen.php?factuur=' . (int)$overdueInvoice['invoice_id']);
        exit;
    }

    // getById() zoekt het voertuig alleen bij deze klant: een id van een andere klant geeft false
    $vehicle = Vehicle::getById($pendingCall['vehicle_id'], $customerId);
    if (!$vehicle) {
        unset($_SESSION['pending_call']);
        header('Location: fout.php');
        exit;
    }

    // De server kijkt alles opnieuw na: intussen kan er al een oproep lopen, het abonnement gestopt zijn
    // of de oproep geen extra oproep meer zijn. Dan toont pech-melden.php de juiste melding of het formulier.
    $subscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
    if (Call::getBlockReason($vehicle['vehicle_id']) !== '' || !Call::isExtraCall($subscription['subscription_id'])) {
        unset($_SESSION['pending_call']);
        header('Location: pech-melden.php?vehicle_id=' . urlencode($vehicle['vehicle_id']));
        exit;
    }

    $callNumber = Call::getCallNumber($subscription['subscription_id']);
    $extraCallsUsed = Call::getExtraCallsUsed($subscription['subscription_id']);

    if (!empty($_POST)) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer opnieuw.');
        }

        // Abonnement, nummerplaat en prijs komen van de server, nooit uit het formulier
        $call = new Call();
        $call->setSubscriptionId($subscription['subscription_id']);
        $call->setLicensePlate($vehicle['license_plate']);
        $call->setBreakdownType($pendingCall['breakdown_type']);
        $call->setDescription($pendingCall['description']);
        $call->setContactPhone($pendingCall['contact_phone']);
        $call->setLatitude($pendingCall['latitude']);
        $call->setLongitude($pendingCall['longitude']);
        $call->setStreet($pendingCall['street']);
        $call->setPostalCode($pendingCall['postal_code']);
        $call->setCity($pendingCall['city']);
        $call->setLocationDetail($pendingCall['location_detail']);
        $call->setExtraFee(Price::getExtraCallPrice());
        $call->save();

        unset($_SESSION['pending_call']);
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('pech-bevestiging.php: ' . $e->getMessage());
    $error = 'Je oproep kon niet worden verstuurd. Probeer opnieuw of bel Roadly.';
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Vaste prijs van een extra oproep uit Price, opgemaakt met Format
$cost = [
    'priceExclVat' => Format::money(Price::getExtraCallPrice()),
    'vat' => Format::money(Price::getVat(Price::getExtraCallPrice())),
    'total' => Format::money(Price::withVat(Price::getExtraCallPrice())),
];

$usedText = 'Je ' . $callsIncluded . ' inbegrepen oproepen zijn gebruikt.';
if ($extraCallsUsed > 0) {
    $usedText = 'Je ' . $callsIncluded . ' inbegrepen oproepen en ' . $extraCallsUsed . ' extra ' . ($extraCallsUsed == 1 ? 'oproep' : 'oproepen') . ' zijn gebruikt. Ook deze oproep is een extra oproep.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Extra oproep bevestigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="confirm-title">
            <?php if ($callNumber > 0): ?>
                <h1 id="confirm-title">Dit is je <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?>e oproep in deze periode</h1>
            <?php else: ?>
                <h1 id="confirm-title">Extra oproep bevestigen</h1>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <p><?php echo htmlspecialchars($usedText, ENT_QUOTES, 'UTF-8'); ?> De factuur van deze oproep vind je bij Abonnement, onder Facturen.</p>

            <dl class="summary summary--outline">
                <div class="summary__row">
                    <dt class="summary__label">Extra oproep</dt>
                    <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($cost['priceExclVat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">btw <?php echo htmlspecialchars(Price::getVatPercentage(), ENT_QUOTES, 'UTF-8'); ?>%</dt>
                    <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($cost['vat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label summary__label--strong">Totaal</dt>
                    <dd class="summary__value"><?php echo htmlspecialchars($cost['total'], ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
            </dl>

            <p class="note note--primary" id="confirm-note">Annuleer je voor een pechverhelper je oproep aanneemt, dan betaal je niets.</p>

            <!-- Pas hier komt de extra oproep in de database. De prijs zit niet in het formulier. -->
            <form class="form__fields" action="pech-bevestiging.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button class="emergency-button" type="submit" name="action" value="confirm-extra-call" aria-describedby="confirm-note">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Toch pech melden
                </button>
            </form>
            <a class="button button--secondary form__button" href="dashboard.php">Terug naar mijn dashboard</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
