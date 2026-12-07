<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Wachtwoord vergeten';
$headerBackPage = 'aanmelden.php';

// Nepdata: later bepaalt een klasse de toestand na het versturen of na een klik op een oude link.
// Toestanden (Figma):
//   'leeg'          K00c eerste keer op de pagina
//   'verstuurd'     K00f de link is naar het e-mailadres verstuurd
//   'link-verlopen' K00g de klant klikte op een link die ouder is dan 1 uur
$resetState = 'leeg';

$email = '';
$message = '';
$messageType = '';

if ($resetState === 'verstuurd') {
    $email = 'sofie.peeters@telenet.be';
    $message = 'Verstuurd naar ' . $email . '. Geen mail? Kijk ook in je spam.';
    $messageType = 'success';
}

if ($resetState === 'link-verlopen') {
    $email = 'sofie.peeters@telenet.be';
    $message = 'Deze link is verlopen. Een link werkt 1 uur. Vraag hieronder een nieuwe aan.';
    $messageType = 'error';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wachtwoord vergeten - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="forgot-title">
            <h1 id="forgot-title">Wachtwoord vergeten</h1>
            <p>Geef het e-mailadres van je account. Je krijgt een link om een nieuw wachtwoord te kiezen. Geldt voor klanten en pechverhelpers.</p>

            <?php if ($message !== ''): ?>
                <div class="alert alert--<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>">
                    <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: later maakt een klasse de link aan en verstuurt de mail -->
            <form class="form__fields" action="wachtwoord-vergeten.php" method="post">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                    </div>
                    <p class="input__hint" id="email-hint">De link werkt 1 uur.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Link versturen</button>
            </form>

            <a class="button button--tertiary" href="aanmelden.php">Terug naar aanmelden</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
