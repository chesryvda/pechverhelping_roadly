<?php
// Ontvangt de locatie van de pechverhelper via fetch() uit js/pechverhelper/locatie.js (PRD P2).
// Deze pagina toont geen HTML: ze antwoordt alleen met een korte tekst voor het script.
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Helper;
use Roadly\Models\Assignment;

$role = 'pechverhelper';
// Deze pagina antwoordt op fetch(): niet aangemeld geeft foutcode 401 in plaats van een doorverwijzing
$isAjaxPage = true;
// Alleen een aangemelde pechverhelper, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

header('Content-Type: text/plain; charset=UTF-8');

// De aangemelde pechverhelper (ALG2)
$helperId = $_SESSION['user_id'];

$lat = '';
if (isset($_POST['lat'])) {
    $lat = $_POST['lat'];
}
$lng = '';
if (isset($_POST['lng'])) {
    $lng = $_POST['lng'];
}

try {
    // Gegevens wijzigen kan alleen met POST, nooit via een GET-link
    if (empty($_POST)) {
        throw new Exception('Stuur je locatie met een formulier (POST).');
    }
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        throw new Exception('Je sessie is verlopen. Herlaad de pagina.');
    }

    $locationHelper = new Helper();
    $locationHelper->setId($helperId);
    $locationHelper->setCurrentLat($lat);
    $locationHelper->setCurrentLng($lng);
    $locationHelper->updateLocation();

    // Binnen ±100 m van de klant wordt de lopende oproep vanzelf 'bezig' (PRD P3).
    // De getters geven de locatie die de setters hierboven al controleerden.
    Assignment::checkArrival($helperId, $locationHelper->getCurrentLat(), $locationHelper->getCurrentLng());

    // Zonder cron (T-08): bij elke locatie-update kijkt de server of er oproepen voorgesteld moeten worden
    Assignment::checkAll();

    echo 'ok';
} catch (PDOException $e) {
    // Foutcode 500 ("fout op de server"): fetch() in locatie.js weet zo dat het niet gelukt is
    http_response_code(500);
    echo 'Je locatie kon niet worden opgeslagen. Probeer het later opnieuw.';
} catch (Exception $e) {
    // Foutcode 400 ("fout verzoek"): zonder foutcode denkt fetch() in locatie.js dat alles gelukt is
    http_response_code(400);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
