<?php
// Controle van de rol op de server (G-03). Zet dit bovenaan elke afgeschermde pagina,
// meteen na bootstrap.php en $role, vóór de pagina iets verwerkt:
//   $role = 'pechverhelper';   // of 'klant' of 'admin'
//   include __DIR__ . '/../includes/check-role.php';
// Daarna staat de id van de aangemelde persoon in $_SESSION['user_id'].
//
// - Niet aangemeld, of aangemeld met een andere rol? Dan naar de aanmeldpagina van de rol van deze pagina.
// - Een pechverhelper of admin met een tijdelijk wachtwoord kan alleen nieuw-wachtwoord.php openen (G-05).
// - Een pechverhelper die de admin intussen deactiveerde, wordt meteen afgemeld (A-15).
// Die twee dingen kunnen veranderen terwijl iemand aangemeld is, dus ze komen elke keer uit de database.
//
// Een pagina die antwoordt op fetch() (AJAX) zet vooraf $isAjaxPage = true;
// Die krijgt geen doorverwijzing maar foutcode 401 ("niet aangemeld"): het script vangt die op met response.ok.
use Roadly\Models\Helper;
use Roadly\Models\Admin;

$roleCheckRedirect = '';

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== $role) {
    $roleCheckRedirect = 'aanmelden.php';
} else {
    $loggedInAccount = true;
    if ($role === 'pechverhelper') {
        $loggedInAccount = Helper::getById($_SESSION['user_id']);
    }
    if ($role === 'admin') {
        $loggedInAccount = Admin::getById($_SESSION['user_id']);
    }

    if (!$loggedInAccount || ($role === 'pechverhelper' && $loggedInAccount['is_active'] == 0)) {
        // Het account bestaat niet meer of is gedeactiveerd: afmelden
        $_SESSION = [];
        session_destroy();
        $roleCheckRedirect = 'aanmelden.php?gedeactiveerd';
    } elseif ($role !== 'klant' && $loggedInAccount['must_change_password'] == 1 && basename($_SERVER['SCRIPT_NAME']) !== 'nieuw-wachtwoord.php') {
        // Nog een tijdelijk wachtwoord: eerst een eigen wachtwoord kiezen
        $roleCheckRedirect = 'nieuw-wachtwoord.php';
    }
}

if ($roleCheckRedirect !== '') {
    if (isset($isAjaxPage)) {
        http_response_code(401);
        exit;
    }
    header('Location: ' . $roleCheckRedirect);
    exit;
}
