<?php
// Rol van deze pagina: de footer (en later de navigatie) toont de juiste variant
$role = 'pechverhelper';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Over jou</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want het is een tussenstap) -->

    <main class="wrapper">
        <section class="form form--compact">
            <div class="progress">
                <p class="progress__label">Stap 2 van 2</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                </div>
            </div>

            <h1>Over jou</h1>

            <form class="form__fields" action="profiel-aanvullen.php" method="post">
                <div class="input">
                    <label class="input__label" for="first-name">Voornaam</label>
                    <div class="input__box">
                        <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="last-name">Familienaam</label>
                    <div class="input__box">
                        <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="postal-code">Werkregio (postcode)</label>
                    <div class="input__box">
                        <input class="input__control" id="postal-code" name="postal_code" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{4}" maxlength="4" aria-describedby="postal-code-help" required>
                    </div>
                    <p class="input__hint" id="postal-code-help">Je ziet oproepen in en rond deze regio.</p>
                </div>

                <button class="button button--primary button--large" type="submit">Opslaan en starten</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
