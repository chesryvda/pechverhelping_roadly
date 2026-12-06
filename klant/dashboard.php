<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper">
        <div class="klant-dashboard">
            <div class="klant-dashboard__main">
                <h1>Dag</h1>

                <div class="klant-dashboard__counters"></div>

                <a class="emergency-button" href="#" aria-describedby="emergency-note">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Pech melden
                </a>
                <p class="note note--primary" id="emergency-note">Daarna vragen we waar je staat en wat er gebeurd is.</p>
            </div>

            <div class="klant-dashboard__aside">
                <section class="klant-dashboard__section" aria-labelledby="subscription-title">
                    <h2 id="subscription-title">Je abonnement</h2>
                </section>

                <section class="klant-dashboard__section" aria-labelledby="last-call-title">
                    <h2 id="last-call-title">Laatste oproep</h2>
                </section>
            </div>
        </div>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
