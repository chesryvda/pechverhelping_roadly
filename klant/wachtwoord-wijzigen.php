<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Customer;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';
// Alleen een aangemelde klant
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Wachtwoord wijzigen';
$headerBackPage = 'profiel.php';

// Staat niet in Figma: zelfde opbouw als K00h, maar voor een aangemelde klant (vanaf K12 Profiel).
// Niet hetzelfde als nieuw-wachtwoord.php: die pagina is voor "wachtwoord vergeten", via de link die de app toont.
// De klant komt uit de sessie, nooit uit de URL of een verborgen veld.
$customer = Customer::getById($_SESSION['user_id']);

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // Eerst het huidige wachtwoord: zo kan iemand aan een computer die openstaat het wachtwoord niet zomaar veranderen
        if (!Customer::canLogin($customer['email'], $_POST['current_password'])) {
            throw new Exception('Je huidige wachtwoord klopt niet.');
        }
        if ($_POST['new_password'] === $_POST['current_password']) {
            throw new Exception('Kies een ander wachtwoord dan je huidige.');
        }

        $customerToUpdate = new Customer();
        $customerToUpdate->setId($customer['customer_id']);
        $customerToUpdate->setPassword($_POST['new_password']);
        $customerToUpdate->updatePassword();

        // Eenmalige melding: profiel.php toont ze en haalt de sleutel meteen weg (AGENTS.md)
        $_SESSION['password_changed'] = true;
        header('Location: profiel.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Je wachtwoord kon niet worden opgeslagen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wachtwoord wijzigen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="change-password-title">
            <h1 id="change-password-title">Wachtwoord wijzigen</h1>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="wachtwoord-wijzigen.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input">
                    <label class="input__label" for="current-password">Huidig wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="current-password" name="current_password" type="password" autocomplete="current-password" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-hint" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="new-password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Wachtwoord opslaan</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
