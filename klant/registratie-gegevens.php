<?php
// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Word klant';
$headerBackPage = 'index.php';

// Nepdata: later controleert een klasse het formulier en vult ze $formValues en $errors.
// Toestanden (Figma):
//   'leeg'      K01  eerste keer op de pagina
//   'fouten'    K01b het e-mailadres bestaat al en de geboortedatum bestaat niet
//   'te-jong'   de klant is jonger dan 18, registreren kan niet (PRD K1.1)
$formState = 'leeg';

// Zonder fout zijn de velden leeg. Na een fout toont het formulier de ingevulde waarden opnieuw, behalve het wachtwoord.
$formValues = [
    'firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'birthDate' => '',
    'street' => '', 'houseNumber' => '', 'postalCode' => '', 'city' => '', 'country' => '',
];

// Per veld de foutmelding, met de naam van het veld als sleutel
$errors = [];

if ($formState === 'fouten') {
    $formValues = [
        'firstName' => 'Sofie', 'lastName' => 'Peeters', 'email' => 'sofie.peeters@telenet.be', 'phone' => '0478 12 34 56', 'birthDate' => '31/02/1994',
        'street' => 'Kerkstraat', 'houseNumber' => '12', 'postalCode' => '9052', 'city' => 'Zwijnaarde', 'country' => 'België',
    ];
    $errors = [
        'email' => 'Er bestaat al een account met dit e-mailadres. Meld je aan of kies een ander adres.',
        'birthDate' => 'Deze datum bestaat niet. Gebruik dd/mm/jjjj, bijvoorbeeld 14/05/1994.',
    ];
}

if ($formState === 'te-jong') {
    $formValues = [
        'firstName' => 'Lars', 'lastName' => 'Peeters', 'email' => 'lars.peeters@telenet.be', 'phone' => '0478 65 43 21', 'birthDate' => '02/09/2010',
        'street' => 'Kerkstraat', 'houseNumber' => '12', 'postalCode' => '9052', 'city' => 'Zwijnaarde', 'country' => 'België',
    ];
    $errors = [
        'birthDate' => 'Je moet minstens 18 jaar zijn om klant te worden.',
    ];
}

$errorSummary = count($errors) === 1 ? 'Controleer het veld met een fout.' : 'Controleer de ' . count($errors) . ' velden met een fout.';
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
        <section class="form form--compact" aria-labelledby="register-title">
            <div class="progress">
                <p class="progress__label">Stap 1 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1 id="register-title">Je gegevens</h1>
            <p class="note">Alle velden zijn verplicht, tenzij anders vermeld.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($errorSummary, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Verwerkt nog niets: later controleert een klasse de velden. Klopt alles, dan gaat de klant naar stap 2. -->
            <form class="form__fields form__fields--compact" action="registratie-gegevens.php" method="post">
                <div class="form__row form__row--stack-mobile">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="given-name" value="<?php echo htmlspecialchars($formValues['firstName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="family-name" value="<?php echo htmlspecialchars($formValues['lastName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <?php if (isset($errors['email'])): ?>
                        <div class="input__box input__box--error">
                            <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="email-hint" required>
                        </div>
                        <p class="input__hint input__hint--error" id="email-hint">
                            <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                            <?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php else: ?>
                        <div class="input__box">
                            <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                        </div>
                        <p class="input__hint" id="email-hint">Hierop krijg je je facturen.</p>
                    <?php endif; ?>
                </div>

                <div class="input">
                    <label class="input__label" for="phone">Telefoonnummer</label>
                    <div class="input__box">
                        <input class="input__control" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" aria-describedby="phone-hint" value="<?php echo htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <p class="input__hint" id="phone-hint">De pechverhelper belt je op dit nummer.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="birth-date">Geboortedatum</label>
                    <?php if (isset($errors['birthDate'])): ?>
                        <div class="input__box input__box--error">
                            <input class="input__control" id="birth-date" name="birth_date" type="text" inputmode="numeric" autocomplete="bday" value="<?php echo htmlspecialchars($formValues['birthDate'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="birth-date-hint" required>
                        </div>
                        <p class="input__hint input__hint--error" id="birth-date-hint">
                            <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                            <?php echo htmlspecialchars($errors['birthDate'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php else: ?>
                        <div class="input__box">
                            <input class="input__control" id="birth-date" name="birth_date" type="text" inputmode="numeric" autocomplete="bday" value="<?php echo htmlspecialchars($formValues['birthDate'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="birth-date-hint" required>
                        </div>
                        <p class="input__hint" id="birth-date-hint">dd/mm/jjjj</p>
                    <?php endif; ?>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-hint" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <h2>Adres</h2>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="street">Straat</label>
                        <div class="input__box">
                            <input class="input__control" id="street" name="street" type="text" autocomplete="address-line1" value="<?php echo htmlspecialchars($formValues['street'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input form__field-small">
                        <label class="input__label" for="house-number">Huisnummer</label>
                        <div class="input__box">
                            <input class="input__control" id="house-number" name="house_number" type="text" value="<?php echo htmlspecialchars($formValues['houseNumber'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="postal-code">Postcode</label>
                        <div class="input__box">
                            <input class="input__control" id="postal-code" name="postal_code" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" autocomplete="postal-code" value="<?php echo htmlspecialchars($formValues['postalCode'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="city">Gemeente</label>
                        <div class="input__box">
                            <input class="input__control" id="city" name="city" type="text" autocomplete="address-level2" value="<?php echo htmlspecialchars($formValues['city'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="country">Land</label>
                    <div class="input__box">
                        <input class="input__control" id="country" name="country" type="text" autocomplete="country-name" value="<?php echo htmlspecialchars($formValues['country'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
