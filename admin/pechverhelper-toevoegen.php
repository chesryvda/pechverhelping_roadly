<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\Admin;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: appbalk op mobiel, topnavigatie op desktop
$headerType = 'main';

$vehicleTypeLabels = Helper::getVehicleTypeLabels();

// Na een fout toont het formulier de ingevulde waarden opnieuw, anders zijn de velden leeg.
// Geen veld voor het personeelsnummer (het systeem maakt het) en geen werkregio meer (X-08).
$formValues = ['firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'vehicleTypes' => []];
$error = '';
// Welk veld de fout gaf: het e-mailadres (A06b) en de voertuigtypes tonen de melding onder het veld, de rest bovenaan
$errorField = '';
$newHelper = null;

if (!empty($_POST)) {
    $formValues = [
        'firstName' => $_POST['first_name'],
        'lastName' => $_POST['last_name'],
        'email' => $_POST['email'],
        'phone' => $_POST['phone'],
        'vehicleTypes' => [],
    ];
    if (isset($_POST['vehicle_types'])) {
        $formValues['vehicleTypes'] = $_POST['vehicle_types'];
    }

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $helper = new Helper();
        $helper->setFirstName($formValues['firstName']);
        $helper->setLastName($formValues['lastName']);
        $errorField = 'email';
        $helper->setEmail($formValues['email']);
        $errorField = 'phone';
        $helper->setPhone($formValues['phone']);
        $errorField = 'vehicle_types';
        $helper->setSelectedVehicleTypes($formValues['vehicleTypes']);
        $errorField = '';

        // Een willekeurig tijdelijk wachtwoord: alleen de hash gaat naar de database (ALG3)
        $temporaryPassword = Admin::makeTemporaryPassword();
        $helper->setPassword($temporaryPassword);
        $employeeNumber = $helper->save();

        $vehicleTypeNames = [];
        foreach ($helper->getSelectedVehicleTypes() as $vehicleType) {
            $vehicleTypeNames[] = $vehicleTypeLabels[$vehicleType];
        }
        $newHelper = [
            'name' => $helper->getFirstName() . ' ' . $helper->getLastName(),
            'employeeNumber' => $employeeNumber,
            'email' => $helper->getEmail(),
            'vehicleTypes' => implode(', ', $vehicleTypeNames),
            'temporaryPassword' => $temporaryPassword,
        ];
        // De browser mag deze pagina niet bewaren: de terugknop toont het wachtwoord zo niet opnieuw
        header('Cache-Control: no-store');
    } catch (PDOException $e) {
        $errorField = '';
        $error = 'Het account kon niet worden aangemaakt. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin pechverhelper toevoegen</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <?php if ($newHelper !== null): ?>
            <!-- Het wachtwoord staat alleen in het antwoord op het formulier: niet in de URL en niet in een sessie -->
            <section class="form" aria-labelledby="created-title">
                <h1 id="created-title">Account aangemaakt</h1>

                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text">Het account van <?php echo htmlspecialchars($newHelper['name'], ENT_QUOTES, 'UTF-8'); ?> is klaar.</p>
                </div>

                <dl class="summary summary--outline">
                    <div class="summary__row">
                        <dt class="summary__label">Naam</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['name'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Personeelsnummer</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['employeeNumber'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Bedrijfs-e-mail</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['email'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Voertuigtypes</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['vehicleTypes'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">Tijdelijk wachtwoord</dt>
                        <dd class="summary__value"><?php echo htmlspecialchars($newHelper['temporaryPassword'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    </div>
                </dl>

                <div class="alert alert--warning" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-warning.svg" alt="" width="20" height="20">
                    <p class="alert__text">Je ziet dit wachtwoord maar één keer. Geef het nu door aan de pechverhelper. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
                </div>

                <a class="button button--primary form__button" href="pechverhelpers.php">Naar pechverhelpers</a>
                <a class="button button--secondary form__button" href="pechverhelper-toevoegen.php">Nog een pechverhelper toevoegen</a>
            </section>
        <?php else: ?>
            <section class="form" aria-labelledby="add-helper-title">
                <h1 id="add-helper-title">Pechverhelper toevoegen</h1>
                <p class="note">Alle velden zijn verplicht.</p>

                <?php if ($error !== '' && $errorField !== 'email' && $errorField !== 'vehicle_types'): ?>
                    <div class="alert alert--error" role="alert">
                        <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                        <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- autocomplete="off": de admin vult gegevens van iemand anders in -->
                <form class="form__fields" action="pechverhelper-toevoegen.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="input">
                        <label class="input__label" for="first-name">Voornaam</label>
                        <div class="input__box">
                            <input class="input__control" id="first-name" name="first_name" type="text" autocomplete="off" value="<?php echo htmlspecialchars($formValues['firstName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="last-name">Familienaam</label>
                        <div class="input__box">
                            <input class="input__control" id="last-name" name="last_name" type="text" autocomplete="off" value="<?php echo htmlspecialchars($formValues['lastName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <div class="input">
                        <label class="input__label" for="email">Bedrijfs-e-mail</label>
                        <?php if ($errorField === 'email'): ?>
                            <div class="input__box input__box--error">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-invalid="true" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint input__hint--error" id="email-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php else: ?>
                            <div class="input__box">
                                <input class="input__control" id="email" name="email" type="email" autocomplete="off" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>" aria-describedby="email-hint" required>
                            </div>
                            <p class="input__hint" id="email-hint">Wordt de aanmeldnaam.</p>
                        <?php endif; ?>
                    </div>

                    <div class="input">
                        <label class="input__label" for="phone">Bedrijfstelefoon</label>
                        <div class="input__box">
                            <input class="input__control" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" value="<?php echo htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>

                    <!-- Minstens 1 voertuigtype: dat kan HTML niet afdwingen bij checkboxen, Helper::setSelectedVehicleTypes() controleert het -->
                    <?php $vehicleTypesMissing = $errorField === 'vehicle_types'; ?>
                    <fieldset class="checkbox-group"<?php if ($vehicleTypesMissing) echo ' aria-describedby="vehicle-types-hint"'; ?>>
                        <legend class="checkbox-group__legend">Voertuigtypes</legend>
                        <?php if ($vehicleTypesMissing): ?>
                            <p class="input__hint input__hint--error" id="vehicle-types-hint">
                                <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endif; ?>
                        <?php foreach ($vehicleTypeLabels as $vehicleType => $label): ?>
                            <label class="checkbox">
                                <input class="checkbox__input<?php if ($vehicleTypesMissing) echo ' checkbox__input--error'; ?>" type="checkbox" name="vehicle_types[]" value="<?php echo htmlspecialchars($vehicleType, ENT_QUOTES, 'UTF-8'); ?>"<?php if (in_array($vehicleType, $formValues['vehicleTypes'], true)) echo ' checked'; ?><?php if ($vehicleTypesMissing) echo ' aria-invalid="true"'; ?>>
                                <span class="checkbox__label<?php if ($vehicleTypesMissing) echo ' checkbox__label--error'; ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <div class="alert alert--info" role="status">
                        <img class="alert__icon" src="../assets/icons/alert-info.svg" alt="" width="20" height="20">
                        <p class="alert__text">Na het aanmaken zie je één keer een tijdelijk wachtwoord. Geef het zelf door aan de pechverhelper. Bij de eerste aanmelding kiest hij een eigen wachtwoord.</p>
                    </div>

                    <button class="button button--primary form__button" type="submit">Account aanmaken</button>
                    <a class="button button--secondary form__button" href="pechverhelpers.php">Annuleren</a>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
