<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Kies je eigen wachtwoord</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
</head>
<body>
    <main class="wrapper">
        <section class="pechverhelper-column pechverhelper-nieuw-wachtwoord">
            <div class="progress">
                <p class="progress__label">Stap 1 van 2</p>
                <ol class="progress__steps" aria-hidden="true">
                    <li class="progress__step progress__step--active"></li>
                    <li class="progress__step"></li>
                </ol>
            </div>

            <h1>Kies je eigen wachtwoord</h1>
            <p>Je meldde aan met firstLogin. Dat wachtwoord werkt maar één keer.</p>

            <form class="form" action="" method="post">
                <div class="input input--password">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__control">
                        <input class="input__field" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__help" id="new-password-help">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <div class="input input--password">
                    <label class="input__label" for="confirm-password">Herhaal je wachtwoord</label>
                    <div class="input__control">
                        <input class="input__field" id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="confirm-password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__help" id="confirm-password-help">Typ hetzelfde wachtwoord nog een keer.</p>
                </div>

                <button class="button button--primary pechverhelper-button-large" type="submit">Volgende</button>
            </form>
        </section>
    </main>
</body>
</html>
