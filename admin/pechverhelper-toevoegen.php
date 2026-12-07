<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later zet de klasse dit op true als het bedrijfs-e-mailadres al bestaat.
$emailInUse = false;
// $emailInUse = true; // Haal // weg om de foutstaat A06b te zien

// Na een fout toont het formulier de ingevulde waarden opnieuw, anders zijn de velden leeg.
$formValues = ['firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'region' => ''];

if ($emailInUse) {
    $formValues = ['firstName' => 'Lien', 'lastName' => 'Wouters', 'email' => 'lien.wouters@roadly.be', 'phone' => '09 123 45 70', 'region' => '9300'];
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

                <div class="alert alert--info" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                    <p class="alert__text">Na het aanmaken krijgt de pechverhelper een welkomstmail met het tijdelijke wachtwoord firstLogin. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Account aanmaken</button>
                <a class="button button--secondary form__button" href="pechverhelpers.php">Annuleren</a>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
