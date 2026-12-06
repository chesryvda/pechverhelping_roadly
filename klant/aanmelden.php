<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aanmelden - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want je bent nog niet aangemeld) -->

    <main class="wrapper">
        <section class="form" aria-labelledby="login-title">
            <h1 id="login-title">Aanmelden</h1>

            <form class="form__fields" action="#" method="post">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" aria-describedby="email-hint" required>
                    </div>
                    <p class="input__hint" id="email-hint">Het adres waarmee je klant werd.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-hint" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Aanmelden</button>
            </form>

            <a class="button button--tertiary" href="wachtwoord-vergeten.php">Wachtwoord vergeten?</a>
            <p class="note">Nog geen klant?</p>
            <a class="button button--tertiary" href="#">Word klant</a>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
