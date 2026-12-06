<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/klant/klant-dashboard.css">
</head>
<body>
    <main class="wrapper">
        <div class="klant-dashboard">
            <div class="klant-dashboard__main">
                <h1>Dag Sofie</h1>

                <div class="klant-dashboard__counters">
                    <div class="counter-tile klant-dashboard__counter">
                        <p class="counter-tile__value">2/3</p>
                        <p class="counter-tile__label">oproepen over in deze periode</p>
                    </div>
                    <div class="counter-tile klant-dashboard__counter">
                        <p class="counter-tile__value">102</p>
                        <p class="counter-tile__label">dagen tot verlenging</p>
                    </div>
                </div>

                <a class="emergency-button" href="#" aria-describedby="emergency-note">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Pech melden
                </a>
                <p class="note note--primary" id="emergency-note">Daarna vragen we waar je staat en wat er gebeurd is.</p>
            </div>

            <div class="klant-dashboard__aside">
                <section class="klant-dashboard__section" aria-labelledby="subscription-title">
                    <h2 id="subscription-title">Je abonnement</h2>
                    <div class="card">
                        <div class="card__header">
                            <h3 class="card__title">Roadly Basis</h3>
                            <span class="status-badge status-badge--positive">Betaald</span>
                        </div>
                        <p class="card__text">14/03/2026 tot 13/03/2027. Verlengt automatisch.</p>
                    </div>
                </section>

                <section class="klant-dashboard__section" aria-labelledby="last-call-title">
                    <h2 id="last-call-title">Laatste oproep</h2>
                    <div class="card">
                        <div class="card__header">
                            <h3 class="card__title">12/04/2026 · Lekke band</h3>
                            <span class="status-badge status-badge--positive">Opgelost</span>
                        </div>
                        <p class="card__text">E40 richting Gent, 9070 Destelbergen</p>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
