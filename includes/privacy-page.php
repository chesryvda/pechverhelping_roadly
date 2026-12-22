<?php
// Gedeelde privacypagina (K13) voor klant, pechverhelper en admin.
// Gebruik in klant/privacy.php, pechverhelper/privacy.php of admin/privacy.php:
//   $role = 'klant';                         // of 'pechverhelper' of 'admin'
//   $headerBackPage = 'dashboard.php';       // waar "Terug" naartoe gaat (klant: uit $customerBackPages in includes/navigation.php)
//   include __DIR__ . '/../includes/privacy-page.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Privacy';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacyvoorwaarden - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <article class="klant-privacy" aria-labelledby="privacy-title">
            <h1 id="privacy-title">Privacyvoorwaarden</h1>
            <p class="note note--small">Laatst bijgewerkt op 02/12/2026.</p>

            <section class="klant-privacy__section" aria-labelledby="privacy-who">
                <h2 id="privacy-who">Wie zijn wij?</h2>
                <p>Roadly is een pechverhelpingsdienst in België. Wij zijn verantwoordelijk voor de gegevens die je ons geeft.</p>
            </section>

            <section class="klant-privacy__section" aria-labelledby="privacy-data">
                <h2 id="privacy-data">Welke gegevens bewaren we?</h2>
                <p>Je naam, e-mail, telefoonnummer, geboortedatum en adres. De gegevens van je voertuig: nummerplaat, type en bouwjaar. En je oproepen, met locatie en beschrijving.</p>
            </section>

            <section class="klant-privacy__section" aria-labelledby="privacy-why">
                <h2 id="privacy-why">Waarom?</h2>
                <p>Om je abonnement te beheren, een pechverhelper naar je te sturen en je facturen te maken. Een pechverhelper ziet je naam, telefoonnummer en voertuig pas na het aannemen van je oproep.</p>
            </section>

            <section class="klant-privacy__section" aria-labelledby="privacy-share">
                <h2 id="privacy-share">Delen we je gegevens?</h2>
                <p>We verkopen je gegevens nooit. Pechverhelpers in je regio zien je locatie en beschrijving, zodat iemand je oproep kan aannemen. Je naam, telefoonnummer en voertuig ziet alleen de pechverhelper die je helpt. Verder delen we je gegevens enkel met onze betaalpartner.</p>
            </section>

            <section class="klant-privacy__section" aria-labelledby="privacy-retention">
                <h2 id="privacy-retention">Hoe lang bewaren we ze?</h2>
                <p>Zolang je klant bent. Facturen bewaren we zo lang als de wet het vraagt.</p>
            </section>

            <section class="klant-privacy__section" aria-labelledby="privacy-rights">
                <h2 id="privacy-rights">Je rechten</h2>
                <p>Je mag je gegevens inkijken, laten verbeteren of laten wissen. Mail daarvoor naar privacy@roadly.be. Ben je niet tevreden, dan kun je klacht indienen bij de Gegevensbeschermingsautoriteit.</p>
            </section>

            <a class="button button--secondary klant-privacy__button" href="<?php echo htmlspecialchars($headerBackUrl, ENT_QUOTES, 'UTF-8'); ?>">Terug</a>
        </article>
    </main>

    <?php include __DIR__ . "/footer.php"; ?>
</body>
</html>
