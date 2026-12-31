<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Customer;
use Roadly\Models\PasswordReset;
include __DIR__ . '/../includes/csrf.php';

// Rol van deze pagina: de header en de footer tonen de juiste variant
$role = 'klant';

// Toestanden (Figma):
//   'leeg'          K00c eerste keer op de pagina
//   'link-getoond'  K00f de pagina toont de link zelf, er wordt geen mail verstuurd
//   'link-verlopen' K00g de klant klikte op een link die ouder is dan 1 uur of al gebruikt was
$resetState = 'leeg';
if (isset($_GET['verlopen'])) {
    $resetState = 'link-verlopen';
}

$email = '';
$extraValue = '';
$resetLink = '';

if (!empty($_POST)) {
    $email = trim($_POST['email']);
    $extraValue = trim($_POST['birth_date']);

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }

        // Eerst de vorm van de datum controleren, voor iedereen: zo verraadt een foutmelding niet of het e-mailadres bestaat
        $birthDateCheck = new Customer();
        $birthDateCheck->setBirthDate($extraValue);

        // Alleen een link als het e-mailadres bestaat én de geboortedatum klopt. Anders één algemene melding.
        $customer = Customer::getByEmail($email);
        if (!$customer || $customer['birth_date'] !== $birthDateCheck->getBirthDate()) {
            throw new Exception('Deze gegevens horen niet bij een account. Kijk ze na en probeer opnieuw.');
        }

        $passwordReset = new PasswordReset();
        $passwordReset->setCustomerId($customer['customer_id']);
        $passwordReset->save();

        $resetLink = 'nieuw-wachtwoord.php?token=' . $passwordReset->getToken();
        $resetState = 'link-getoond';
    } catch (PDOException $e) {
        $error = 'De link kon niet worden aangemaakt. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// De HTML staat in het gedeelde include, zodat klant en pechverhelper dezelfde pagina hebben
include __DIR__ . '/../includes/forgot-password-page.php';
