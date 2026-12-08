<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Voertuig wijzigen';
$headerBackPage = 'abonnement.php';

// Nepdata: later controleert een klasse of de nummerplaat nog vrij is en slaat ze het voertuig op.
// Toestanden:
//   'leeg'       eerste keer op de pagina, de velden zijn leeg (niet in Figma)
//   'vrij'       K11b  de nummerplaat is nog vrij
//   'in-gebruik' K11f  de nummerplaat hoort al bij een ander abonnement
$vehicleState = 'leeg';

$nextChangeDate = '14/03/2027';

$vehicleTypes = [
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen tot 3,5 ton',
    'motorfiets' => 'Motorfiets',
    'camper' => 'Camper tot 3,5 ton',
];

$formValues = ['licensePlate' => '', 'vehicleType' => 'personenwagen', 'buildYear' => ''];
$licensePlateError = '';
$licensePlateIsFree = false;

if ($vehicleState !== 'leeg') {
    $formValues = ['licensePlate' => '2-XYZ-481', 'vehicleType' => 'personenwagen', 'buildYear' => '2021'];
}

if ($vehicleState === 'vrij') {
    $licensePlateIsFree = true;
}

if ($vehicleState === 'in-gebruik') {
    $licensePlateError = 'Deze nummerplaat hoort al bij een ander abonnement.';
}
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

            <div class="alert alert--info" role="status">
                <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                <p class="alert__text">Je kunt je voertuig 1 keer per periode wijzigen. Daarna kan het pas weer vanaf <?php echo htmlspecialchars($nextChangeDate, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>

            <!-- Verwerkt nog niets: later controleert een klasse de nummerplaat. Klopt alles, dan gaat de klant terug naar abonnement.php. -->
            <form class="form__fields" action="voertuig-wijzigen.php" method="post">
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
                    <?php elseif ($licensePlateIsFree): ?>
                        <div class="input__box input__box--success">
                            <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" value="<?php echo htmlspecialchars($formValues['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="license-plate-hint" required>
                        </div>
                        <p class="input__hint input__hint--success" id="license-plate-hint">
                            <img class="input__hint-icon" src="../assets/icons/alert-success.svg" alt="" width="16" height="16">
                            Nummerplaat is vrij.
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
                    <div class="input__box input__box--select">
                        <select class="input__control input__control--select" id="vehicle-type" name="vehicle_type" required>
                            <?php foreach ($vehicleTypes as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($formValues['vehicleType'] === $value) echo ' selected'; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="build-year">Bouwjaar</label>
                    <div class="input__box">
                        <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo htmlspecialchars($formValues['buildYear'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="build-year-hint" required>
                    </div>
                    <p class="input__hint" id="build-year-hint">4 cijfers, bijvoorbeeld 2021.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Voertuig opslaan</button>
                <a class="button button--secondary form__button" href="abonnement.php">Annuleren</a>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
