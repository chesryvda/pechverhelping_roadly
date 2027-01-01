<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Invoice;
use Roadly\Models\Subscription;
use Roadly\Models\Vehicle;
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Voertuig toevoegen';
$headerBackPage = 'abonnement.php';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

$vehicleTypes = Vehicle::getVehicleTypes();
$paymentMethods = [
    ['value' => 'now', 'name' => 'Nu betalen', 'description' => 'Je gaat naar de betaalpagina.'],
    ['value' => 'invoice', 'name' => 'Met factuur', 'description' => 'Betaal binnen 30 dagen. Daarna kun je geen pech melden tot de factuur betaald is.'],
];
$selectedMethod = 'now';
$message = '';
$error = '';

// Het voertuig blijft in de sessie tot het abonnement is opgeslagen, zoals bij het registreren
$vehicle = null;
if (isset($_SESSION['new_vehicle'])) {
    $vehicle = $_SESSION['new_vehicle'];
}
// Heeft het voertuig al een id, dan lukte een vorige poging maar half: alleen het abonnement ontbreekt nog
$isVehicleSaved = $vehicle !== null && $vehicle->getId() !== null;

try {
    $canAddVehicle = $isVehicleSaved || Vehicle::canAddForCustomer($customerId);
    $price = Subscription::getPriceForCustomer($customerId);
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('voertuig-toevoegen.php: ' . $e->getMessage());
    header('Location: fout.php');
    exit;
}

// Twee keer op de knop geklikt: de eerste klik sloeg alles al op
if (!empty($_POST) && !$canAddVehicle && isset($_SESSION['vehicle_added'])) {
    header('Location: abonnement.php');
    exit;
}

// De klant klikte op de betaalpagina op Annuleren
if (isset($_GET['betaling']) && $_GET['betaling'] === 'geannuleerd') {
    $message = 'We hebben nog geen betaling ontvangen. Probeer opnieuw of kies Met factuur.';
}

if (!empty($_POST) && $canAddVehicle) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // "action" komt alleen van de knop Betalen op betalen.php
        $isPaid = isset($_POST['action']) && $_POST['action'] === 'pay';

        if ($isPaid) {
            if ($vehicle === null) {
                throw new Exception('Vul eerst de gegevens van je voertuig in.');
            }
            $paymentMethod = 'now';
        } else {
            // De setter controleert de betaalwijze, voor er iets wordt opgeslagen
            $invoiceCheck = new Invoice();
            $invoiceCheck->setPaymentMethod(isset($_POST['payment_method']) ? $_POST['payment_method'] : '');
            $paymentMethod = $invoiceCheck->getPaymentMethod();

            if (!$isVehicleSaved) {
                $vehicle = new Vehicle();
                $vehicle->setCustomerId($customerId);
                $vehicle->setLicensePlate($_POST['license_plate']);
                $vehicle->setVehicleType($_POST['vehicle_type']);
                $vehicle->setBuildYear($_POST['build_year']);
                $_SESSION['new_vehicle'] = $vehicle;
            }
        }

        // Nu betalen: eerst naar de betaalpagina, er wordt nog niets opgeslagen
        if ($paymentMethod === 'now' && !$isPaid) {
            header('Location: betalen.php?voertuig=nieuw');
            exit;
        }

        // Opnieuw controleren: iemand anders kan deze nummerplaat intussen gebruikt hebben
        $vehicle->setLicensePlate($vehicle->getLicensePlate());

        if ($vehicle->getId() === null) {
            $vehicle->save();
        }

        $paidAt = null;
        if ($isPaid) {
            $paidAt = date('Y-m-d H:i:s');
        }
        Subscription::createWithInvoice($vehicle->getId(), $price, $paymentMethod, $paidAt);

        // Alles staat in de database. abonnement.php toont de melding één keer.
        unset($_SESSION['new_vehicle']);
        $_SESSION['vehicle_added'] = true;

        header('Location: abonnement.php');
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        error_log('voertuig-toevoegen.php: ' . $e->getMessage());
        $error = 'Je voertuig kon niet worden toegevoegd. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // Fout: de gekozen betaalwijze blijft aangeduid
    if (isset($_POST['payment_method'])) {
        $selectedMethod = $_POST['payment_method'];
    }
    $isVehicleSaved = $vehicle !== null && $vehicle->getId() !== null;
}

// Na een fout toont het formulier wat de klant typte. Komt hij terug van de betaalpagina, dan het voertuig uit de sessie.
$formValues = ['license_plate' => '', 'vehicle_type' => 'personenwagen', 'build_year' => ''];
if (isset($_POST['license_plate'])) {
    $formValues = $_POST;
} elseif ($vehicle !== null) {
    $formValues = [
        'license_plate' => $vehicle->getLicensePlate(),
        'vehicle_type' => $vehicle->getVehicleType(),
        'build_year' => $vehicle->getBuildYear(),
    ];
}

$hasDiscount = $price < Price::getSubscriptionPrice();
$regularPrice = Format::money(Price::withVat(Price::getSubscriptionPrice()));
$order = [
    'planName' => 'Roadly Basis, 1 jaar',
    'priceExclVat' => Format::money($price),
    'vat' => Format::money(Price::getVat($price)),
    'total' => Format::money(Price::withVat($price)),
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Tweede voertuig toevoegen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="add-vehicle-title">
            <h1 id="add-vehicle-title">Tweede voertuig toevoegen</h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php elseif ($message !== ''): ?>
                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!$canAddVehicle): ?>
                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je hebt al <?php echo htmlspecialchars(Vehicle::getMaxPerCustomer(), ENT_QUOTES, 'UTF-8'); ?> voertuigen. Meer kan niet met één account.</p>
                </div>
                <a class="button button--secondary form__button" href="abonnement.php">Terug naar abonnement</a>
            <?php else: ?>
            <!-- Met factuur: slaat alles op. Nu betalen: gaat eerst naar betalen.php. -->
            <form class="form__fields form__fields--compact" action="voertuig-toevoegen.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <?php if ($isVehicleSaved): ?>
                    <p class="form__text">Je voertuig <?php echo htmlspecialchars($vehicle->getLicensePlate(), ENT_QUOTES, 'UTF-8'); ?> is al bewaard. Kies alleen nog hoe je het abonnement betaalt.</p>
                <?php else: ?>
                    <p class="note">Alle velden zijn verplicht.</p>

                    <div class="input">
                        <label class="input__label" for="license-plate">Nummerplaat</label>
                        <div class="input__box">
                            <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" placeholder="1-ABC-234" value="<?php echo htmlspecialchars($formValues['license_plate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                        </div>
                        <p class="input__hint" id="license-plate-hint">Typ cijfers en letters, de streepjes komen er vanzelf bij. Je kunt ze 1 keer per periode wijzigen.</p>
                    </div>

                    <div class="input">
                        <label class="input__label" for="vehicle-type">Type voertuig</label>
                        <div class="input__box input__box--select">
                            <select class="input__control input__control--select" id="vehicle-type" name="vehicle_type" required>
                                <?php foreach ($vehicleTypes as $value => $label): ?>
                                    <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['vehicle_type'] === $value) echo ' selected'; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="build-year">Bouwjaar</label>
                        <div class="input__box">
                            <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo htmlspecialchars($formValues['build_year'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="build-year-hint" required>
                        </div>
                        <p class="input__hint" id="build-year-hint">4 cijfers, bijvoorbeeld 2021.</p>
                    </div>
                <?php endif; ?>

                <h2 id="payment-subtitle">Betalen</h2>
                <?php if ($hasDiscount): ?>
                    <p class="form__text">Je betaalt <?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?> in plaats van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?>, omdat je al een abonnement van <?php echo htmlspecialchars($regularPrice, ENT_QUOTES, 'UTF-8'); ?> hebt.</p>
                <?php endif; ?>

                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="payment-subtitle">
                    <?php foreach ($paymentMethods as $method): ?>
                        <label class="choice-card">
                            <input class="choice-card__input" type="radio" name="payment_method" value="<?php echo htmlspecialchars($method['value'], ENT_QUOTES, 'UTF-8'); ?>"<?php if ($selectedMethod === $method['value']) echo ' checked'; ?>>
                            <span class="choice-card__content">
                                <span class="choice-card__top">
                                    <span><?php echo htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </span>
                                <span class="choice-card__text"><?php echo htmlspecialchars($method['description'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <dl class="summary summary--subtle">
                    <div class="summary__row">
                        <dt class="summary__label"><?php echo htmlspecialchars($order['planName'], ENT_QUOTES, 'UTF-8'); ?></dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($order['priceExclVat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">btw <?php echo htmlspecialchars(Price::getVatPercentage(), ENT_QUOTES, 'UTF-8'); ?>%</dt>
                        <dd class="summary__value summary__value--regular"><?php echo htmlspecialchars($order['vat'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label summary__label--strong">Totaal</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($order['total'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <p class="form__text">Je abonnement loopt 1 jaar vanaf vandaag, met 3 eigen oproepen. Het is meteen actief, ook als je met een factuur betaalt.</p>

                <button class="button button--primary form__button" type="submit">Voertuig toevoegen</button>
                <a class="button button--secondary form__button" href="abonnement.php">Annuleren</a>
            </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="../js/invoer-opmaak.js"></script>
</body>
</html>
