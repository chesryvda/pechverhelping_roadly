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
}
