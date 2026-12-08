<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Eerste aanmelding';
$headerBackPage = 'aanmelden.php';

// Nepdata: later zet de klasse dit op true als de 2 wachtwoorden niet gelijk zijn (V02b)
$passwordsMismatch = false;
// $passwordsMismatch = true; // Haal // weg om de toestand V02b te zien
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Kies je eigen wachtwoord</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <div class="progress">
                <p class="progress__label">Stap 1 van 2</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1>Kies je eigen wachtwoord</h1>
            <p>Je meldde aan met een tijdelijk wachtwoord. Dat werkt maar één keer.</p>

            <!-- Verwerkt nog niets: de klasse die het wachtwoord opslaat komt later. Het nieuwe wachtwoord mag niet het tijdelijke zijn. -->
            <form class="form__fields" action="nieuw-wachtwoord.php" method="post">
                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="new-password-help">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="confirm-password">Herhaal je wachtwoord</label>
                    <div class="input__box input__box--password<?php if ($passwordsMismatch) echo ' input__box--error'; ?>">
                        <input class="input__control" id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="confirm-password-help"<?php if ($passwordsMismatch) echo ' aria-invalid="true"'; ?> required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <?php if ($passwordsMismatch): ?>
                        <p class="input__hint input__hint--error" id="confirm-password-help">
                            <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                            De 2 wachtwoorden zijn niet gelijk.
                        </p>
                    <?php else: ?>
                        <p class="input__hint" id="confirm-password-help">Typ hetzelfde wachtwoord nog een keer.</p>
                    <?php endif; ?>
                </div>

                <button class="button button--primary button--large" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
