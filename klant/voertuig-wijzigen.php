<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../classes/Csrf.php';
require_once __DIR__ . '/../classes/Models/Vehicle.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Voertuig wijzigen';
$headerBackPage = 'abonnement.php';

// Tijdelijk: later uit de sessie na het aanmelden (G-01)
$customerId = 1;

$csrf = new Csrf();
$vehicle = new Vehicle($customerId);

$vehicleTypes = $vehicle->getVehicleTypes();
$formValues = ['licensePlate' => '', 'vehicleType' => 'personenwagen', 'buildYear' => ''];
$nextChangeDate = '';
$licensePlateError = '';
$vehicleTypeError = '';
$buildYearError = '';
$licensePlateIsFree = false;
$errorMessage = '';
$blockMessage = '';
$successMessage = '';

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Lukt de database niet, dan geen technische fout op het scherm: alleen in het serverlog
try {
    // Welke auto: bij POST uit het formulier (verplicht), anders uit de URL (zonder id: de eerste auto)
    $vehicleFound = false;
    if ($isPost) {
        $requestedVehicleId = '';
        if (isset($_POST['vehicle_id'])) {
            $requestedVehicleId = $_POST['vehicle_id'];
        }
        if ($requestedVehicleId !== '') {
            $vehicleFound = $vehicle->loadForCustomer($requestedVehicleId);
        }
    } else {
        $requestedVehicleId = null;
        if (isset($_GET['vehicle_id'])) {
            $requestedVehicleId = $_GET['vehicle_id'];
        }
        $vehicleFound = $vehicle->loadForCustomer($requestedVehicleId);
    }

    // Eenmalige melding na het opslaan: meteen uit de sessie, zodat ze bij vernieuwen niet terugkomt
    $savedVehicleId = null;
    if (isset($_SESSION['vehicle_saved'])) {
        $savedVehicleId = $_SESSION['vehicle_saved'];
        unset($_SESSION['vehicle_saved']);
    }

    if (!$vehicleFound) {
        $errorMessage = 'Dit voertuig werd niet gevonden.';
    } else {
        $formValues = $vehicle->getFormValues();
        $nextChangeDate = $vehicle->getNextChangeDate();

        if (!$isPost && $savedVehicleId === $vehicle->getVehicleId()) {
            $successMessage = 'Je voertuig is gewijzigd.';
            $licensePlateIsFree = true;
        } else {
            $blockMessage = $vehicle->getBlockReason();
        }

        if ($isPost && $blockMessage === '') {
            $postedToken = '';
            if (isset($_POST['csrf_token'])) {
                $postedToken = $_POST['csrf_token'];
            }

            if (!$csrf->isValid($postedToken)) {
                $errorMessage = 'Je sessie is verlopen. Probeer opnieuw.';
            } else {
                $postedLicensePlate = '';
                if (isset($_POST['license_plate'])) {
                    $postedLicensePlate = $_POST['license_plate'];
                }
                $postedVehicleType = '';
                if (isset($_POST['vehicle_type'])) {
                    $postedVehicleType = $_POST['vehicle_type'];
                }
                $postedBuildYear = '';
                if (isset($_POST['build_year'])) {
                    $postedBuildYear = $_POST['build_year'];
                }

                $vehicle->setLicensePlate($postedLicensePlate);
                $vehicle->setVehicleType($postedVehicleType);
                $vehicle->setBuildYear($postedBuildYear);

                // De klant ziet wat hij typte, ook als er een fout is
                $formValues = $vehicle->getFormValues();
                $errors = $vehicle->validate();

                if (isset($errors['licensePlate'])) {
                    $licensePlateError = $errors['licensePlate'];
                }
                if (isset($errors['vehicleType'])) {
                    $vehicleTypeError = $errors['vehicleType'];
                }
                if (isset($errors['buildYear'])) {
                    $buildYearError = $errors['buildYear'];
                }

                if (empty($errors)) {
                    if ($vehicle->save()) {
                        $_SESSION['vehicle_saved'] = $vehicle->getVehicleId();
                        header('Location: voertuig-wijzigen.php?vehicle_id=' . $vehicle->getVehicleId());
                        exit;
                    }
                    $errorMessage = 'Opslaan is niet gelukt. Probeer later opnieuw.';
                }
            }
        }
    }
} catch (PDOException $exception) {
    error_log('voertuig-wijzigen.php: ' . $exception->getMessage());
    $vehicleFound = false;
    $blockMessage = '';
    $successMessage = '';
    $errorMessage = 'Er ging iets mis. Probeer later opnieuw.';
}

$showForm = $vehicleFound && $blockMessage === '' && $successMessage === '';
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

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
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
                            <input class="input__control" id="license-plate" type="text" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" readonly>
                        </div>
                        <?php if ($licensePlateIsFree): ?>
                            <p class="input__hint input__hint--success" id="license-plate-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-success.svg" alt="" width="16" height="16">
                                Nummerplaat is vrij.
                            </p>
                        <?php endif; ?>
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
                    <input type="hidden" name="vehicle_id" value="<?php echo htmlspecialchars((string) $vehicle->getVehicleId(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf->getToken(), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="input">
                        <label class="input__label" for="license-plate">Nieuwe nummerplaat</label>
                        <?php if ($licensePlateError !== ''): ?>
                            <div class="input__box input__box--error">
                                <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="license-plate-hint" required>
                            </div>
                            <p class="input__hint input__hint--error" id="license-plate-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                <?php echo htmlspecialchars($licensePlateError, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php else: ?>
                            <div class="input__box">
                                <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                            </div>
                            <p class="input__hint" id="license-plate-hint">Zoals op je inschrijvingsbewijs.</p>
                        <?php endif; ?>
                    </div>

                    <div class="input">
                        <label class="input__label" for="vehicle-type">Type voertuig</label>
                        <div class="input__box input__box--select<?php if ($vehicleTypeError !== '') echo ' input__box--error'; ?>">
                            <select class="input__control input__control--select" id="vehicle-type" name="vehicle_type"<?php if ($vehicleTypeError !== '') echo ' aria-invalid="true" aria-describedby="vehicle-type-hint"'; ?> required>
                                <?php foreach ($vehicleTypes as $value => $label): ?>
                                    <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['vehicleType'] === $value) echo ' selected'; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($vehicleTypeError !== ''): ?>
                            <p class="input__hint input__hint--error" id="vehicle-type-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                <?php echo htmlspecialchars($vehicleTypeError, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="input">
                        <label class="input__label" for="build-year">Bouwjaar</label>
                        <?php if ($buildYearError !== ''): ?>
                            <div class="input__box input__box--error">
                                <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo htmlspecialchars($formValues['buildYear'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="build-year-hint" required>
                            </div>
                            <p class="input__hint input__hint--error" id="build-year-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                <?php echo htmlspecialchars($buildYearError, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php else: ?>
                            <div class="input__box">
                                <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo htmlspecialchars($formValues['buildYear'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="build-year-hint" required>
                            </div>
                            <p class="input__hint" id="build-year-hint">4 cijfers, bijvoorbeeld 2021.</p>
                        <?php endif; ?>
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
