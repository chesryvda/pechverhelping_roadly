<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/klant/klant-abonnement.css">
</head>
<body>
    <main class="wrapper">
        <div class="klant-abonnement">
            <div class="klant-abonnement__main">
                <h1>Je abonnement</h1>

                <section class="card" aria-labelledby="plan-title">
                    <div class="card__header">
                        <h2 class="card__title" id="plan-title">Roadly Basis</h2>
                        <span class="status-badge status-badge--positive">Betaald</span>
                    </div>
                    <dl class="summary summary--plain">
                        <div class="summary__row">
                            <dt class="summary__label">Periode</dt>
                            <dd class="summary__value">14/03/2026 tot 13/03/2027</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Prijs</dt>
                            <dd class="summary__value">€ 242,00 per jaar</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Oproepen</dt>
                            <dd class="summary__value">2 van 3 gebruikt</dd>
                        </div>
                    </dl>
                </section>

                <div class="card">
                    <div class="card__header card__header--control">
                        <label class="card__title" for="auto-renewal">Automatische verlenging</label>
                        <input class="switch" id="auto-renewal" name="auto_renewal" type="checkbox" role="switch" aria-describedby="auto-renewal-text" checked>
                    </div>
                    <p class="card__text" id="auto-renewal-text">Staat aan. Je abonnement verlengt op 14/03/2027 en je krijgt dan een factuur. Vroegtijdig stopzetten kan niet. Ongebruikte oproepen vervallen op 13/03/2027.</p>
                </div>
            </div>

            <div class="klant-abonnement__aside">
                <section class="card" aria-labelledby="vehicle-title">
                    <div class="card__header">
                        <h2 class="card__title" id="vehicle-title">Je voertuig</h2>
                    </div>
                    <dl class="summary summary--plain">
                        <div class="summary__row">
                            <dt class="summary__label">Nummerplaat</dt>
                            <dd class="summary__value">1-ABC-234</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Type</dt>
                            <dd class="summary__value">Personenwagen</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Bouwjaar</dt>
                            <dd class="summary__value">2019</dd>
                        </div>
                    </dl>
                    <a class="button button--secondary" href="#" aria-describedby="plate-note">Nummerplaat wijzigen</a>
                    <p class="note note--primary" id="plate-note">Nog 1 keer mogelijk in deze periode.</p>
                </section>

                <section class="klant-abonnement__invoices" aria-labelledby="invoices-title">
                    <h2 id="invoices-title">Facturen</h2>
                    <ul>
                        <li class="list-item">
                            <div class="list-item__text">
                                <p class="list-item__title">Abonnement 2026-2027</p>
                                <p class="list-item__meta">€ 242,00 · betaald op 14/03/2026</p>
                            </div>
                            <span class="status-badge status-badge--positive">Betaald</span>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
