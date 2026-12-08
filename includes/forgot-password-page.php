<?php
// Gedeelde pagina "Wachtwoord vergeten" (K00c, K00f, K00g) voor klant en pechverhelper.
// Gebruik in klant/wachtwoord-vergeten.php of pechverhelper/wachtwoord-vergeten.php:
//   $role = 'klant';                         // of 'pechverhelper'
//   $resetState = 'leeg';                    // 'leeg', 'link-getoond' of 'link-verlopen'
//   $exampleEmail = 'sofie.peeters@telenet.be';   // nepdata voor de toestanden 'link-getoond' en 'link-verlopen'
// Er wordt geen e-mail verstuurd: de app toont de link zelf, 1 uur geldig (beslissing 08/12).
//   include __DIR__ . '/../includes/forgot-password-page.php';

// Kop van deze pagina: tussenstap: Terug en een titel. "Terug" gaat naar aanmelden.php in de map van de rol.
$headerType = 'sub';
$headerTitle = 'Wachtwoord vergeten';
$headerBackPage = 'aanmelden.php';

$email = '';
$message = '';
$messageType = '';
$resetLink = '';

if ($resetState === 'link-getoond') {
    $email = $exampleEmail;
    // Nepdata: later maakt een klasse een token, bewaart alleen de hash in password_resets en geeft de link terug
    $resetLink = 'nieuw-wachtwoord.php?token=voorbeeld';
    $message = 'Je link is klaar. Hij werkt 1 uur.';
    $messageType = 'success';
}

if ($resetState === 'link-verlopen') {
    $email = $exampleEmail;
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
    <?php include __DIR__ . "/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="forgot-title">
            <h1 id="forgot-title">Wachtwoord vergeten</h1>
            <p>Geef het e-mailadres van je account. Daarna verschijnt hier een link om een nieuw wachtwoord te kiezen. Geldt voor klanten en pechverhelpers.</p>

            <?php if ($message !== ''): ?>
                <div class="alert alert--<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>">
                    <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($resetLink !== ''): ?>
                <a class="button button--primary form__button" href="<?php echo htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8'); ?>">Nieuw wachtwoord kiezen</a>
            <?php else: ?>
                <!-- Verwerkt nog niets: later maakt een klasse de link aan en toont de pagina hem (toestand 'link-getoond') -->
                <form class="form__fields" action="wachtwoord-vergeten.php" method="post">
                    <div class="input">
                        <label class="input__label" for="email">E-mail</label>
                        <div class="input__box">
                            <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                        </div>
                        <p class="input__hint" id="email-hint">De link werkt 1 uur.</p>
                    </div>

                    <button class="button button--primary form__button" type="submit">Link aanmaken</button>
                </form>
            <?php endif; ?>

            <a class="button button--tertiary" href="aanmelden.php">Terug naar aanmelden</a>
        </section>
    </main>

    <?php include __DIR__ . "/footer.php"; ?>
</body>
</html>
