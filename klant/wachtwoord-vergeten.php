<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wachtwoord vergeten - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want je bent nog niet aangemeld) -->

    <main class="wrapper">
        <section class="form" aria-labelledby="forgot-title">
            <h1 id="forgot-title">Wachtwoord vergeten</h1>
            <p>Geef het e-mailadres van je account. Je krijgt een link om een nieuw wachtwoord te kiezen. Geldt voor klanten en pechverhelpers.</p>

            <form class="form__fields" action="#" method="post">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" aria-describedby="email-hint" required>
                    </div>
                    <p class="input__hint" id="email-hint">De link werkt 1 uur.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Link versturen</button>
            </form>

            <a class="button button--tertiary" href="aanmelden.php">Terug naar aanmelden</a>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
