<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Admin;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'admin';
// Kop van deze pagina: aanmelden: logo en de rol
$headerType = 'login';

// Bij een fout toont het formulier het ingevulde e-mailadres opnieuw. Het wachtwoord nooit, om veiligheidsredenen.
$email = '';

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $email = trim($_POST['email']);
        if (empty($email) || empty($_POST['password'])) {
            throw new Exception('Vul je e-mail en je wachtwoord in.');
        }

        if (Admin::canLogin($email, $_POST['password'])) {
            $admin = Admin::getByEmail($email);

            // Nieuwe sessie-id na het aanmelden: een oude, gestolen id werkt dan niet meer
            session_regenerate_id(true);
            $_SESSION['role'] = 'admin';
            $_SESSION['user_id'] = $admin['admin_id'];

            // Een extra admin met een tijdelijk wachtwoord: eerst een eigen wachtwoord kiezen (G-05)
            if ($admin['must_change_password'] == 1) {
                header('Location: nieuw-wachtwoord.php');
                exit;
            }
            header('Location: dashboard.php');
            exit;
        }

        $error = 'E-mail of wachtwoord klopt niet.';
    } catch (PDOException $e) {
        $error = 'Aanmelden lukt nu niet. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roadly | Admin aanmelden</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include __DIR__ . "/../includes/header.php"; ?>

    <main id="main" tabindex="-1" class="wrapper">
        <section class="form" aria-labelledby="login-title">
            <h1 id="login-title">Aanmelden als beheerder</h1>

            <?php if (isset($error)): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <form class="form__fields" action="aanmelden.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input">
                    <label class="input__label" for="email">E-mail</label>
                    <div class="input__box">
                        <input class="input__control" id="email" name="email" type="email" autocomplete="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="input">
                    <label class="input__label" for="password">Wachtwoord</label>
                    <div class="input__box input__box--password">
                        <input class="input__control" id="password" name="password" type="password" autocomplete="current-password" aria-describedby="password-hint" required>
                        <!-- Wachtwoord tonen werkt pas met JS; zelfde knop als op klant/aanmelden.php -->
                        <button class="input__toggle" type="button" aria-label="Wachtwoord tonen">
                            <img class="input__toggle-icon" src="../assets/icons/eye.svg" alt="" width="24" height="24">
                        </button>
                    </div>
                    <p class="input__hint" id="password-hint">Minstens 8 tekens. Plakken en een wachtwoordmanager mogen.</p>
                </div>

                <button class="button button--primary form__button" type="submit">Aanmelden</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>
</body>
</html>
