<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

// Nepdata: later haalt een klasse de gegevens van de aangemelde klant uit de database en slaat ze wijzigingen op.
$isSaved = false;
// $isSaved = true; // Haal // weg om de bevestiging K12b te zien

$customer = [
    'firstName' => 'Sofie',
    'lastName' => 'Peeters',
    'email' => 'sofie.peeters@telenet.be',
    'phone' => '0478 12 34 56',
    'birthDate' => '14/05/1994',
    'street' => 'Kerkstraat',
    'houseNumber' => '12',
    'postalCode' => '9052',
    'city' => 'Zwijnaarde',
    'province' => 'Oost-Vlaanderen',
    'country' => 'België',
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Je gegevens - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact" aria-labelledby="profile-title">
            <h1 id="profile-title">Je gegevens</h1>

            <?php if ($isSaved): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je gegevens zijn opgeslagen.</p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: later slaat een klasse de wijzigingen op en toont ze K12b -->
            <form class="form__fields form__fields--compact" action="profiel.php" method="post">
                <div class="form__row form__row--stack-mobile">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" value="<?php echo htmlspecialchars($customer['firstName'], ENT_QUOTES, 'UTF-8'); ?>" name="first_name" type="text" autocomplete="given-name" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" value="<?php echo htmlspecialchars($customer['lastName'], ENT_QUOTES, 'UTF-8'); ?>" name="last_name" type="text" autocomplete="family-name" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" value="<?php echo htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8'); ?>" name="email" type="email" autocomplete="email" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="phone">Telefoonnummer</label>
                    <div class="input__box">
                        <input class="input__control" id="phone" value="<?php echo htmlspecialchars($customer['phone'], ENT_QUOTES, 'UTF-8'); ?>" name="phone" type="tel" inputmode="tel" autocomplete="tel" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="birth-date">Geboortedatum</label>
                    <div class="input__box">
                        <input class="input__control" id="birth-date" value="<?php echo htmlspecialchars($customer['birthDate'], ENT_QUOTES, 'UTF-8'); ?>" name="birth_date" type="text" inputmode="numeric" autocomplete="bday" aria-describedby="birth-date-hint" required>
                    </div>
                    <p class="input__hint" id="birth-date-hint">dd/mm/jjjj</p>
                </div>

                <h2>Adres</h2>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="street">Straat</label>
                        <div class="input__box">
                            <input class="input__control" id="street" value="<?php echo htmlspecialchars($customer['street'], ENT_QUOTES, 'UTF-8'); ?>" name="street" type="text" autocomplete="address-line1" required>
                        </div>
                    </div>

                    <div class="input form__field-small">
                        <label class="input__label" for="house-number">Huisnummer</label>
                        <div class="input__box">
                            <input class="input__control" id="house-number" value="<?php echo htmlspecialchars($customer['houseNumber'], ENT_QUOTES, 'UTF-8'); ?>" name="house_number" type="text" required>
                        </div>
                    </div>
                </div>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="postal-code">Postcode</label>
                        <div class="input__box">
                            <input class="input__control" id="postal-code" value="<?php echo htmlspecialchars($customer['postalCode'], ENT_QUOTES, 'UTF-8'); ?>" name="postal_code" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" autocomplete="postal-code" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="city">Gemeente</label>
                        <div class="input__box">
                            <input class="input__control" id="city" value="<?php echo htmlspecialchars($customer['city'], ENT_QUOTES, 'UTF-8'); ?>" name="city" type="text" autocomplete="address-level2" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="province">Provincie</label>
                    <div class="input__box">
                        <input class="input__control" id="province" value="<?php echo htmlspecialchars($customer['province'], ENT_QUOTES, 'UTF-8'); ?>" name="province" type="text" autocomplete="address-level1" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="country">Land</label>
                    <div class="input__box">
                        <input class="input__control" id="country" value="<?php echo htmlspecialchars($customer['country'], ENT_QUOTES, 'UTF-8'); ?>" name="country" type="text" autocomplete="country-name" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Wijzigingen opslaan</button>
                <a class="button button--secondary form__button" href="wachtwoord-wijzigen.php">Wachtwoord wijzigen</a>
            </form>

            <!-- Later sluit een klasse eerst de sessie af -->
            <a class="button button--tertiary" href="aanmelden.php">Afmelden</a>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
