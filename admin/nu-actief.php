<?php
// Geeft de lopende oproepen en de status van de pechverhelpers terug voor fetch() in js/admin/nu-actief.js (#96).
// Deze pagina toont geen HTML: ze antwoordt met JSON.
// Ze leest alleen en wijzigt niets, dus GET zonder CSRF-token mag (PRD: CSRF bij elke AJAX-call die iets wijzigt).
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Call;
use Roadly\Models\Helper;
use Roadly\Format;

$role = 'admin';
// Deze pagina antwoordt op fetch(): niet aangemeld geeft foutcode 401 in plaats van een doorverwijzing
$isAjaxPage = true;
// Alleen een aangemelde admin, vóór de pagina iets verwerkt (G-03)
include __DIR__ . '/../includes/check-role.php';

// JSON is tekst die gegevens bevat, bv. {"updatedAt":"14:32","calls":[...],"helpers":[...]}.
// JavaScript zet die tekst met response.json() terug om naar een object.
header('Content-Type: application/json; charset=UTF-8');

try {
    echo json_encode([
        // Het uur van deze gegevens, voor de melding als vernieuwen niet lukt
        'updatedAt' => Format::time(date('Y-m-d H:i:s')),
        'calls' => Call::getActiveListForAdmin(),
        'helpers' => Helper::getStatusListForAdmin(),
    ]);
} catch (PDOException $e) {
    // Databasefout: de technische melding alleen in het logbestand, niet naar de admin
    error_log('nu-actief.php: ' . $e->getMessage());
    // Foutcode 500 ("fout op de server"): fetch() in nu-actief.js weet zo dat het niet gelukt is
    http_response_code(500);
    echo json_encode(['error' => 'De lijst kon niet worden vernieuwd.']);
}
