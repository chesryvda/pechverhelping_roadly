<?php
// Geeft de inbox van de pechverhelper terug voor fetch() in js/pechverhelper/voorstel.js (PRD P3).
// Eerst start de controle op verlopen voorstellen en wachtende oproepen (T-08, zonder cron).
// Deze pagina toont geen HTML: ze antwoordt met JSON.
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Assignment;

$role = 'pechverhelper';
// Deze pagina antwoordt op fetch(): niet aangemeld geeft foutcode 401 in plaats van een doorverwijzing
$isAjaxPage = true;
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

// JSON is tekst die gegevens bevat, bv. {"state":"voorstel","secondsLeft":48}.
// JavaScript zet die tekst met response.json() terug om naar een object.
header('Content-Type: application/json; charset=UTF-8');

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

try {
    // De controle hieronder wijzigt gegevens: dat kan alleen met POST, nooit via een GET-link
    if (empty($_POST)) {
        throw new Exception('Vraag het voorstel op met een formulier (POST).');
    }
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        throw new Exception('Je sessie is verlopen. Herlaad de pagina.');
    }

    Assignment::checkAll();

    // json_encode() zet de PHP-array om naar JSON-tekst
    echo json_encode(Assignment::getInboxData($helperId));
} catch (PDOException $e) {
    // Foutcode 500 ("fout op de server"): fetch() in voorstel.js weet zo dat het niet gelukt is
    http_response_code(500);
    echo json_encode(['error' => 'Het voorstel kon niet worden opgehaald. Probeer het later opnieuw.']);
} catch (Exception $e) {
    // Foutcode 400 ("fout verzoek"): zonder foutcode denkt fetch() in voorstel.js dat alles gelukt is
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
