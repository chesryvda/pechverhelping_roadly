<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Vehicle;
use Roadly\Format;
use Roadly\Price;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Word klant';
$headerBackPage = 'registratie-gegevens.php';

// Zonder de gegevens van stap 1 kan de klant hier niet verder
if (!isset($_SESSION['registration_customer'])) {
    header('Location: registratie-gegevens.php');
    exit;
}

$error = '';
$vehicleTypes = Vehicle::getVehicleTypes();

// Er is maar één abonnement: 1 auto, 1 jaar (PRD Lidmaatschap). Plus en Gezin zijn geschrapt (beslissing 06/12).
// Vaste prijzen uit Price, opgemaakt met Format
$plan = [
    'name' => 'Roadly Basis',
    'price' => Format::moneyWithoutCents(Price::withVat(Price::getSubscriptionPrice())) . ' per jaar',
    'description' => '1 voertuig, 1 jaar. 3 oproepen per periode, daarna ' . Format::money(Price::withVat(Price::getExtraCallPrice())) . ' per oproep. Prijzen met btw.',
];

// Eerste bezoek: alleen het type voertuig is al gekozen
$formValues = ['license_plate' => '', 'vehicle_type' => 'personenwagen', 'build_year' => ''];

// De klant komt terug van stap 3: toon wat hij al invulde
if (isset($_SESSION['registration_vehicle'])) {
    $vehicle = $_SESSION['registration_vehicle'];
    $formValues = [
        'license_plate' => $vehicle->getLicensePlate(),
        'vehicle_type' => $vehicle->getVehicleType(),
        'build_year' => $vehicle->getBuildYear(),
    ];
}

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $vehicle = new Vehicle();
        $vehicle->setLicensePlate($_POST['license_plate']);
        $vehicle->setVehicleType($_POST['vehicle_type']);
        $vehicle->setBuildYear($_POST['build_year']);

        // Nog niet opslaan: het voertuig heeft een klant nodig, en die bestaat pas na stap 3
        $_SESSION['registration_vehicle'] = $vehicle;

        header('Location: registratie-betalen.php');
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        $error = 'Je voertuig kon niet worden gecontroleerd. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // Fout: toon wat de klant net invulde
    $formValues = $_POST;
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="plan-title">
            <div class="progress">
                <p class="progress__label">Stap 2 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1 id="plan-title">Je abonnement</h1>
            <p class="note">Alle velden zijn verplicht, tenzij anders vermeld.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields form__fields--compact" action="registratie-abonnement.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="card">
                    <div class="card__header">
                        <p class="card__title"><?php echo htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="card__meta"><?php echo htmlspecialchars($plan['price'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <p class="card__text"><?php echo htmlspecialchars($plan['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <p class="form__text">Je abonnement loopt 1 jaar en verlengt niet automatisch. Ongebruikte oproepen vervallen aan het einde van elke periode.</p>

                <h2>Je voertuig</h2>

                <div class="input">
                    <label class="input__label" for="license-plate">Nummerplaat</label>
                    <div class="input__box">
                        <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" placeholder="1-ABC-234" value="<?php echo htmlspecialchars($formValues['license_plate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                    </div>
                    <p class="input__hint" id="license-plate-hint">Typ cijfers en letters, de streepjes komen er vanzelf bij. 1 nummerplaat per abonnement. Je kunt ze 1 keer per periode wijzigen.</p>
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

                <button class="button button--primary form__button" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="../js/invoer-opmaak.js"></script>
</body>
</html>
