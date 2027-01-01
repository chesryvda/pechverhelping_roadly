<?php
// Gedeelde pagina "Nieuw wachtwoord kiezen" (K00h) met de link uit "wachtwoord vergeten", voor klant en pechverhelper.
// De pagina (klant/nieuw-wachtwoord.php of pechverhelper/wachtwoord-herstellen.php) controleert de link,
// verwerkt het formulier en zet daarna:
//   $role         'klant' of 'pechverhelper'
//   $email        het e-mailadres van het account waarvoor de link geldt
//   $formAction   de pagina zelf, met het token erbij
//   $error        (optioneel) een foutmelding
// Eén wachtwoordveld, zoals in Figma: met het oogje (js/wachtwoord-tonen.js) kan de gebruiker zijn typfouten zien.

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Nieuw wachtwoord kiezen';
$headerBackPage = 'aanmelden.php';
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuw wachtwoord kiezen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="new-password-title">
            <h1 id="new-password-title">Nieuw wachtwoord kiezen</h1>

            <div class="alert alert--info" role="status">
                <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                <p class="alert__text">Kies een nieuw wachtwoord voor <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="<?php echo htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" maxlength="72" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-hint" required>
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

    <?php include __DIR__ . "/footer.php"; ?>
</body>
</html>
