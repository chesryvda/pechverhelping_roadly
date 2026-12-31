<?php
// Controle van de rol op de server (G-03). Zet dit bovenaan elke afgeschermde pagina,
// na bootstrap.php en na $role:
//   $role = 'pechverhelper';   // of 'klant' of 'admin'
//   include __DIR__ . '/../includes/check-role.php';
//
// - Niet aangemeld, of aangemeld met een andere rol? Dan naar de aanmeldpagina van de rol van deze pagina.
// - Een pechverhelper of admin met een tijdelijk wachtwoord kan alleen nieuw-wachtwoord.php openen (G-05).
// - Een pechverhelper die de admin intussen deactiveerde, wordt meteen afgemeld (A-15).
// Die twee dingen kunnen veranderen terwijl iemand aangemeld is, dus ze komen elke keer uit de database.
use Roadly\Models\Helper;
use Roadly\Models\Admin;

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== $role) {
    header('Location: aanmelden.php');
    exit;
}

$loggedInAccount = true;
if ($role === 'pechverhelper') {
    $loggedInAccount = Helper::getById($_SESSION['user_id']);
}
if ($role === 'admin') {
    $loggedInAccount = Admin::getById($_SESSION['user_id']);
}

// Het account bestaat niet meer of is gedeactiveerd: afmelden
if (!$loggedInAccount || ($role === 'pechverhelper' && $loggedInAccount['is_active'] == 0)) {
    $_SESSION = [];
    session_destroy();
    header('Location: aanmelden.php?gedeactiveerd');
    exit;
}

// Nog een tijdelijk wachtwoord: eerst een eigen wachtwoord kiezen
if ($role !== 'klant' && $loggedInAccount['must_change_password'] == 1 && basename($_SERVER['SCRIPT_NAME']) !== 'nieuw-wachtwoord.php') {
    header('Location: nieuw-wachtwoord.php');
    exit;
}
