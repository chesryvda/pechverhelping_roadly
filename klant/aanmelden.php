<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Aanmelden';
$headerBackPage = 'index.php';

// Nepdata: later bepaalt de aanmeldklasse de toestand na het versturen van het formulier.
// Toestanden (Figma):
//   'leeg'                 K00b eerste keer op de pagina
//   'fout'                 K00d e-mail of wachtwoord klopt niet
//   'sessie-verlopen'      K00e de klant was te lang niet actief en is afgemeld
//   'wachtwoord-gewijzigd' K00i de klant heeft net een nieuw wachtwoord gekozen
$loginState = 'leeg';

// Bij een melding staat het e-mailadres al ingevuld. Het wachtwoord nooit, om veiligheidsredenen.
$email = '';
$message = '';
$messageType = '';

if ($loginState === 'fout') {
    $email = 'sofie.peeters@telenet.be';
    $message = 'E-mail of wachtwoord klopt niet. Probeer opnieuw of kies Wachtwoord vergeten.';
    $messageType = 'error';
}

if ($loginState === 'sessie-verlopen') {
    $email = 'sofie.peeters@telenet.be';
    $message = 'Je was een tijd niet actief en bent veilig afgemeld. Meld je opnieuw aan.';
    $messageType = 'info';
}

if ($loginState === 'wachtwoord-gewijzigd') {
    $email = 'sofie.peeters@telenet.be';
    $message = 'Je wachtwoord is gewijzigd. Meld je aan met je nieuwe wachtwoord.';
    $messageType = 'success';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aanmelden - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="login-title">
            <h1 id="login-title">Aanmelden</h1>

            <?php if ($message !== ''): ?>
                <!-- Een fout krijgt role="alert", info en succes krijgen role="status" -->
                <div class="alert alert--<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>">
                    <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: het aanmelden met een klasse komt later -->
            <form class="form__fields" action="aanmelden.php" method="post">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                    </div>
                    <p class="input__hint" id="email-hint">Het adres waarmee je klant werd.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-hint" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Aanmelden</button>
            </form>

            <a class="button button--tertiary" href="wachtwoord-vergeten.php">Wachtwoord vergeten?</a>
            <p class="note">Nog geen klant?</p>
            <a class="button button--tertiary" href="registratie-gegevens.php">Word klant</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
