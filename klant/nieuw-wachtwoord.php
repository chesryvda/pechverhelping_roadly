<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Nieuw wachtwoord kiezen';
$headerBackPage = 'aanmelden.php';

// Nepdata: later haalt een klasse het e-mailadres op dat bij de link van "wachtwoord vergeten" hoort.
// Is de link verlopen, dan stuurt de klasse door naar wachtwoord-vergeten.php (K00g).
// Na het opslaan gaat de klant naar aanmelden.php met de groene melding (K00i).
$email = 'sofie.peeters@telenet.be';
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuw wachtwoord kiezen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="new-password-title">
            <h1 id="new-password-title">Nieuw wachtwoord kiezen</h1>

            <div class="alert alert--info" role="status">
                <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                <p class="alert__text">Kies een nieuw wachtwoord voor <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>

            <!-- Verwerkt nog niets: later slaat een klasse het nieuwe wachtwoord op met password_hash() -->
            <form class="form__fields" action="nieuw-wachtwoord.php" method="post">
                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" type="password" autocomplete="new-password" aria-describedby="new-password-hint" required>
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
