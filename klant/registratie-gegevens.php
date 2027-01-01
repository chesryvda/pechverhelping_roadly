<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Customer;
use Roadly\Format;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Word klant';
$headerBackPage = 'index.php';

$error = '';

// Eerste bezoek: alleen het land is al ingevuld, zoals de standaardwaarde in de database
$formValues = [
    'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'birth_date' => '',
    'street' => '', 'house_number' => '', 'postal_code' => '', 'city' => '', 'country' => 'België',
];

// De klant komt terug van stap 2: toon wat hij al invulde, behalve het wachtwoord
if (isset($_SESSION['registration_customer'])) {
    $customer = $_SESSION['registration_customer'];
    $formValues = [
        'first_name' => $customer->getFirstName(),
        'last_name' => $customer->getLastName(),
        'email' => $customer->getEmail(),
        'phone' => $customer->getPhone(),
        'birth_date' => Format::date($customer->getBirthDate()),
        'street' => $customer->getStreet(),
        'house_number' => $customer->getHouseNumber(),
        'postal_code' => $customer->getPostalCode(),
        'city' => $customer->getCity(),
        'country' => $customer->getCountry(),
    ];
}

if (!empty($_POST)) {
    try {
        include __DIR__ . '/../includes/check-csrf.php';

        $customer = new Customer();
        $customer->setFirstName($_POST['first_name']);
        $customer->setLastName($_POST['last_name']);
        $customer->setEmail($_POST['email']);
        $customer->setPhone($_POST['phone']);
        $customer->setBirthDate($_POST['birth_date']);
        $customer->setPassword($_POST['password']);
        $customer->setStreet($_POST['street']);
        $customer->setHouseNumber($_POST['house_number']);
        $customer->setPostalCode($_POST['postal_code']);
        $customer->setCity($_POST['city']);
        $customer->setCountry($_POST['country']);

        // Nog niet opslaan: de klant gaat pas op stap 3 akkoord met de privacyvoorwaarden.
        // Tot dan wacht het object in de sessie, met alleen de hash van het wachtwoord.
        $_SESSION['registration_customer'] = $customer;

        header('Location: registratie-abonnement.php');
        exit;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        $error = 'Je gegevens konden niet worden gecontroleerd. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // Fout: toon wat de klant net invulde, zodat hij niet alles opnieuw moet typen
    $formValues = $_POST;
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if ($error !== '') echo 'Fout: '; ?>Je gegevens - Roadly</title>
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

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields form__fields--compact" action="registratie-gegevens.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form__row form__row--stack-mobile">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" name="first_name" maxlength="100" type="text" autocomplete="given-name" value="<?php echo htmlspecialchars($formValues['first_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" name="last_name" maxlength="100" type="text" autocomplete="family-name" value="<?php echo htmlspecialchars($formValues['last_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" maxlength="255" type="email" autocomplete="email" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                    </div>
                    <p class="input__hint" id="email-hint">Hiermee meld je aan. Je facturen vind je in de app.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="phone">Telefoonnummer</label>
                    <div class="input__box">
                        <input class="input__control" id="phone" name="phone" maxlength="30" type="tel" inputmode="tel" autocomplete="tel" placeholder="0478 12 34 56" aria-describedby="phone-hint" value="<?php echo htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <p class="input__hint" id="phone-hint">De pechverhelper belt je op dit nummer.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="birth-date">Geboortedatum</label>
                    <div class="input__box">
                        <input class="input__control" id="birth-date" name="birth_date" maxlength="10" type="text" inputmode="numeric" autocomplete="bday" placeholder="13/07/1999" value="<?php echo htmlspecialchars($formValues['birth_date'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="birth-date-hint" required>
                    </div>
                    <p class="input__hint" id="birth-date-hint">dd/mm/jjjj. Typ alleen de cijfers, de schuine strepen komen er vanzelf bij.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" maxlength="72" type="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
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
                            <input class="input__control" id="street" name="street" maxlength="150" type="text" autocomplete="address-line1" value="<?php echo htmlspecialchars($formValues['street'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input form__field-small">
                        <label class="input__label" for="house-number">Huisnummer</label>
                        <div class="input__box">
                            <input class="input__control" id="house-number" name="house_number" maxlength="20" type="text" value="<?php echo htmlspecialchars($formValues['house_number'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="postal-code">Postcode</label>
                        <div class="input__box">
                            <input class="input__control" id="postal-code" name="postal_code" maxlength="4" placeholder="2000" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" autocomplete="postal-code" value="<?php echo htmlspecialchars($formValues['postal_code'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="city">Gemeente</label>
                        <div class="input__box">
                            <input class="input__control" id="city" name="city" maxlength="100" type="text" autocomplete="address-level2" value="<?php echo htmlspecialchars($formValues['city'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="country">Land</label>
                    <div class="input__box">
                        <input class="input__control" id="country" name="country" maxlength="100" type="text" autocomplete="country-name" value="<?php echo htmlspecialchars($formValues['country'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="../js/invoer-opmaak.js"></script>
</body>
</html>
