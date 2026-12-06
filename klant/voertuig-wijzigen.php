<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voertuig wijzigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want het is een tussenstap) -->

    <main class="wrapper">
        <section class="form" aria-labelledby="vehicle-title">
            <h1 id="vehicle-title">Voertuig wijzigen</h1>

            <div class="alert alert--info" role="status">
                <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                <p class="alert__text">Je kunt je voertuig 1 keer per periode wijzigen.</p>
            </div>

            <form class="form__fields" action="abonnement.php" method="post">
                <div class="input">
                    <label class="input__label" for="license-plate">Nieuwe nummerplaat</label>
                    <div class="input__box">
                        <input class="input__control" id="license-plate" name="license_plate" type="text" autocapitalize="characters" aria-describedby="license-plate-hint" required>
                    </div>
                    <p class="input__hint" id="license-plate-hint">Zoals op je inschrijvingsbewijs.</p>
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
                        <input class="input__control" id="build-year" name="build_year" type="text" inputmode="numeric" pattern="[0-9]{4}" aria-describedby="build-year-hint" required>
                    </div>
                    <p class="input__hint" id="build-year-hint">4 cijfers, bijvoorbeeld 2021.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Voertuig opslaan</button>
                <a class="button button--secondary form__button" href="abonnement.php">Annuleren</a>
            </form>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
