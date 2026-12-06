<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Extra oproep bevestigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk; op desktop ook de topnavigatie (geen tabbalk, zodat de klant zich op de melding focust) -->

    <main class="wrapper">
        <section class="form form--compact" aria-labelledby="confirm-title">
            <h1 id="confirm-title">Dit is een extra oproep</h1>
            <p>Je 3 inbegrepen oproepen zijn gebruikt. Voor deze oproep krijg je een factuur via mail of post.</p>

            <dl class="summary summary--outline">
                <div class="summary__row">
                    <dt class="summary__label">Extra oproep</dt>
                    <dd class="summary__value summary__value--regular">€ 80,00</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label">btw 21%</dt>
                    <dd class="summary__value summary__value--regular">€ 16,80</dd>
                </div>
                <div class="summary__row">
                    <dt class="summary__label summary__label--strong">Totaal</dt>
                    <dd class="summary__value">€ 96,80</dd>
                </div>
            </dl>

            <p class="note note--primary" id="confirm-note">Annuleer je voor een verhelper je oproep aanneemt, dan betaal je niets.</p>

            <a class="emergency-button" href="dashboard.php" aria-describedby="confirm-note">
                <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                Toch pech melden
            </a>
            <a class="button button--secondary form__button" href="dashboard.php">Terug naar mijn dashboard</a>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
