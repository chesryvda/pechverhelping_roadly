<?php
// Staat niet als V-scherm in Figma: zelfde pagina als K00h bij de klant (ALG4, #81).
// Niet hetzelfde als nieuw-wachtwoord.php: die pagina is voor de eerste aanmelding met een tijdelijk wachtwoord (ALG3).
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\PasswordReset;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';

// De link uit "wachtwoord vergeten": geldig = van een actieve pechverhelper, niet gebruikt en jonger dan 1 uur. Anders 'verlopen'.
$token = '';
if (isset($_GET['token'])) {
    $token = $_GET['token'];
}
$passwordReset = PasswordReset::getValidByToken($token);
if (!$passwordReset || $passwordReset['helper_id'] === null) {
    header('Location: wachtwoord-vergeten.php?verlopen');
    exit;
}

$helper = Helper::getById($passwordReset['helper_id']);
// Intussen gedeactiveerd? Dan werkt de link ook niet meer
if ($helper['is_active'] == 0) {
    header('Location: wachtwoord-vergeten.php?verlopen');
    exit;
}
$email = $helper['email'];
$formAction = 'wachtwoord-herstellen.php?token=' . $token;

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $helperToUpdate = new Helper();
        $helperToUpdate->setId($helper['helper_id']);
        $helperToUpdate->setPassword($_POST['new_password']);
        $helperToUpdate->updatePassword();

        // De link werkt daarna niet meer
        $usedReset = new PasswordReset();
        $usedReset->setId($passwordReset['reset_id']);
        $usedReset->markUsed();

        // Aanmelden met de groene melding, zoals K00i bij de klant
        header('Location: aanmelden.php?gewijzigd');
        exit;
    } catch (PDOException $e) {
        $error = 'Je wachtwoord kon niet worden opgeslagen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// De HTML staat in het gedeelde include, zodat klant en pechverhelper dezelfde pagina hebben
include __DIR__ . '/../includes/reset-password-page.php';
