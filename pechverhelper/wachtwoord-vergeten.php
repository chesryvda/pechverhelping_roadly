<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\PasswordReset;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'pechverhelper';

// Staat niet als V-scherm in Figma: zelfde pagina als K00c, K00f en K00g ("Geldt voor klanten en pechverhelpers").
// Toestanden: 'leeg', 'link-getoond' (de link staat op het scherm) en 'link-verlopen' (ouder dan 1 uur of al gebruikt)
$resetState = 'leeg';
if (isset($_GET['verlopen'])) {
    $resetState = 'link-verlopen';
}

$email = '';
$extraValue = '';
$resetLink = '';

if (!empty($_POST)) {
    $email = trim($_POST['email']);
    $extraValue = trim($_POST['employee_number']);

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // Alleen een link als het e-mailadres bestaat, het personeelsnummer klopt en het account actief is.
        // Anders één algemene melding: zo kan niemand uitzoeken welke e-mailadressen bestaan.
        $helper = Helper::getByEmail($email);
        if (!$helper || $helper['is_active'] == 0 || $helper['employee_number'] === null || strtoupper($extraValue) !== strtoupper($helper['employee_number'])) {
            throw new Exception('Deze gegevens horen niet bij een account. Kijk ze na en probeer opnieuw.');
        }

        $passwordReset = new PasswordReset();
        $passwordReset->setHelperId($helper['helper_id']);
        $passwordReset->save();

        $resetLink = 'wachtwoord-herstellen.php?token=' . $passwordReset->getToken();
        $resetState = 'link-getoond';
    } catch (PDOException $e) {
        $error = 'De link kon niet worden aangemaakt. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// De HTML staat in het gedeelde include, zodat klant en pechverhelper dezelfde pagina hebben
include __DIR__ . '/../includes/forgot-password-page.php';
