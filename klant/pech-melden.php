<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pech melden - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk; op desktop ook de topnavigatie (geen tabbalk, zodat de klant zich op de melding focust) -->

    <main class="wrapper">
        <section class="form form--compact klant-pech-melden" aria-labelledby="report-title">
            <h1 id="report-title">Waar sta je?</h1>

            <form class="form__fields form__fields--compact" action="pech-bevestiging.php" method="post">
                <div class="klant-pech-melden__location"></div>

                <button class="button button--tertiary" type="button">Locatie aanpassen</button>

                <div class="input">
                    <label class="input__label" for="location-detail">Kilometerpaal of straat (optioneel)</label>
                    <div class="input__box">
                        <input class="input__control" id="location-detail" name="location_detail" type="text" aria-describedby="location-detail-hint">
                    </div>
                    <p class="input__hint" id="location-detail-hint">Staat op de witte paaltjes langs de snelweg.</p>
                </div>

                <fieldset class="choice-tile-group">
                    <legend class="choice-tile-group__legend">Wat is er gebeurd?</legend>

                    <label class="choice-tile">
                        <input class="choice-tile__input" type="radio" name="breakdown_type" value="battery" required>
                        <span class="choice-tile__icon klant-pech-melden__icon klant-pech-melden__icon--battery" aria-hidden="true"></span>
                        <span class="choice-tile__label">Batterij leeg</span>
                    </label>

                    <label class="choice-tile">
                        <input class="choice-tile__input" type="radio" name="breakdown_type" value="tyre">
                        <span class="choice-tile__icon klant-pech-melden__icon klant-pech-melden__icon--tyre" aria-hidden="true"></span>
                        <span class="choice-tile__label">Lekke band</span>
                    </label>

                    <label class="choice-tile">
                        <input class="choice-tile__input" type="radio" name="breakdown_type" value="engine">
                        <span class="choice-tile__icon klant-pech-melden__icon klant-pech-melden__icon--engine" aria-hidden="true"></span>
                        <span class="choice-tile__label">Motorpanne</span>
                    </label>

                    <label class="choice-tile">
                        <input class="choice-tile__input" type="radio" name="breakdown_type" value="other">
                        <span class="choice-tile__icon klant-pech-melden__icon klant-pech-melden__icon--other" aria-hidden="true"></span>
                        <span class="choice-tile__label">Iets anders</span>
                    </label>
                </fieldset>

                <div class="input">
                    <label class="input__label" for="description">Beschrijving (optioneel)</label>
                    <div class="input__box input__box--textarea">
                        <textarea class="input__control input__control--textarea" id="description" name="description" aria-describedby="description-hint"></textarea>
                    </div>
                    <p class="input__hint" id="description-hint">Hoe meer je vertelt, hoe beter de verhelper zich voorbereidt.</p>
                </div>

                <div class="klant-pech-melden__vehicle"></div>

                <button class="emergency-button" type="submit">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Pech melden
                </button>
            </form>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
