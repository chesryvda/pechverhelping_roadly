<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Over jou</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
</head>
<body>
    <main class="wrapper">
        <section class="pechverhelper-column pechverhelper-profiel-aanvullen">
            <div class="progress">
                <p class="progress__label">Stap 2 van 2</p>
                <ol class="progress__steps" aria-hidden="true">
                    <li class="progress__step progress__step--active"></li>
                    <li class="progress__step progress__step--active"></li>
                </ol>
            </div>

            <h1>Over jou</h1>

            <form class="form" action="" method="post">
                <div class="input">
                    <label class="input__label" for="first-name">Voornaam</label>
                    <div class="input__control">
                        <input class="input__field" id="first-name" name="first_name" type="text" autocomplete="given-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="last-name">Familienaam</label>
                    <div class="input__control">
                        <input class="input__field" id="last-name" name="last_name" type="text" autocomplete="family-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="postal-code">Werkregio (postcode)</label>
                    <div class="input__control">
                        <input class="input__field" id="postal-code" name="postal_code" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{4}" maxlength="4" aria-describedby="postal-code-help" required>
                    </div>
                    <p class="input__help" id="postal-code-help">Je ziet oproepen in en rond deze regio.</p>
                </div>

                <button class="button button--primary pechverhelper-button-large" type="submit">Opslaan en starten</button>
            </form>
        </section>
    </main>
</body>
</html>
