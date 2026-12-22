<?php
// Algemene 404: Apache toont deze pagina voor elk adres dat niet bestaat (zie .htaccess).
// Staat niet in Figma: zelfde opbouw als K99 (klant/fout.php), maar voor iedereen.
// We weten niet wie de bezoeker is, daarom de publieke header (logo en Aanmelden).
// Apache toont deze pagina op het foute adres (bv. admin/a/b.php), daarom geen relatieve links.
// $rootUrl is de map van 404.php (de projectmap), bv. '/thomasmore/roadly/pechverhelping_roadly'.
// rtrim: staat het project rechtstreeks in htdocs, dan is dat '' in plaats van '/'.
$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
require_once __DIR__ . '/includes/navigation.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: logo en Aanmelden
$headerType = 'public';
// Zoals de homepage: geen tabbalk, dus de footer ook op mobiel en tablet tonen
$footerIsAlwaysVisible = true;

$stylesheetUrl = $rootUrl . '/css/main.css';
$homeUrl = $rootUrl . '/klant/index.php';
$phoneLink = $roadlyTelLink;
$phoneIconUrl = $rootUrl . '/assets/icons/phone.svg';

// De browser en zoekmachines krijgen zo ook de juiste foutcode
http_response_code(404);
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deze pagina bestaat niet - Roadly</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($stylesheetUrl, ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
    <?php include __DIR__ . "/includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="error-title">
            <h1 id="error-title">Deze pagina bestaat niet</h1>
            <p>Misschien is de link oud of verkeerd getypt.</p>
            <a class="button button--primary form__button" href="<?php echo htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">Naar de startpagina</a>
            <a class="button button--tertiary" href="<?php echo htmlspecialchars($phoneLink, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="<?php echo htmlspecialchars($phoneIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="20">
                Bel Roadly
            </a>
        </section>
    </main>

    <?php include __DIR__ . "/includes/footer.php"; ?>
</body>
</html>
