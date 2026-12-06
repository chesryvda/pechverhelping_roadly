<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Dossier afsluiten</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper-afsluiten.css">
</head>
<body>
    <main class="wrapper">
        <div class="pechverhelper-column pechverhelper-afsluiten">
            <h1>Doorverwezen naar garage</h1>
            <p>De auto kan niet ter plaatse hersteld worden.</p>

            <form class="form" action="" method="post">
                <div class="input input--textarea">
                    <label class="input__label" for="problem">Wat is het probleem?</label>
                    <div class="input__control">
                        <textarea class="input__field" id="problem" name="problem" rows="4" aria-describedby="problem-help" required></textarea>
                    </div>
                    <p class="input__help" id="problem-help">Kort en concreet. Dit komt in het dossier.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="garage">Naar welke garage? (optioneel)</label>
                    <div class="input__control">
                        <input class="input__field" id="garage" name="garage" type="text" aria-describedby="garage-help">
                    </div>
                    <p class="input__help" id="garage-help">De klant ziet dit in zijn historiek.</p>
                </div>

                <p class="pechverhelper-afsluiten__hint">Deze oproep telt voor de klant als 2 van 3 in de periode.</p>
                <button class="button button--primary pechverhelper-afsluiten__button" type="submit">Dossier afsluiten</button>
            </form>

            <a class="button button--secondary pechverhelper-afsluiten__button" href="oproep.php">Terug naar de oproep</a>
        </div>
    </main>
</body>
</html>
