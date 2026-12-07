<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later stuurt de server de klant hierheen bij een fout, met het juiste fouttype.
// Fouttypes (Figma):
//   '500' K97 er ging iets mis op de server
//   '403' K98 de klant probeert een pagina te openen die bij een ander soort account hoort
//   '404' K99 de pagina bestaat niet
$errorType = '404';

// Telefoonnummer van Roadly: nepdata, het echte nummer komt later uit de instellingen
$roadlyPhoneLink = '+3290000000';

// De pagina waar het misging, voor "Opnieuw proberen" bij een serverfout
$failedPage = 'dashboard.php';

$errors = [
    '500' => [
        'title' => 'Er ging iets mis aan onze kant',
        'text' => 'Je gegevens zijn niet verloren. Probeer het opnieuw. Bij pech kun je altijd Roadly bellen.',
        'buttonText' => 'Opnieuw proberen',
        'buttonLink' => $failedPage,
    ],
    '403' => [
        'title' => 'Je hebt geen toegang tot deze pagina',
        'text' => 'Deze pagina hoort bij een ander soort account.',
        'buttonText' => 'Naar mijn dashboard',
        'buttonLink' => 'dashboard.php',
    ],
    '404' => [
        'title' => 'Deze pagina bestaat niet',
        'text' => 'Misschien is de link oud of verkeerd getypt.',
        'buttonText' => 'Naar mijn dashboard',
        'buttonLink' => 'dashboard.php',
    ],
];

$error = $errors[$errorType];

// De browser en zoekmachines krijgen zo ook de juiste foutcode
http_response_code((int) $errorType);
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($error['title'], ENT_QUOTES, 'UTF-8'); ?> - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="error-title">
            <h1 id="error-title"><?php echo htmlspecialchars($error['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo htmlspecialchars($error['text'], ENT_QUOTES, 'UTF-8'); ?></p>

            <a class="button button--primary form__button" href="<?php echo htmlspecialchars($error['buttonLink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($error['buttonText'], ENT_QUOTES, 'UTF-8'); ?></a>
            <a class="button button--tertiary" href="tel:<?php echo htmlspecialchars($roadlyPhoneLink, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                Bel Roadly
            </a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
