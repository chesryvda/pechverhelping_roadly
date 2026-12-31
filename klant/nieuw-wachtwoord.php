<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Customer;
use Roadly\Models\PasswordReset;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';

// De link uit "wachtwoord vergeten": geldig = van een klant, niet gebruikt en jonger dan 1 uur. Anders K00g.
$token = '';
if (isset($_GET['token'])) {
    $token = $_GET['token'];
}
$passwordReset = PasswordReset::getValidByToken($token);
if (!$passwordReset || $passwordReset['customer_id'] === null) {
    header('Location: wachtwoord-vergeten.php?verlopen');
    exit;
}

$customer = Customer::getById($passwordReset['customer_id']);
$email = $customer['email'];
$formAction = 'nieuw-wachtwoord.php?token=' . $token;

if (!empty($_POST)) {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        $customerToUpdate = new Customer();
        $customerToUpdate->setId($customer['customer_id']);
        $customerToUpdate->setPassword($_POST['new_password']);
        $customerToUpdate->updatePassword();

        // De link werkt daarna niet meer
        $usedReset = new PasswordReset();
        $usedReset->setId($passwordReset['reset_id']);
        $usedReset->markUsed();

        // K00i: aanmelden met de groene melding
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
