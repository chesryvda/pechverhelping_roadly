<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Wachtwoord wijzigen';
$headerBackPage = 'profiel.php';

// Staat niet in Figma: zelfde opbouw als K00h, maar voor een aangemelde klant (vanaf K12 Profiel).
// Niet hetzelfde als nieuw-wachtwoord.php: die pagina is voor "wachtwoord vergeten", via de link die de app toont.
// Verwerkt nog niets. Later controleert een klasse op de server:
//   - het huidige wachtwoord met password_verify(), voor de klant uit de sessie (nooit uit de URL of een verborgen veld)
//   - het nieuwe wachtwoord: minstens 8 tekens, opslaan met password_hash()
// Daarna gaat de klant terug naar profiel.php met een bevestiging.
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wachtwoord wijzigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="change-password-title">
            <h1 id="change-password-title">Wachtwoord wijzigen</h1>

            <form class="form__fields" action="wachtwoord-wijzigen.php" method="post">
                <div class="input">
                    <label class="input__label" for="current-password">Huidig wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="current-password" name="current_password" type="password" autocomplete="current-password" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-hint" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="new-password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Wachtwoord opslaan</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
