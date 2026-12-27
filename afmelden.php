<?php
// Afmelden voor alle rollen (G-02). Werkt alleen via het POST-formulier van includes/logout-form.php,
// met een CSRF-token: zo kan een link of een andere website iemand niet afmelden.
// Daarna stuurt het door naar de aanmeldpagina van de rol.
require_once __DIR__ . '/bootstrap.php';
use Roadly\Models\Helper;

// De rol uit de sessie bepaalt naar welke aanmeldpagina we gaan. Niet aangemeld? Dan die van de klant.
$role = 'klant';
if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['klant', 'pechverhelper', 'admin'])) {
    $role = $_SESSION['role'];
}

$csrfIsValid = isset($_POST['csrf_token'], $_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

if (!empty($_POST) && $csrfIsValid) {
    // Een pechverhelper gaat offline, zodat hij geen voorstellen meer krijgt
    if ($role === 'pechverhelper') {
        try {
            $helper = new Helper();
            $helper->setId($_SESSION['user_id']);
            $helper->setShiftStatus('offline');
            $helper->updateShiftStatus();
        } catch (Exception $e) {
            // Lopende oproep of open voorstel: de status blijft staan, maar afmelden gaat wel door
        }
    }

    // De sessie leegmaken en afsluiten. Op een ander toestel blijft de gebruiker aangemeld (G-08).
    $_SESSION = [];
    session_destroy();
}

header('Location: ' . $role . '/aanmelden.php');
exit;
