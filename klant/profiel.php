<?php
require_once __DIR__ . '/../bootstrap.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

use Roadly\Models\Customer;
use Roadly\Format;
include __DIR__ . '/../includes/csrf.php';

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

$isSaved = false;
$error = '';

// Eenmalige melding van wachtwoord-wijzigen.php: tonen en de sleutel meteen weghalen (ALG5, #83)
$passwordChanged = false;
if (isset($_SESSION['password_changed'])) {
    unset($_SESSION['password_changed']);
    $passwordChanged = true;
}

if (!empty($_POST)) {
    try {
        include __DIR__ . '/../includes/check-csrf.php';

        $updatedCustomer = new Customer();
        $updatedCustomer->setId($customerId);
        $updatedCustomer->setFirstName($_POST['first_name']);
        $updatedCustomer->setLastName($_POST['last_name']);
        $updatedCustomer->setEmail($_POST['email']);
        $updatedCustomer->setPhone($_POST['phone']);
        $updatedCustomer->setBirthDate($_POST['birth_date']);
        $updatedCustomer->setStreet($_POST['street']);
        $updatedCustomer->setHouseNumber($_POST['house_number']);
        $updatedCustomer->setPostalCode($_POST['postal_code']);
        $updatedCustomer->setCity($_POST['city']);
        $updatedCustomer->setCountry($_POST['country']);
        $updatedCustomer->update();
        $isSaved = true;
    } catch (PDOException $e) {
        // Databasefout: toon de technische melding niet aan de klant
        $error = 'Je gegevens konden niet worden opgeslagen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($error === '') {
    // Gewoon bezoek of net opgeslagen: toon wat in de database staat
    $customer = Customer::getById($customerId);
    // In de database staat 1999-07-13, op de pagina 13/07/1999
    $customer['birth_date'] = Format::date($customer['birth_date']);
} else {
    // Fout: toon wat de klant ingevuld had, zodat hij niet alles opnieuw moet typen.
    // De namen in het formulier zijn dezelfde als de kolommen in de database.
    $customer = $_POST;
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
        <section class="form form--compact" aria-labelledby="profile-title">
            <h1 id="profile-title">Je gegevens</h1>

            <?php if ($passwordChanged): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je wachtwoord is gewijzigd.</p>
                </div>
            <?php endif; ?>

            <?php if ($isSaved): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je gegevens zijn opgeslagen.</p>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields form__fields--compact" action="profiel.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form__row form__row--stack-mobile">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" value="<?php echo htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8'); ?>" name="first_name" maxlength="100" type="text" autocomplete="given-name" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" value="<?php echo htmlspecialchars($customer['last_name'], ENT_QUOTES, 'UTF-8'); ?>" name="last_name" maxlength="100" type="text" autocomplete="family-name" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" value="<?php echo htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8'); ?>" name="email" maxlength="255" type="email" autocomplete="email" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="phone">Telefoonnummer</label>
                    <div class="input__box">
                        <input class="input__control" id="phone" value="<?php echo htmlspecialchars($customer['phone'], ENT_QUOTES, 'UTF-8'); ?>" name="phone" maxlength="30" placeholder="0478 12 34 56" type="tel" inputmode="tel" autocomplete="tel" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="birth-date">Geboortedatum</label>
                    <div class="input__box">
                        <input class="input__control" id="birth-date" value="<?php echo htmlspecialchars($customer['birth_date'], ENT_QUOTES, 'UTF-8'); ?>" name="birth_date" maxlength="10" placeholder="13/07/1999" type="text" inputmode="numeric" autocomplete="bday" aria-describedby="birth-date-hint" required>
                    </div>
                    <p class="input__hint" id="birth-date-hint">dd/mm/jjjj</p>
                </div>

                <h2>Adres</h2>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="street">Straat</label>
                        <div class="input__box">
                            <input class="input__control" id="street" value="<?php echo htmlspecialchars($customer['street'], ENT_QUOTES, 'UTF-8'); ?>" name="street" maxlength="150" type="text" autocomplete="address-line1" required>
                        </div>
                    </div>

                    <div class="input form__field-small">
                        <label class="input__label" for="house-number">Huisnummer</label>
                        <div class="input__box">
                            <input class="input__control" id="house-number" value="<?php echo htmlspecialchars($customer['house_number'], ENT_QUOTES, 'UTF-8'); ?>" name="house_number" maxlength="20" type="text" required>
                        </div>
                    </div>
                </div>

                <div class="form__row">
                    <div class="input">
                        <label class="input__label" for="postal-code">Postcode</label>
                        <div class="input__box">
                            <input class="input__control" id="postal-code" value="<?php echo htmlspecialchars($customer['postal_code'], ENT_QUOTES, 'UTF-8'); ?>" name="postal_code" maxlength="4" placeholder="2000" type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" autocomplete="postal-code" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="city">Gemeente</label>
                        <div class="input__box">
                            <input class="input__control" id="city" value="<?php echo htmlspecialchars($customer['city'], ENT_QUOTES, 'UTF-8'); ?>" name="city" maxlength="100" type="text" autocomplete="address-level2" required>
                        </div>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="country">Land</label>
                    <div class="input__box">
                        <input class="input__control" id="country" value="<?php echo htmlspecialchars($customer['country'], ENT_QUOTES, 'UTF-8'); ?>" name="country" maxlength="100" type="text" autocomplete="country-name" required>
                    </div>
                </div>

                <button class="button button--primary form__button" type="submit">Wijzigingen opslaan</button>
                <a class="button button--secondary form__button" href="wachtwoord-wijzigen.php">Wachtwoord wijzigen</a>
            </form>

            <!-- Afmelden met een POST-formulier en een CSRF-token (ALG2, #66) -->
            <?php $logoutButtonClass = 'button button--tertiary'; ?>
            <?php include __DIR__ . "/../includes/logout-form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
