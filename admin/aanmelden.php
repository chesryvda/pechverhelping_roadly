<?php
// Nepdata: later zet de aanmeldklasse dit op true als e-mail of wachtwoord niet klopt.
$loginFailed = false;
// $loginFailed = true; // Haal // weg om de foutstaat A01b te zien
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin aanmelden</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder admin-navigatie, want je bent nog niet aangemeld) -->

    <main class="wrapper admin-page admin-page--narrow">
        <h1>Aanmelden als beheerder</h1>

        <?php if ($loginFailed): ?>
            <div class="notice notice--error" role="alert">
                <img class="notice__icon" src="../assets/icons/alert-triangle-red.svg" alt="" width="20" height="20">
                <p class="notice__text">E-mail of wachtwoord klopt niet.</p>
            </div>
        <?php endif; ?>

        <!-- Verwerkt nog niets: het aanmelden met een klasse komt later -->
        <form class="admin-page__form" action="aanmelden.php" method="post">
            <!-- Invoerveld E-mail (bouwt teamgenoot) -->

            <!-- Wachtwoordveld (bouwt teamgenoot): autocomplete="current-password",
                 oogknop met aria-label "Wachtwoord tonen",
                 hulptekst "Minstens 8 tekens. Plakken en een wachtwoordmanager mogen." -->

            <button type="submit" class="button button--primary">Aanmelden</button>
        </form>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
