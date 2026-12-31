<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Alleen een aangemelde pechverhelper. Met een tijdelijk wachtwoord kan hij alleen deze pagina openen (G-05).
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// Kop van deze pagina: tussenstap: Terug en een titel
$headerType = 'sub';
$headerTitle = 'Eerste aanmelding';
$headerBackPage = 'aanmelden.php';

// Deze pagina hoort bij de eerste aanmelding: wie al een eigen wachtwoord heeft, gaat naar de inbox
$helper = Helper::getById($_SESSION['user_id']);
if ($helper['must_change_password'] == 0) {
    header('Location: inbox.php');
    exit;
}

// V02b: de 2 wachtwoorden zijn niet gelijk
$passwordsMismatch = false;

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $passwordsMismatch = true;
        } else {
            // Het tijdelijke wachtwoord van de admin mag niet het eigen wachtwoord worden
            if (Helper::canLogin($helper['email'], $_POST['new_password'])) {
                throw new Exception('Kies een ander wachtwoord dan het tijdelijke wachtwoord van de admin.');
            }

            $helperToUpdate = new Helper();
            $helperToUpdate->setId($helper['helper_id']);
            $helperToUpdate->setPassword($_POST['new_password']);
            $helperToUpdate->updatePassword();

            // Stap 2 van 2: gegevens en voertuigtypes aanvullen
            header('Location: profiel-aanvullen.php');
            exit;
        }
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
    <title>Roadly | Kies je eigen wachtwoord</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <div class="progress">
                <p class="progress__label">Stap 1 van 2</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step"></span>
                </div>
            </div>

            <h1>Kies je eigen wachtwoord</h1>
            <p>Je meldde aan met een tijdelijk wachtwoord. Kies nu je eigen wachtwoord: daarna werkt het tijdelijke niet meer.</p>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="nieuw-wachtwoord.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input">
                    <label class="input__label" for="new-password">Nieuw wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="new-password-help">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <div class="input">
                    <label class="input__label" for="confirm-password">Herhaal je wachtwoord</label>
                    <div class="input__box input__box--password<?php if ($passwordsMismatch) echo ' input__box--error'; ?>">
                        <input class="input__control" id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" aria-describedby="confirm-password-help"<?php if ($passwordsMismatch) echo ' aria-invalid="true"'; ?> required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <?php if ($passwordsMismatch): ?>
                        <p class="input__hint input__hint--error" id="confirm-password-help">
                            <img class="input__hint-icon" src="../assets/icons/alert-triangle.svg" alt="" width="16" height="16">
                            De 2 wachtwoorden zijn niet gelijk.
                        </p>
                    <?php else: ?>
                        <p class="input__hint" id="confirm-password-help">Typ hetzelfde wachtwoord nog een keer.</p>
                    <?php endif; ?>
                </div>

                <button class="button button--primary button--large" type="submit">Volgende</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
