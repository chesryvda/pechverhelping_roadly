<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: aanmelden: logo en de rol
$headerType = 'login';

// Nepdata: later bepaalt de aanmeldklasse de toestand na het versturen van het formulier.
// Toestanden (Figma):
//   'leeg'                V01  eerste keer op de pagina
//   'fout'                V01c e-mail of wachtwoord klopt niet
//   'gedeactiveerd'       V01b de admin heeft het account gedeactiveerd
//   'firstlogin-gebruikt' V01d het tijdelijke wachtwoord is al eens gebruikt
$loginState = 'leeg';

// Bij een fout toont het formulier het ingevulde e-mailadres opnieuw. Het wachtwoord nooit, om veiligheidsredenen.
$email = '';
$errorMessage = '';

if ($loginState === 'fout') {
    $email = 'kevin.claes@roadly.be';
    $errorMessage = 'E-mail of wachtwoord klopt niet.';
}

if ($loginState === 'gedeactiveerd') {
    $email = 'kevin.claes@roadly.be';
    $errorMessage = 'Je account is gedeactiveerd. Neem contact op met Roadly om weer aan te melden.';
}

if ($loginState === 'firstlogin-gebruikt') {
    $email = 'kevin.claes@roadly.be';
    $errorMessage = 'Dit tijdelijke wachtwoord werkt niet meer. Gebruik je eigen wachtwoord of kies Wachtwoord vergeten.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Aanmelden als pechverhelper</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <h1>Aanmelden als pechverhelper</h1>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: het aanmelden met een klasse komt later -->
            <form class="form__fields" action="aanmelden.php" method="post">
                <div class="input">
                    <label class="input__label" for="email">Bedrijfs-e-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-help">Eerste keer? Gebruik het tijdelijke wachtwoord dat je van de admin kreeg.</p>
                </div>

                <button class="button button--primary button--large" type="submit">Aanmelden</button>
                <!-- Zelfde flow als bij de klant (K00c); de pagina voor de pechverhelper bestaat nog niet -->
                <a class="button button--tertiary" href="#">Wachtwoord vergeten?</a>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
