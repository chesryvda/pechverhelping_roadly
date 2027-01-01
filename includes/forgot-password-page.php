<?php
// Gedeelde pagina "Wachtwoord vergeten" (K00c, K00f, K00g) voor klant en pechverhelper.
// De pagina (klant/ of pechverhelper/wachtwoord-vergeten.php) verwerkt het formulier en zet daarna:
//   $role         'klant' of 'pechverhelper'
//   $resetState   'leeg', 'link-getoond' of 'link-verlopen'
//   $email        het ingevulde e-mailadres
//   $extraValue   het ingevulde extra gegeven: geboortedatum (klant) of personeelsnummer (pechverhelper)
//   $resetLink    de link met het token, alleen bij 'link-getoond'
//   $error        (optioneel) een foutmelding
// Er wordt geen e-mail verstuurd: de app toont de link zelf, 1 uur geldig (beslissing 08/12).
// Het extra gegeven zorgt dat niet iedereen met alleen een e-mailadres een link krijgt (ALG4, #81).

// Kop van deze pagina: tussenstap: Terug en een titel. "Terug" gaat naar aanmelden.php in de map van de rol.
$headerType = 'sub';
$headerTitle = 'Wachtwoord vergeten';
$headerBackPage = 'aanmelden.php';

$message = '';
$messageType = '';

if ($resetState === 'link-getoond') {
    $message = 'Je link is klaar. Hij werkt 1 uur.';
    $messageType = 'success';
}

if ($resetState === 'link-verlopen') {
    $message = 'Deze link is verlopen. Een link werkt 1 uur. Vraag hieronder een nieuwe aan.';
    $messageType = 'error';
}

if (isset($error)) {
    $message = $error;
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
            <?php if ($role === 'klant'): ?>
                <p>Geef het e-mailadres en de geboortedatum van je account. Daarna verschijnt hier een link om een nieuw wachtwoord te kiezen.</p>
            <?php else: ?>
                <p>Geef je bedrijfs-e-mail en je personeelsnummer. Daarna verschijnt hier een link om een nieuw wachtwoord te kiezen.</p>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <div class="alert alert--<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>">
                    <img class="alert__icon" src="../assets/icons/alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($resetLink !== ''): ?>
                <a class="button button--primary form__button" href="<?php echo htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8'); ?>">Nieuw wachtwoord kiezen</a>
            <?php else: ?>
                <form class="form__fields" action="wachtwoord-vergeten.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="input">
                        <label class="input__label" for="email">E-mail</label>
                        <div class="input__box">
                            <input class="input__control" id="email" name="email" maxlength="255" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                        </div>
                        <p class="input__hint" id="email-hint">De link werkt 1 uur.</p>
                    </div>

                    <?php if ($role === 'klant'): ?>
                        <div class="input">
                            <label class="input__label" for="birth-date">Geboortedatum</label>
                            <div class="input__box">
                                <input class="input__control" id="birth-date" name="birth_date" maxlength="10" type="text" inputmode="numeric" autocomplete="bday" placeholder="13/07/1999" value="<?php echo htmlspecialchars($extraValue, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="birth-date-hint" required>
                            </div>
                            <p class="input__hint" id="birth-date-hint">dd/mm/jjjj. Zo weten we dat het jouw account is.</p>
                        </div>
                    <?php else: ?>
                        <div class="input">
                            <label class="input__label" for="employee-number">Personeelsnummer</label>
                            <div class="input__box">
                                <input class="input__control" id="employee-number" name="employee_number" maxlength="30" type="text" autocomplete="off" placeholder="V-0142" value="<?php echo htmlspecialchars($extraValue, ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="employee-number-hint" required>
                            </div>
                            <p class="input__hint" id="employee-number-hint">Bv. V-0142, je kreeg het van de admin. Zo weten we dat het jouw account is.</p>
                        </div>
                    <?php endif; ?>

                    <button class="button button--primary form__button" type="submit">Link aanmaken</button>
                </form>
            <?php endif; ?>

            <a class="button button--tertiary" href="aanmelden.php">Terug naar aanmelden</a>
        </section>
    </main>

    <?php include __DIR__ . "/footer.php"; ?>
    <?php if ($role === 'klant'): ?>
        <!-- De schuine strepen in de geboortedatum komen er vanzelf bij (js van Arno, #65) -->
        <script src="../js/invoer-opmaak.js"></script>
    <?php endif; ?>
</body>
</html>
