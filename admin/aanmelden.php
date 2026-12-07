<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: aanmelden: logo en de rol
$headerType = 'login';

// Nepdata: later zet de aanmeldklasse dit op true als e-mail of wachtwoord niet klopt.
$loginFailed = false;
// $loginFailed = true; // Haal // weg om de foutstaat A01b te zien

// Bij een fout toont het formulier het ingevulde e-mailadres opnieuw. Het wachtwoord nooit, om veiligheidsredenen.
$email = '';

if ($loginFailed) {
    $email = 'beheer@roadly.be';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin aanmelden</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="login-title">
            <h1 id="login-title">Aanmelden als beheerder</h1>

            <?php if ($loginFailed): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text">E-mail of wachtwoord klopt niet.</p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: het aanmelden met een klasse komt later -->
            <form class="form__fields" action="aanmelden.php" method="post">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-hint" required>
                        <!-- Wachtwoord tonen werkt pas met JS; zelfde knop als op klant/aanmelden.php -->
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Aanmelden</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
