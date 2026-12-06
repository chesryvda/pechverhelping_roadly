<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelper toevoegen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper admin-page admin-page--narrow">
        <h1>Verhelper toevoegen</h1>

        <p class="admin-page__intro">Alle velden zijn verplicht.</p>

        <!-- Verwerkt nog niets: de klasse die het account aanmaakt komt later -->
        <form class="admin-page__form" action="pechverhelper-toevoegen.php" method="post">
            <!-- Invoerveld Voornaam (bouwt teamgenoot) -->

            <!-- Invoerveld Familienaam (bouwt teamgenoot) -->

            <!-- Invoerveld Bedrijfs-e-mail, hulptekst "Wordt de aanmeldnaam." (bouwt teamgenoot)
                 A06b: foutstaat "Dit bedrijfs-e-mailadres is al in gebruik." -->

            <!-- Invoerveld Bedrijfstelefoon (bouwt teamgenoot) -->

            <!-- Invoerveld Werkregio (postcode), hulptekst "Bijvoorbeeld 9300 voor Aalst." (bouwt teamgenoot) -->

            <div class="notice notice--info" role="status">
                <img class="notice__icon" src="../assets/icons/info-circle-blue.svg" alt="" width="20" height="20">
                <p class="notice__text">Na het aanmaken krijgt de verhelper een welkomstmail met het tijdelijke wachtwoord firstLogin. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
            </div>

            <button type="submit" class="button button--primary">Account aanmaken</button>
            <a href="pechverhelpers.php" class="button button--secondary">Annuleren</a>
        </form>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
