<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Je profiel</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
</head>
<body>
    <main class="wrapper">
        <section class="pechverhelper-column pechverhelper-profiel">
            <h1>Je profiel</h1>

            <section class="card">
                <div class="card__header">
                    <h2 class="card__title">Kevin Claes</h2>
                    <span class="badge badge--active">Actief</span>
                </div>
                <dl class="summary">
                    <div class="summary__row">
                        <dt class="summary__label">Personeelsnummer</dt>
                        <dd class="summary__value">V-0142</dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Bedrijfs-e-mail</dt>
                        <dd class="summary__value">kevin.claes@roadly.be</dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Bedrijfstelefoon</dt>
                        <dd class="summary__value">09 123 45 67</dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Werkregio</dt>
                        <dd class="summary__value">9000</dd>
                    </div>
                </dl>
            </section>

            <button class="button button--secondary pechverhelper-button-large" type="button">Gegevens aanpassen</button>

            <form class="pechverhelper-profiel__logout" action="" method="post">
                <button class="button button--tertiary" type="submit" name="action" value="logout">Afmelden</button>
            </form>
        </section>
    </main>
</body>
</html>
