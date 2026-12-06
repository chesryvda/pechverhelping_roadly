<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper">
        <div class="klant-abonnement">
            <div class="klant-abonnement__main">
                <h1>Je abonnement</h1>

                <div class="klant-abonnement__plan"></div>

                <div class="card">
                    <div class="card__header card__header--control">
                        <label class="card__title" for="auto-renewal">Automatische verlenging</label>
                        <input class="switch" id="auto-renewal" name="auto_renewal" type="checkbox" role="switch" aria-describedby="auto-renewal-text">
                    </div>
                    <p class="card__text" id="auto-renewal-text"></p>
                </div>
            </div>

            <div class="klant-abonnement__aside">
                <section class="card" aria-labelledby="vehicle-title">
                    <div class="card__header">
                        <h2 class="card__title" id="vehicle-title">Je voertuig</h2>
                    </div>
                    <dl class="summary summary--plain"></dl>
                    <a class="button button--secondary" href="voertuig-wijzigen.php">Nummerplaat wijzigen</a>
                </section>

                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title">
                    <h2 id="invoices-title">Facturen</h2>
                    <ul class="klant-abonnement__invoice-list"></ul>
                </section>
            </div>
        </div>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
