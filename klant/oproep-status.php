<?php
// Geeft de status van de lopende oproepen van de klant terug voor fetch() in js/oproep-volgen.js (PRD K3).
// Deze pagina toont geen HTML: ze antwoordt met JSON.
// Ze leest alleen en wijzigt niets, dus GET zonder CSRF-token mag (PRD: CSRF bij elke AJAX-call die iets wijzigt).
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;

// JSON is tekst die gegevens bevat, bv. {"updatedAt":"14:32","calls":[...]}.
// JavaScript zet die tekst met response.json() terug om naar een object.
header('Content-Type: application/json; charset=UTF-8');

// Tijdelijk: later uit de sessie na het aanmelden
$customerId = 1;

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
