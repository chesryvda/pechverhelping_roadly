<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';
// Kop van deze pagina: aanmelden: logo en de rol
$headerType = 'login';

// Toestanden (Figma):
//   'leeg'                V01  eerste keer op de pagina
//   'fout'                V01c e-mail of wachtwoord klopt niet
//   'gedeactiveerd'       V01b de admin heeft het account gedeactiveerd
//   'wachtwoord-gewijzigd' nieuw wachtwoord gekozen via wachtwoord-herstellen.php (zoals K00i bij de klant)
$loginState = 'leeg';

// De admin deactiveerde het account terwijl de pechverhelper aangemeld was (includes/check-role.php)
if (isset($_GET['gedeactiveerd'])) {
    $loginState = 'gedeactiveerd';
}
if (isset($_GET['gewijzigd'])) {
    $loginState = 'wachtwoord-gewijzigd';
}

// Bij een fout toont het formulier het ingevulde e-mailadres opnieuw. Het wachtwoord nooit, om veiligheidsredenen.
$email = '';
$errorMessage = '';
$successMessage = '';

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $email = trim($_POST['email']);
        if (empty($email) || empty($_POST['password'])) {
            throw new Exception('Vul je e-mail en je wachtwoord in.');
        }

        if (Helper::canLogin($email, $_POST['password'])) {
            $helper = Helper::getByEmail($email);

            // Een gedeactiveerd account mag niet meer aanmelden, ook met het juiste wachtwoord
            if ($helper['is_active'] == 0) {
                $loginState = 'gedeactiveerd';
            } else {
                // Nieuwe sessie-id na het aanmelden: een oude, gestolen id werkt dan niet meer
                session_regenerate_id(true);
                $_SESSION['role'] = 'pechverhelper';
                $_SESSION['user_id'] = $helper['helper_id'];

                // Met een tijdelijk wachtwoord van de admin: eerst een eigen wachtwoord kiezen (G-05)
                if ($helper['must_change_password'] == 1) {
                    header('Location: nieuw-wachtwoord.php');
                    exit;
                }
                header('Location: inbox.php');
                exit;
            }
        } else {
            $loginState = 'fout';
        }
    } catch (PDOException $e) {
        $errorMessage = 'Aanmelden lukt nu niet. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
    }
}

if ($loginState === 'fout') {
    $errorMessage = 'E-mail of wachtwoord klopt niet.';
}

if ($loginState === 'gedeactiveerd') {
    $errorMessage = 'Je account is gedeactiveerd. Neem contact op met Roadly om weer aan te melden.';
}

if ($loginState === 'wachtwoord-gewijzigd') {
    $successMessage = 'Je wachtwoord is gewijzigd. Meld je aan met je nieuwe wachtwoord.';
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Aanmelden als pechverhelper</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form form--compact">
            <h1>Aanmelden als pechverhelper</h1>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert--success" role="status">
                    <img class="alert__icon" src="../assets/icons/alert-success.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="aanmelden.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input">
                    <label class="input__label" for="email">Bedrijfs-e-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-help" required>
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-help">Eerste keer? Gebruik het tijdelijke wachtwoord dat je van de admin kreeg.</p>
                </div>

                <button class="button button--primary button--large" type="submit">Aanmelden</button>
                <!-- Zelfde pagina als bij de klant (K00c), via het gedeelde include -->
                <a class="button button--tertiary" href="wachtwoord-vergeten.php">Wachtwoord vergeten?</a>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
