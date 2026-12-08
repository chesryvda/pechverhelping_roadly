<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Eerste aanmelding';
$headerBackPage = 'nieuw-wachtwoord.php';

// Nepdata: later haalt een klasse de voertuigtypes uit de tabel vehicle_types.
// Codes zoals vehicle_types.vehicle_type in database/schema.sql
$vehicleTypeLabels = [
    'motorfiets' => 'Motorfiets',
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen',
    'camper' => 'Camper',
];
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

            <form class="form__fields" action="profiel-aanvullen.php" method="post">
                <div class="input">
                    <label class="input__label" for="first-name">Voornaam</label>
                    <div class="input__box">
                        <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="last-name">Familienaam</label>
                    <div class="input__box">
                        <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="region">Werkregio (postcode)</label>
                    <div class="input__box">
                        <input class="input__control" id="region" name="region" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{4}" maxlength="4" aria-describedby="region-help" required>
                    </div>
                    <p class="input__hint" id="region-help">Je ziet oproepen in en rond deze regio.</p>
                </div>

                <!-- Minstens één aanvinken kan HTML niet afdwingen: later controleert een klasse dat op de server -->
                <fieldset class="choice-tile-group" aria-describedby="vehicle-types-help">
                    <legend class="choice-tile-group__legend">Welke voertuigen kan je vervoeren?</legend>

                    <?php foreach ($vehicleTypeLabels as $vehicleType => $label): ?>
                        <label class="choice-tile">
                            <input class="choice-tile__input" type="checkbox" name="vehicle_types[]" value="<?php echo htmlspecialchars($vehicleType, ENT_QUOTES, 'UTF-8'); ?>">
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
