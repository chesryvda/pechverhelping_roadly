<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Dossier afsluiten';
$headerBackPage = 'oproep.php';

// Nepdata: later telt een klasse hoeveel oproepen de klant al gebruikte in de lopende abonnementsperiode.
$callNumber = 2;
$callsIncluded = 3;
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Dossier afsluiten</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <div class="form form--compact">
            <h1>Doorverwezen naar garage</h1>
            <p>De auto kan niet ter plaatse hersteld worden.</p>

            <!-- Verwerkt nog niets: later sluit de klasse het dossier af met status Doorverwezen naar garage -->
            <form class="form__fields" action="afsluiten.php" method="post">
                <div class="input">
                    <label class="input__label" for="problem">Wat is het probleem?</label>
                    <div class="input__box input__box--textarea">
                        <textarea class="input__control input__control--textarea" id="problem" name="problem" rows="4" aria-describedby="problem-help" required></textarea>
                    </div>
                    <p class="input__hint" id="problem-help">Kort en concreet. Dit komt in het dossier.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="garage">Naar welke garage? (optioneel)</label>
                    <div class="input__box">
                        <input class="input__control" id="garage" name="garage" type="text" aria-describedby="garage-help">
                    </div>
                    <p class="input__hint" id="garage-help">De klant ziet dit in zijn historiek.</p>
                </div>

                <p class="note note--small">Deze oproep telt voor de klant als <?php echo htmlspecialchars($callNumber, ENT_QUOTES, 'UTF-8'); ?> van <?php echo htmlspecialchars($callsIncluded, ENT_QUOTES, 'UTF-8'); ?> in de periode.</p>
                <button class="button button--primary button--large" type="submit">Dossier afsluiten</button>
            </form>

            <a class="button button--secondary button--large" href="oproep.php">Terug naar de oproep</a>
        </div>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
