<?php
// Geeft de status van de lopende oproepen van de klant terug voor fetch() in js/oproep-volgen.js (PRD K3).
// Deze pagina toont geen HTML: ze antwoordt met JSON.
// Ze leest alleen en wijzigt niets, dus GET zonder CSRF-token mag (PRD: CSRF bij elke AJAX-call die iets wijzigt).
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;

$role = 'klant';
// Deze pagina antwoordt op fetch(): niet aangemeld geeft foutcode 401 in plaats van een doorverwijzing
$isAjaxPage = true;
// Alleen een aangemelde klant, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// JSON is tekst die gegevens bevat, bv. {"updatedAt":"14:32","calls":[...]}.
// JavaScript zet die tekst met response.json() terug om naar een object.
header('Content-Type: application/json; charset=UTF-8');

// De aangemelde klant (ALG2)
$customerId = $_SESSION['user_id'];

try {
    // Alleen de oproepen van deze klant, en alleen wat het dashboard nodig heeft (zie Call::getLiveStatus())
    echo json_encode(Call::getLiveStatus($customerId));
} catch (PDOException $e) {
    // Databasefout: de technische melding alleen in het logbestand, niet naar de klant
    error_log('oproep-status.php: ' . $e->getMessage());
    // Foutcode 500 ("fout op de server"): fetch() in oproep-volgen.js weet zo dat het niet gelukt is
    http_response_code(500);
    echo json_encode(['error' => 'Je status kon niet worden vernieuwd.']);
}
