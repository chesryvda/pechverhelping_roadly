<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;

// De automatische toewijzing van een oproep aan een pechverhelper (PRD S1 en §4 Toewijzing).
// Werkt met de tabel call_offers: één rij per voorstel van 60 seconden.
// In calls schrijft deze klasse nooit zelf: dat gebeurt via Call::updateStatus().
class Assignment
{
    // Afstand in vogelvlucht tussen twee punten op aarde, in km (formule van Haversine).
    // Bv. Gent (51.0504, 3.7228) tot Deinze (50.9869, 3.5270) is ongeveer 15 km.
    public static function distanceKm($lat1, $lng1, $lat2, $lng2)
    {
        // De aarde is (bijna) een bol met deze straal
        $earthRadiusKm = 6371;

        // Het verschil tussen de twee punten, van graden naar radialen: sin() en cos() rekenen in radialen
        $latDifference = deg2rad($lat2 - $lat1);
        $lngDifference = deg2rad($lng2 - $lng1);

        // Tussenresultaat van Haversine, altijd tussen 0 (zelfde punt) en 1 (andere kant van de aarde).
        // cos() van de breedtegraden zorgt ervoor dat een lengtegraad korter wordt naar de polen toe.
        $a = sin($latDifference / 2) * sin($latDifference / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDifference / 2) * sin($lngDifference / 2);

        // De hoek tussen de twee punten, gezien vanuit het midden van de aarde (in radialen)
        $angle = 2 * asin(sqrt($a));

        // Hoek × straal = de afstand over het aardoppervlak
        return $angle * $earthRadiusKm;
    }

    // Haalt de oproep op met wat de toewijzing nodig heeft: status, locatie en voertuigtype, of false.
    // Het voertuigtype staat niet in calls: we zoeken het via het abonnement (subscriptions) op in vehicles.
    public static function getCallForAssignment($callId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT calls.call_id, calls.status, calls.latitude, calls.longitude, vehicles.vehicle_type
            FROM calls
            JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE calls.call_id = :call_id');
        $statement->bindValue(':call_id', $callId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // true als de pechverhelper nu al een voorstel heeft waarop hij nog niet antwoordde.
    // Zo krijgt niemand twee voorstellen tegelijk.
    public static function hasOpenOffer($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT COUNT(*) AS open_offers FROM call_offers WHERE helper_id = :helper_id AND response IS NULL');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['open_offers'] > 0;
    }

    // true als de pechverhelper deze oproep al eens voorgesteld kreeg (met eender welk antwoord).
    // Dezelfde oproep gaat nooit twee keer naar dezelfde pechverhelper (UNIQUE KEY in call_offers).
    public static function wasOffered($callId, $helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT COUNT(*) AS offers FROM call_offers WHERE call_id = :call_id AND helper_id = :helper_id');
        $statement->bindValue(':call_id', $callId);
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['offers'] > 0;
    }

    // Geeft de helper_id van de dichtstbijzijnde geschikte pechverhelper, of false als er geen is (PRD S1).
    public static function findNearestHelper($callId)
    {
        $call = Assignment::getCallForAssignment($callId);
        if (!$call) {
            return false;
        }

        $nearestHelperId = false;
        $nearestDistanceKm = 0;

        // Beschikbaar, recente locatie en kan dit voertuigtype vervoeren: zie Helper::getAvailableHelpers()
        foreach (Helper::getAvailableHelpers($call['vehicle_type']) as $helper) {
            // Al bezig met een oproep, al een voorstel open, of deze oproep al eens gekregen: overslaan
            if (Helper::hasActiveCall($helper['helper_id'])) {
                continue;
            }
            if (Assignment::hasOpenOffer($helper['helper_id'])) {
                continue;
            }
            if (Assignment::wasOffered($callId, $helper['helper_id'])) {
                continue;
            }

            $distanceKm = Assignment::distanceKm($call['latitude'], $call['longitude'], $helper['current_lat'], $helper['current_lng']);

            // De eerste kandidaat, of iemand die dichterbij is dan de vorige beste
            if ($nearestHelperId === false || $distanceKm < $nearestDistanceKm) {
                $nearestHelperId = $helper['helper_id'];
                $nearestDistanceKm = $distanceKm;
            }
        }

        return $nearestHelperId;
    }

    // Maakt een voorstel van 60 seconden: een rij in call_offers zonder antwoord (response NULL).
    // offered_at krijgt in de database vanzelf het huidige uur.
    public static function createOffer($callId, $helperId)
    {
        $conn = Db::getConnection();
        $query = $conn->prepare('INSERT INTO call_offers (call_id, helper_id) VALUES (:call_id, :helper_id)');
        $query->bindValue(':call_id', $callId);
        $query->bindValue(':helper_id', $helperId);
        return $query->execute();
    }

    // Stelt de oproep voor aan de dichtstbijzijnde geschikte pechverhelper (PRD S1).
    // Is er niemand, dan gaat de oproep terug naar 'wachten', zodat de admin ze ziet (vangnet).
    // Geeft true terug als er een voorstel gemaakt is.
    public static function offerCall($callId)
    {
        $call = Assignment::getCallForAssignment($callId);

        // Alleen een oproep die wacht of toegewezen is, kan (opnieuw) voorgesteld worden
        if (!$call || ($call['status'] !== 'wachten' && $call['status'] !== 'toegewezen')) {
            return false;
        }

        $callToUpdate = new Call();
        $callToUpdate->setId($callId);

        $nearestHelperId = Assignment::findNearestHelper($callId);

        if ($nearestHelperId !== false) {
            Assignment::createOffer($callId, $nearestHelperId);

            // Alleen opslaan als de status echt verandert
            if ($call['status'] !== 'toegewezen') {
                $callToUpdate->setStatus('toegewezen');
                $callToUpdate->updateStatus();
            }
            return true;
        }

        // Geen kandidaat meer: terug naar wachten, maar geen overbodige UPDATE als ze al wacht
        if ($call['status'] !== 'wachten') {
            $callToUpdate->setStatus('wachten');
            $callToUpdate->updateStatus();
        }
        return false;
    }

    // Probeert elke wachtende oproep voor te stellen, de oudste eerst
    public static function assignWaitingCalls()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT call_id FROM calls WHERE status = 'wachten' ORDER BY created_at");
        $statement->execute();
        $waitingCalls = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($waitingCalls as $waitingCall) {
            Assignment::offerCall($waitingCall['call_id']);
        }
    }

    // Zet een voorstel op 'geen-antwoord': niet antwoorden binnen 60 s telt als weigering (PRD Toewijzing)
    public static function markNoAnswer($offerId)
    {
        $conn = Db::getConnection();
        $query = $conn->prepare("UPDATE call_offers SET response = 'geen-antwoord', responded_at = NOW() WHERE offer_id = :offer_id AND response IS NULL");
        $query->bindValue(':offer_id', $offerId);
        return $query->execute();
    }

    // Voorstellen ouder dan 60 seconden zonder antwoord worden 'geen-antwoord',
    // en de oproep gaat naar de volgende kandidaat (of terug naar 'wachten' als er niemand meer is)
    public static function expireOffers()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT offer_id, call_id FROM call_offers WHERE response IS NULL AND offered_at < NOW() - INTERVAL 60 SECOND');
        $statement->execute();
        $expiredOffers = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($expiredOffers as $expiredOffer) {
            Assignment::markNoAnswer($expiredOffer['offer_id']);

            // offerCall() doet niets als de oproep intussen niet meer wacht of toegewezen is (bv. geannuleerd)
            Assignment::offerCall($expiredOffer['call_id']);
        }
    }

    // De volledige controle, zonder cron (T-08): loopt bij elke AJAX-vraag (nu via locatie-opslaan.php).
    // Eerst de verlopen voorstellen, zodat wie niet antwoordde weer vrij is voor de wachtende oproepen.
    // Let op: zonder transacties kunnen twee vragen op exact hetzelfde moment dezelfde oproep
    // aan twee pechverhelpers voorstellen. Met een vraag per 30 seconden is dat onwaarschijnlijk.
    public static function checkAll()
    {
        Assignment::expireOffers();
        Assignment::assignWaitingCalls();
    }
}
