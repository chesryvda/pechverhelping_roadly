<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Toestand van de pagina: het formulier, of de bevestiging met het tijdelijke wachtwoord (A).
$addHelperState = 'formulier';
// $addHelperState = 'aangemaakt'; // Haal // weg om de bevestiging met het tijdelijke wachtwoord te zien

// Nepdata: later zet de klasse dit op true als het bedrijfs-e-mailadres al bestaat.
$emailInUse = false;
// $emailInUse = true; // Haal // weg om de foutstaat A06b te zien

// Nepdata: later zet de klasse dit op true als er geen enkel voertuigtype is aangevinkt.
$vehicleTypesMissing = false;
// $vehicleTypesMissing = true; // Haal // weg om de foutstaat zonder voertuigtype te zien

// Nepdata: later komen de voertuigtypes uit de tabel vehicle_types. De sleutel is de code, de waarde het label.
$vehicleTypeLabels = [
    'motorfiets' => 'Motorfiets',
    'personenwagen' => 'Personenwagen',
    'bestelwagen' => 'Bestelwagen',
    'camper' => 'Camper',
];

// Na een fout toont het formulier de ingevulde waarden opnieuw, anders zijn de velden leeg.
// Geen veld voor employee_number: het systeem maakt het personeelsnummer later zelf aan.
$formValues = ['firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'region' => '', 'vehicleTypes' => []];

if ($emailInUse || $vehicleTypesMissing) {
    $formValues = ['firstName' => 'Lien', 'lastName' => 'Wouters', 'email' => 'lien.wouters@roadly.be', 'phone' => '09 123 45 70', 'region' => '9300', 'vehicleTypes' => ['personenwagen', 'bestelwagen']];
}
if ($vehicleTypesMissing) {
    $formValues['vehicleTypes'] = [];
}

// Nepdata: het nieuwe account na "Account aanmaken". Het wachtwoord is verzonnen;
// later maakt de klasse een willekeurig tijdelijk wachtwoord en bewaart ze alleen de hash.
// Later ook: header('Cache-Control: no-store'), zodat de terugknop het wachtwoord niet opnieuw toont.
$newHelper = [
    'name' => 'Lien Wouters',
    'email' => 'lien.wouters@roadly.be',
    'vehicleTypes' => ['personenwagen', 'bestelwagen'],
    'temporaryPassword' => 'K7m-Rq4x-T9pw',
];

$newHelperVehicleTypeNames = [];
foreach ($newHelper['vehicleTypes'] as $vehicleType) {
    $newHelperVehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelper toevoegen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php if ($addHelperState === 'aangemaakt'): ?>
            <!-- Het wachtwoord staat alleen in het antwoord op het formulier: niet in de URL en niet in een sessie -->
            <section class="form" aria-labelledby="created-title">
                <h1 id="created-title">Account aangemaakt</h1>

                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Het account van <?php echo htmlspecialchars($newHelper['name'], ENT_QUOTES, 'UTF-8'); ?> is klaar.</p>
                </div>

                <dl class="summary summary--outline">
                    <div class="summary__row">
                        <dt class="summary__label">Naam</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['name'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Bedrijfs-e-mail</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['email'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Voertuigtypes</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars(implode(', ', $newHelperVehicleTypeNames), ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Tijdelijk wachtwoord</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['temporaryPassword'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je ziet dit wachtwoord maar één keer. Geef het nu door aan de pechverhelper. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
                </div>

                <a class="button button--primary form__button" href="pechverhelpers.php">Naar pechverhelpers</a>
                <a class="button button--secondary form__button" href="pechverhelper-toevoegen.php">Nog een pechverhelper toevoegen</a>
            </section>
        <?php else: ?>
            <section class="form" aria-labelledby="add-helper-title">
                <h1 id="add-helper-title">Pechverhelper toevoegen</h1>
                <p class="note">Alle velden zijn verplicht.</p>

                <!-- Verwerkt nog niets: de klasse die het account aanmaakt komt later.
                     autocomplete="off": de admin vult gegevens van iemand anders in. -->
                <form class="form__fields" action="pechverhelper-toevoegen.php" method="post">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="off" value="<?php echo htmlspecialchars($formValues['firstName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="off" value="<?php echo htmlspecialchars($formValues['lastName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="email">Bedrijfs-e-mail</label>
                        <?php if ($emailInUse): ?>
                            <div class="input__box input__box--error">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint input__hint--error" id="email-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                Dit bedrijfs-e-mailadres is al in gebruik.
                            </p>
                        <?php else: ?>
                            <div class="input__box">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint" id="email-hint">Wordt de aanmeldnaam.</p>
                        <?php endif; ?>
                    </div>

                    <div class="input">
                        <label class="input__label" for="phone">Bedrijfstelefoon</label>
                        <div class="input__box">
                            <input class="input__control" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" value="<?php echo htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="region">Werkregio (postcode)</label>
                        <div class="input__box">
                            <input class="input__control" id="region" name="region" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" maxlength="4" autocomplete="off" value="<?php echo htmlspecialchars($formValues['region'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="region-hint" required>
                        </div>
                        <p class="input__hint" id="region-hint">Bijvoorbeeld 9300 voor Aalst.</p>
                    </div>

                    <!-- Minstens 1 voertuigtype: dat kan HTML niet afdwingen bij checkboxen, de klasse controleert het later -->
                    <fieldset class="checkbox-group"<?php if ($vehicleTypesMissing) echo ' aria-describedby="vehicle-types-hint"'; ?>>
                        <legend class="checkbox-group__legend">Voertuigtypes</legend>
                        <?php if ($vehicleTypesMissing): ?>
                            <p class="input__hint input__hint--error" id="vehicle-types-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                Kies minstens één voertuigtype.
                            </p>
                        <?php endif; ?>
                        <?php foreach ($vehicleTypeLabels as $vehicleType => $label): ?>
                            <label class="checkbox">
                                <input class="checkbox__input<?php if ($vehicleTypesMissing) echo ' checkbox__input--error'; ?>" type="checkbox" name="vehicle_types[]" value="<?php echo htmlspecialchars($vehicleType, ENT_QUOTES, 'UTF-8'); ?>"<?php if (in_array($vehicleType, $formValues['vehicleTypes'], true)) echo ' checked'; ?><?php if ($vehicleTypesMissing) echo ' aria-invalid="true"'; ?>>
                                <span class="checkbox__label<?php if ($vehicleTypesMissing) echo ' checkbox__label--error'; ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Na het aanmaken zie je één keer een tijdelijk wachtwoord. Geef het zelf door aan de pechverhelper. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
                    </div>

                    <button class="button button--primary form__button" type="submit">Account aanmaken</button>
                    <a class="button button--secondary form__button" href="pechverhelpers.php">Annuleren</a>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
