<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Format;
use Roadly\Price;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: homepage: logo en Aanmelden
$headerType = 'public';
// Homepage: Figma toont de footer hier ook op mobiel en tablet
$footerIsAlwaysVisible = true;

// Vaste prijzen uit Price, opgemaakt met Format
$yearPrice = Price::withVat(Price::getSubscriptionPrice());
$extraCallPrice = Price::withVat(Price::getExtraCallPrice());
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly - Pechverhelping in Vlaanderen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper klant-home">
        <section class="klant-home__intro" aria-labelledby="home-title">
            <h1 id="home-title">Pechverhelping in Vlaanderen voor <?php echo htmlspecialchars(Format::moneyWithoutCents($yearPrice), ENT_QUOTES, 'UTF-8'); ?> per jaar</h1>
            <p>Sta je stil met je auto? Met één knop meld je pech en een pechverhelper uit je regio komt naar je toe.</p>

            <div class="klant-home__actions">
                <a class="button button--primary" href="registratie-gegevens.php">Word klant</a>
                <a class="button button--secondary" href="aanmelden.php">Aanmelden</a>
            </div>

            <h2>Zo werkt het</h2>
            <ol class="klant-home__steps">
                <li class="klant-home__step">
                    <span class="klant-home__step-number" aria-hidden="true">1</span>
                    <p>Je kiest Pech melden en vertelt wat er gebeurd is.</p>
                </li>
                <li class="klant-home__step">
                    <span class="klant-home__step-number" aria-hidden="true">2</span>
                    <p>Een pechverhelper in je regio neemt je oproep aan.</p>
                </li>
                <li class="klant-home__step">
                    <span class="klant-home__step-number" aria-hidden="true">3</span>
                    <p>Je ziet wanneer de pechverhelper vertrekt en je krijgt een telefoontje kort voor de aankomst.</p>
                </li>
            </ol>
        </section>

        <section class="klant-home__plan" aria-labelledby="plan-title">
            <h2 id="plan-title">Wat zit erin</h2>
            <dl class="summary klant-home__plan-list">
                <div class="summary__row">
                    <dt class="summary__label">Prijs</dt>
                    <dd class="summary__value"><?php echo htmlspecialchars(Format::money($yearPrice), ENT_QUOTES, 'UTF-8'); ?> per jaar met btw</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">Zonder btw</dt>
                    <dd class="summary__value"><?php echo htmlspecialchars(Format::money(Price::getSubscriptionPrice()), ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">Oproepen</dt>
                    <dd class="summary__value">3 per jaar inbegrepen</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">Extra oproep</dt>
                    <dd class="summary__value"><?php echo htmlspecialchars(Format::money($extraCallPrice), ENT_QUOTES, 'UTF-8'); ?> met btw</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">Voertuig</dt>
                    <dd class="summary__value">1 per abonnement</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">Verlenging</dt>
                    <dd class="summary__value">zelf, met een melding vooraf</dd>
                </div>
            </dl>
            <p class="note">Je krijgt een melding 1 maand, 2 weken en 1 week voor het einde, en verlengt met één knop. Ongebruikte oproepen vervallen na een jaar.</p>
        </section>

        <p class="note klant-home__note">In gevaar op de weg? Bel eerst 112.</p>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
