<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kies je abonnement - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want je bent nog niet aangemeld) -->

    <main class="wrapper">
        <section class="form form--compact" aria-labelledby="plan-title">
            <div class="progress">
                <p class="progress__label">Stap 2 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1 id="plan-title">Kies je abonnement</h1>
            <p class="note">Alle velden zijn verplicht, tenzij anders vermeld.</p>

            <form class="form__fields form__fields--compact" action="registratie-betalen.php" method="post">
                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="plan-title">
                    <label class="choice-card">
                        <input class="choice-card__input" type="radio" name="plan" value="basis" checked>
                        <span class="choice-card__content">
                            <span class="choice-card__top">
                                <span>Roadly Basis</span>
                                <span>€ 242 per jaar</span>
                            </span>
                            <span class="choice-card__text">3 oproepen per periode, daarna € 96,80 per oproep. Prijzen met btw.</span>
                        </span>
                    </label>

                    <label class="choice-card choice-card--disabled">
                        <input class="choice-card__input" type="radio" name="plan" value="plus" disabled>
                        <span class="choice-card__content">
                            <span class="choice-card__top">
                                <span>Roadly Plus</span>
                                <span>Binnenkort</span>
                            </span>
                        </span>
                    </label>
                    <button class="button button--secondary form__button" type="button" disabled>Binnenkort beschikbaar</button>

                    <label class="choice-card choice-card--disabled">
                        <input class="choice-card__input" type="radio" name="plan" value="gezin" disabled>
                        <span class="choice-card__content">
                            <span class="choice-card__top">
                                <span>Roadly Gezin</span>
                                <span>Binnenkort</span>
                            </span>
                        </span>
                    </label>
                    <button class="button button--secondary form__button" type="button" disabled>Binnenkort beschikbaar</button>
                </div>

                <p class="form__text">Je abonnement verlengt automatisch na een jaar. De verlenging kun je altijd uitzetten in je dashboard. Ongebruikte oproepen vervallen aan het einde van elke periode.</p>

                <h2>Je voertuig</h2>

                <div class="input">
                    <label class="input__label" for="license-plate">Nummerplaat</label>
                    <div class="input__box">
                        <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" aria-describedby="license-plate-hint" required>
                    </div>
                    <p class="input__hint" id="license-plate-hint">1 nummerplaat per abonnement. Je kunt ze 1 keer per periode wijzigen.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="vehicle-type">Type voertuig</label>
                    <div class="input__box input__box--select">
                        <select class="input__control input__control--select" id="vehicle-type" name="vehicle_type" required>
                            <option value="personenwagen">Personenwagen</option>
                            <option value="bestelwagen">Bestelwagen tot 3,5 ton</option>
                            <option value="motorfiets">Motorfiets</option>
                        </select>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="build-year">Bouwjaar</label>
                    <div class="input__box">
                        <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
