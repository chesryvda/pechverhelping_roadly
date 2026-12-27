<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Toestand van de pagina: het formulier, of de bevestiging met het tijdelijke wachtwoord.
$addAdminState = 'formulier';
// $addAdminState = 'aangemaakt'; // Haal // weg om de bevestiging met het tijdelijke wachtwoord te zien

// Nepdata: later zet de klasse dit op true als het e-mailadres al bestaat.
$emailInUse = false;
// $emailInUse = true; // Haal // weg om de foutstaat "e-mailadres al in gebruik" te zien

// Na een fout toont het formulier de ingevulde waarden opnieuw, anders zijn de velden leeg.
$formValues = ['firstName' => '', 'lastName' => '', 'email' => ''];

if ($emailInUse) {
    $formValues = ['firstName' => 'Hanne', 'lastName' => 'Claeys', 'email' => 'hanne.claeys@roadly.be'];
}

// Nepdata: het nieuwe account na "Account aanmaken". Het wachtwoord is verzonnen;
// later maakt de klasse een willekeurig tijdelijk wachtwoord, bewaart ze alleen de hash
// en zet ze must_change_password op TRUE.
// Later ook: header('Cache-Control: no-store'), zodat de terugknop het wachtwoord niet opnieuw toont.
$newAdmin = [
    'name' => 'Hanne Claeys',
    'email' => 'hanne.claeys@roadly.be',
    'temporaryPassword' => 'P4w-Lt8z-Q2nd',
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin toevoegen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php if ($addAdminState === 'aangemaakt'): ?>
            <!-- Het wachtwoord staat alleen in het antwoord op het formulier: niet in de URL en niet in een sessie -->
            <section class="form" aria-labelledby="created-title">
                <h1 id="created-title">Account aangemaakt</h1>

                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Het admin-account van <?php echo htmlspecialchars($newAdmin['name'], ENT_QUOTES, 'UTF-8'); ?> is klaar.</p>
                </div>

                <dl class="summary summary--outline">
                    <div class="summary__row">
                        <dt class="summary__label">Naam</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newAdmin['name'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">E-mail</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newAdmin['email'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Tijdelijk wachtwoord</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newAdmin['temporaryPassword'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je ziet dit wachtwoord maar één keer. Geef het nu door aan de nieuwe admin. Bij de eerste aanmelding kiest die een eigen wachtwoord.</p>
                </div>

                <a class="button button--primary form__button" href="dashboard.php">Naar het dashboard</a>
                <a class="button button--secondary form__button" href="admin-toevoegen.php">Nog een admin toevoegen</a>
            </section>
        <?php else: ?>
            <section class="form" aria-labelledby="add-admin-title">
                <h1 id="add-admin-title">Admin toevoegen</h1>
                <p class="note">Alle velden zijn verplicht.</p>

                <!-- Verwerkt nog niets: de klasse die het account aanmaakt komt later.
                     autocomplete="off": de admin vult gegevens van iemand anders in. -->
                <form class="form__fields" action="admin-toevoegen.php" method="post">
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
                        <label class="input__label" for="email">E-mail</label>
                        <?php if ($emailInUse): ?>
                            <div class="input__box input__box--error">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint input__hint--error" id="email-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                Dit e-mailadres is al in gebruik.
                            </p>
                        <?php else: ?>
                            <div class="input__box">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint" id="email-hint">Wordt de aanmeldnaam.</p>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Na het aanmaken zie je één keer een tijdelijk wachtwoord. Geef het zelf door aan de nieuwe admin. Bij de eerste aanmelding kiest die een eigen wachtwoord.</p>
                    </div>

                    <button class="button button--primary form__button" type="submit">Account aanmaken</button>
                    <a class="button button--secondary form__button" href="dashboard.php">Annuleren</a>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
