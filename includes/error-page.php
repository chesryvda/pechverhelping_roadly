<?php
// Gedeelde foutpagina (K97, K98, K99) voor klant, pechverhelper en admin.
// Gebruik in klant/fout.php, pechverhelper/fout.php of admin/fout.php:
//   $role = 'klant';                         // of 'pechverhelper' of 'admin'
//   $headerType = 'main';
//   $errorType = '404';                      // '500', '403' of '404'
//   $homePage = 'dashboard.php';             // startpagina van de rol
//   $homeButtonText = 'Naar mijn dashboard';
//   $failedPage = 'dashboard.php';           // voor "Opnieuw proberen" bij een serverfout
//   include __DIR__ . '/../includes/error-page.php';

// Alleen de klant krijgt de belknop: wie in panne staat, moet Roadly altijd kunnen bellen (zoals in de footer)
$showPhoneButton = $role === 'klant';

// Telefoonnummer van Roadly: nepdata, het echte nummer komt later uit de instellingen
$roadlyPhoneLink = '+3290000000';

$serverErrorText = 'Je gegevens zijn niet verloren. Probeer het opnieuw.';
if ($showPhoneButton) {
    $serverErrorText .= ' Bij pech kun je altijd Roadly bellen.';
}

$errors = [
    '500' => [
        'title' => 'Er ging iets mis aan onze kant',
        'text' => $serverErrorText,
        'buttonText' => 'Opnieuw proberen',
        'buttonLink' => $failedPage,
    ],
    '403' => [
        'title' => 'Je hebt geen toegang tot deze pagina',
        'text' => 'Deze pagina hoort bij een ander soort account.',
        'buttonText' => $homeButtonText,
        'buttonLink' => $homePage,
    ],
    '404' => [
        'title' => 'Deze pagina bestaat niet',
        'text' => 'Misschien is de link oud of verkeerd getypt.',
        'buttonText' => $homeButtonText,
        'buttonLink' => $homePage,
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
    <?php include __DIR__ . "/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="error-title">
            <h1 id="error-title"><?php echo htmlspecialchars($error['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo htmlspecialchars($error['text'], ENT_QUOTES, 'UTF-8'); ?></p>
            <a class="button button--primary form__button" href="<?php echo htmlspecialchars($error['buttonLink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($error['buttonText'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php if ($showPhoneButton): ?>
            <a class="button button--tertiary" href="tel:<?php echo htmlspecialchars($roadlyPhoneLink, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="../assets/icons/phone.svg" alt="" width="20" height="20">
                Bel Roadly
            </a>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . "/footer.php"; ?>
</body>
</html>
