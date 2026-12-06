<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Aanmelden als pechverhelper</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper-aanmelden.css">
</head>
<body>
    <main class="wrapper">
        <section class="pechverhelper-column pechverhelper-login">
            <h1>Aanmelden als pechverhelper</h1>

            <form class="form" action="" method="post">
                <div class="input">
                    <label class="input__label" for="email">Bedrijfs-e-mail</label>
                    <div class="input__control">
                        <input class="input__field" id="email" name="email" type="email" autocomplete="email" required>
                    </div>
                </div>

                <div class="input input--password">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__control">
                        <input class="input__field" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__help" id="password-help">Eerste keer? Gebruik firstLogin uit je welkomstmail.</p>
                </div>

                <button class="button button--primary pechverhelper-login__submit" type="submit">Aanmelden</button>
                <a class="button button--tertiary form__link" href="#">Wachtwoord vergeten?</a>
            </form>
        </section>
    </main>
</body>
</html>
