<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Dossier afsluiten</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <main class="wrapper">
        <div class="pechverhelper-column pechverhelper-afsluiten">
            <h1>Doorverwezen naar garage</h1>
            <p>De auto kan niet ter plaatse hersteld worden.</p>

            <form class="form__fields" action="" method="post">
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

                <p class="pechverhelper-afsluiten__hint">Deze oproep telt voor de klant als 2 van 3 in de periode.</p>
                <button class="button button--primary pechverhelper-button-large" type="submit">Dossier afsluiten</button>
            </form>

            <a class="button button--secondary pechverhelper-button-large" href="oproep.php">Terug naar de oproep</a>
        </div>
    </main>
</body>
</html>
