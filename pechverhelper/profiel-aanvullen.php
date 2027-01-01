<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Eerste aanmelding';
$headerBackPage = 'nieuw-wachtwoord.php';

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

$helper = Helper::getById($helperId);

// Bestaat deze pechverhelper niet, dan tonen we de foutpagina (404) en stoppen we hier
if (!$helper) {
    include __DIR__ . '/fout.php';
    exit;
}

// Wat in het formulier staat: de admin vulde de naam al in bij het aanmaken van het account
$firstName = $helper['first_name'];
$lastName = $helper['last_name'];
$checkedVehicleTypes = Helper::getVehicleTypes($helperId);

if (!empty($_POST)) {
    // Na een fout blijft staan wat de pechverhelper ingevuld en aangevinkt had
    $firstName = '';
    if (isset($_POST['first_name'])) {
        $firstName = $_POST['first_name'];
    }
    $lastName = '';
    if (isset($_POST['last_name'])) {
        $lastName = $_POST['last_name'];
    }
    $checkedVehicleTypes = [];
    if (isset($_POST['vehicle_types'])) {
        $checkedVehicleTypes = $_POST['vehicle_types'];
    }

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $helperToUpdate = new Helper();
        $helperToUpdate->setId($helperId);
        $helperToUpdate->setFirstName($firstName);
        $helperToUpdate->setLastName($lastName);
        $helperToUpdate->setSelectedVehicleTypes($checkedVehicleTypes);
        $helperToUpdate->update();

        header('Location: inbox.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Je gegevens konden niet worden opgeslagen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Codes zoals vehicle_types.vehicle_type in database/schema.sql
$vehicleTypeLabels = Helper::getVehicleTypeLabels();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Over jou</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <div class="progress">
                <p class="progress__label">Stap 2 van 2</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                </div>
            </div>

            <h1>Over jou</h1>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="profiel-aanvullen.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="input">
                    <label class="input__label" for="first-name">Voornaam</label>
                    <div class="input__box">
                        <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" value="<?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="last-name">Familienaam</label>
                    <div class="input__box">
                        <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" value="<?php echo htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <!-- Minstens één aanvinken kan HTML niet afdwingen: Helper::setSelectedVehicleTypes() controleert dat op de server -->
                <fieldset class="choice-tile-group" aria-describedby="vehicle-types-help">
                    <legend class="choice-tile-group__legend">Welke voertuigen kan je vervoeren?</legend>

                    <?php foreach ($vehicleTypeLabels as $vehicleType => $label): ?>
                        <label class="choice-tile">
                            <input class="choice-tile__input" type="checkbox" name="vehicle_types[]" value="<?php echo htmlspecialchars($vehicleType, ENT_QUOTES, 'UTF-8'); ?>"<?php if (in_array($vehicleType, $checkedVehicleTypes, true)) echo ' checked'; ?>>
                            <span class="choice-tile__label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="input__hint" id="vehicle-types-help">Vink alles aan wat je kan vervoeren, minstens één. Je krijgt alleen oproepen voor deze types.</p>

                <button class="button button--primary button--large" type="submit">Opslaan en starten</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
