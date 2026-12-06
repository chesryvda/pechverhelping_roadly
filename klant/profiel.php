<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je gegevens - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de navigatie (appbalk, topnavigatie en tabbalk) -->

    <main class="wrapper">
        <section class="form form--compact" aria-labelledby="profile-title">
            <h1 id="profile-title">Je gegevens</h1>

            <form class="form__fields form__fields--compact" action="profiel.php" method="post">
                <div class="form__row form__row--stack-mobile">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="phone">Telefoonnummer</label>
                    <div class="input__box">
                        <input class="input__control" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="birth-date">Geboortedatum</label>
                    <div class="input__box">
                        <input class="input__control" id="birth-date" name="birth_date" type="text" inputmode="numeric" autocomplete="bday" aria-describedby="birth-date-hint" required>
                    </div>
                    <p class="input__hint" id="birth-date-hint">dd/mm/jjjj</p>
                </div>

                <h2>Adres</h2>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="street">Straat</label>
                        <div class="input__box">
                            <input class="input__control" id="street" name="street" type="text" autocomplete="address-line1" required>
                        </div>
                    </div>

                    <div class="input form__field-small">
                        <label class="input__label" for="house-number">Huisnummer</label>
                        <div class="input__box">
                            <input class="input__control" id="house-number" name="house_number" type="text" required>
                        </div>
                    </div>
                </div>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="postal-code">Postcode</label>
                        <div class="input__box">
                            <input class="input__control" id="postal-code" name="postal_code" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" autocomplete="postal-code" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="city">Gemeente</label>
                        <div class="input__box">
                            <input class="input__control" id="city" name="city" type="text" autocomplete="address-level2" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="province">Provincie</label>
                    <div class="input__box">
                        <input class="input__control" id="province" name="province" type="text" autocomplete="address-level1" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="country">Land</label>
                    <div class="input__box">
                        <input class="input__control" id="country" name="country" type="text" autocomplete="country-name" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Wijzigingen opslaan</button>
                <a class="button button--secondary form__button" href="nieuw-wachtwoord.php">Wachtwoord wijzigen</a>
            </form>

            <a class="button button--tertiary" href="aanmelden.php">Afmelden</a>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
