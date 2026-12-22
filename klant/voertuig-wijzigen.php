<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../classes/Models/Vehicle.php';
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Voertuig wijzigen';
$headerBackPage = 'abonnement.php';

// Tijdelijk: later uit de sessie na het aanmelden (G-01)
$customerId = 1;

$vehicleTypes = Vehicle::getVehicleTypes();
$vehicle = false;
$error = '';
$blockMessage = '';
$successMessage = '';
$nextChangeDate = '';

try {
    // Welke auto: bij versturen uit het formulier, anders uit de URL, en zonder id de eerste auto van de klant
    if (!empty($_POST)) {
        $vehicle = Vehicle::getById($_POST['vehicle_id'], $customerId);
    } elseif (isset($_GET['vehicle_id'])) {
        $vehicle = Vehicle::getById($_GET['vehicle_id'], $customerId);
    } else {
        $vehicle = Vehicle::getFirstByCustomerId($customerId);
    }

    if (!$vehicle) {
        throw new Exception('Dit voertuig werd niet gevonden.');
    }

    $subscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
    if ($subscription) {
        $nextChangeDate = Vehicle::getNextChangeDate($subscription['end_date']);
    }

    // Net opgeslagen: de melding één keer tonen en meteen uit de sessie halen
    if (empty($_POST) && isset($_SESSION['vehicle_saved']) && $_SESSION['vehicle_saved'] == $vehicle['vehicle_id']) {
        unset($_SESSION['vehicle_saved']);
        $successMessage = 'Je voertuig is gewijzigd.';
    } else {
        $blockMessage = Vehicle::getBlockReason($vehicle['vehicle_id']);
    }

    if (!empty($_POST) && $blockMessage === '') {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer opnieuw.');
        }

        $updatedVehicle = new Vehicle();
        $updatedVehicle->setId($vehicle['vehicle_id']);
        $updatedVehicle->setCustomerId($customerId);
        $updatedVehicle->setSubscriptionId($subscription['subscription_id']);
        $updatedVehicle->setLicensePlate($_POST['license_plate']);
        $updatedVehicle->setVehicleType($_POST['vehicle_type']);
        $updatedVehicle->setBuildYear($_POST['build_year']);
        $updatedVehicle->update();

        $_SESSION['vehicle_saved'] = $vehicle['vehicle_id'];
        header('Location: voertuig-wijzigen.php?vehicle_id=' . $vehicle['vehicle_id']);
        exit;
    }
} catch (PDOException $e) {
    // Databasefout: toon de technische melding niet aan de klant
    error_log('voertuig-wijzigen.php: ' . $e->getMessage());
    $vehicle = false;
    $blockMessage = '';
    $error = 'Er ging iets mis. Probeer later opnieuw.';
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Na een fout toont het formulier wat de klant typte, anders wat in de database staat
if (!empty($_POST)) {
    $formValues = $_POST;
} elseif ($vehicle) {
    $formValues = $vehicle;
}

$showForm = $vehicle && $blockMessage === '' && $successMessage === '';
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voertuig wijzigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="vehicle-title">
            <h1 id="vehicle-title">Voertuig wijzigen</h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="form__fields">
                    <div class="input">
                        <label class="input__label" for="license-plate">Nummerplaat</label>
                        <div class="input__box input__box--success">
                            <input class="input__control" id="license-plate" type="text" value="<?php echo htmlspecialchars($formValues['license_plate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" readonly>
                        </div>
                        <p class="input__hint input__hint--success" id="license-plate-hint">
                            <img class="input__hint-icon" src="../assets/icons/alert-success.svg" alt="" width="16" height="16">
                            Nummerplaat is vrij.
                        </p>
                    </div>
                    <a class="button button--secondary form__button" href="abonnement.php">Terug naar abonnement</a>
                </div>
            <?php endif; ?>

            <?php if ($blockMessage !== ''): ?>
                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($blockMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!$showForm && $successMessage === ''): ?>
                <a class="button button--secondary form__button" href="abonnement.php">Terug naar abonnement</a>
            <?php endif; ?>

            <?php if ($showForm): ?>
                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je kunt je voertuig 1 keer per periode wijzigen. Daarna kan het pas weer vanaf <?php echo htmlspecialchars($nextChangeDate, ENT_QUOTES, 'UTF-8'); ?>.</p>
                </div>

                <form class="form__fields" action="voertuig-wijzigen.php" method="post">
                    <input type="hidden" name="vehicle_id" value="<?php echo htmlspecialchars($vehicle['vehicle_id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="input">
                        <label class="input__label" for="license-plate">Nieuwe nummerplaat</label>
                        <div class="input__box">
                            <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['license_plate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                        </div>
                        <p class="input__hint" id="license-plate-hint">Zoals op je inschrijvingsbewijs.</p>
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

                    <button class="button button--primary form__button" type="submit">Voertuig opslaan</button>
                    <a class="button button--secondary form__button" href="abonnement.php">Annuleren</a>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
