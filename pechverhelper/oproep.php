<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Mijn oproep</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper.css">
    <link rel="stylesheet" href="../css/pechverhelper/pechverhelper-oproep.css">
</head>
<body>
    <main class="wrapper">
        <div class="pechverhelper-oproep">
            <section class="pechverhelper-oproep__details">
                <span class="badge badge--underway pechverhelper-oproep__status">Onderweg</span>
                <h1>Batterij leeg</h1>

                <div class="pechverhelper-oproep__counters">
                    <div class="counter-tile">
                        <p class="counter-tile__value"><time datetime="14:41">14:41</time></p>
                        <p class="counter-tile__label">geaccepteerd om</p>
                    </div>
                    <div class="counter-tile">
                        <p class="counter-tile__value">12 min</p>
                        <p class="counter-tile__label">sinds de oproep</p>
                    </div>
                </div>

                <section class="card">
                    <h2 class="card__label">Klant</h2>
                    <p class="card__title">Sofie Peeters</p>
                    <p class="card__text">0478 12 34 56</p>
                    <a class="button button--secondary pechverhelper-oproep__button" href="tel:+32478123456">Bel Sofie</a>
                </section>

                <section class="card">
                    <h2 class="card__label">Locatie</h2>
                    <p class="card__title">E17 richting Antwerpen, km 52,3</p>
                    <p class="card__text">9052 Zwijnaarde</p>
                </section>

                <section class="card">
                    <h2 class="card__label">Beschrijving van de klant</h2>
                    <p class="card__text">Start niet meer na tankbeurt.</p>
                </section>

                <section class="card">
                    <h2 class="card__label">Voertuig</h2>
                    <dl class="summary">
                        <div class="summary__row">
                            <dt class="summary__label">Nummerplaat</dt>
                            <dd class="summary__value">1-ABC-234</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Soort</dt>
                            <dd class="summary__value">Personenwagen</dd>
                        </div>
                        <div class="summary__row">
                            <dt class="summary__label">Bouwjaar</dt>
                            <dd class="summary__value">2019</dd>
                        </div>
                    </dl>
                </section>
            </section>

            <section class="pechverhelper-oproep__actions">
                <h2>Dossier afsluiten</h2>
                <form class="pechverhelper-oproep__form" action="" method="post">
                    <button class="button button--primary pechverhelper-oproep__button" type="submit" name="status" value="opgelost">Opgelost</button>
                </form>
                <a class="button button--secondary pechverhelper-oproep__button" href="afsluiten.php">Doorverwezen naar garage</a>
                <p class="pechverhelper-oproep__hint">Je kunt een aanvaarde oproep niet annuleren. Alleen de klant kan annuleren, zolang niemand de oproep heeft aangenomen.</p>
            </section>
        </div>
    </main>
</body>
</html>
