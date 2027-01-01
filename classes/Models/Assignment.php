<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Price;
use PDO;
use Exception;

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
    // Zo krijgt niemand twee voorstellen tegelijk. Alleen voor een oproep die nog toegewezen is:
    // annuleert de klant, dan is de pechverhelper meteen weer vrij.
    public static function hasOpenOffer($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) AS open_offers FROM call_offers
            JOIN calls ON calls.call_id = call_offers.call_id
            WHERE call_offers.helper_id = :helper_id AND call_offers.response IS NULL AND calls.status = 'toegewezen'");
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
        $statement = $conn->prepare('SELECT offer_id, call_id FROM call_offers WHERE response IS NULL AND offered_at < NOW() - INTERVAL :offer_seconds SECOND');
        $statement->bindValue(':offer_seconds', Assignment::getOfferSeconds(), PDO::PARAM_INT);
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

    // Een voorstel loopt 60 seconden (PRD S1). Het getal staat alleen hier, ook expireOffers() gebruikt het.
    public static function getOfferSeconds()
    {
        return 60;
    }

    // Het open voorstel van de pechverhelper (response NULL), het nieuwste eerst, of false.
    // Met de oproep erbij (status, soort pech, plaats) en het voertuigtype.
    // seconds_passed rekent de database uit met haar eigen klok, dezelfde die offered_at invulde.
    public static function getOpenOffer($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT call_offers.offer_id, call_offers.call_id,
                TIMESTAMPDIFF(SECOND, call_offers.offered_at, NOW()) AS seconds_passed,
                calls.status, calls.breakdown_type, calls.postal_code, calls.city, calls.latitude, calls.longitude,
                vehicles.vehicle_type
            FROM call_offers
            JOIN calls ON calls.call_id = call_offers.call_id
            JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            WHERE call_offers.helper_id = :helper_id AND call_offers.response IS NULL
            ORDER BY call_offers.offered_at DESC
            LIMIT 1');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Weigeringen deze kalenderweek (maandag tot zondag), zoals het commentaar bij call_offers in schema.sql.
    // Niet antwoorden telt ook als weigering. Een voorstel voor een oproep die de klant annuleerde, telt niet:
    // daar kon de pechverhelper niets aan doen.
    public static function countRefusalsThisWeek($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) AS refusals FROM call_offers
            JOIN calls ON calls.call_id = call_offers.call_id
            WHERE call_offers.helper_id = :helper_id
            AND call_offers.response IN ('geweigerd', 'geen-antwoord')
            AND calls.status <> 'geannuleerd'
            AND YEARWEEK(call_offers.offered_at, 3) = YEARWEEK(NOW(), 3)");
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['refusals'];
    }

    // Alles wat de inbox van de pechverhelper toont, berekend uit de database.
    // inbox.php gebruikt het bij het laden, voorstel-ophalen.php elke 5 seconden.
    // Toestanden: 'offline', 'pauze', 'lopende-oproep', 'voorstel', 'geannuleerd' of 'geen-voorstel'.
    public static function getInboxData($helperId)
    {
        $refusalsThisWeek = Assignment::countRefusalsThisWeek($helperId);

        $inboxData = [
            'state' => 'geen-voorstel',
            'offerId' => 0,
            'title' => '',
            'distance' => '',
            'vehicleType' => '',
            'place' => '',
            'secondsLeft' => 0,
            'refusalsThisWeek' => $refusalsThisWeek,
            'maxRefusals' => Helper::getMaxRefusalsPerWeek(),
            'canRefuse' => Helper::canRefuse($refusalsThisWeek),
        ];

        $helper = Helper::getById($helperId);
        if (!$helper) {
            return $inboxData;
        }

        // Uitgeklokt of in pauze: geen voorstellen
        if ($helper['shift_status'] !== 'beschikbaar') {
            $inboxData['state'] = $helper['shift_status'];
            return $inboxData;
        }

        if (Helper::hasActiveCall($helperId)) {
            $inboxData['state'] = 'lopende-oproep';
            return $inboxData;
        }

        $offer = Assignment::getOpenOffer($helperId);
        if (!$offer) {
            return $inboxData;
        }

        if ($offer['status'] === 'geannuleerd') {
            $inboxData['state'] = 'geannuleerd';
            return $inboxData;
        }

        // Verlopen maar nog niet op geen-antwoord gezet: dat doet de volgende checkAll()
        $secondsLeft = Assignment::getOfferSeconds() - $offer['seconds_passed'];
        if ($offer['status'] !== 'toegewezen' || $secondsLeft <= 0) {
            return $inboxData;
        }

        // Het voorstel: alleen afstand, voertuigtype en gemeente. Klantgegevens pas na het aanvaarden (PRD P3).
        $distanceKm = Assignment::distanceKm($helper['current_lat'], $helper['current_lng'], $offer['latitude'], $offer['longitude']);
        $vehicleTypeLabels = Helper::getVehicleTypeLabels();

        $inboxData['state'] = 'voorstel';
        $inboxData['offerId'] = $offer['offer_id'];
        $inboxData['title'] = Call::getBreakdownTypeLabel($offer['breakdown_type']);
        $inboxData['distance'] = Call::formatDistance($distanceKm);
        $inboxData['vehicleType'] = $vehicleTypeLabels[$offer['vehicle_type']];
        $inboxData['place'] = $offer['postal_code'] . ' ' . $offer['city'];
        $inboxData['secondsLeft'] = $secondsLeft;
        return $inboxData;
    }

    // Bewaart het antwoord op een voorstel ('aanvaard' of 'geweigerd') met het huidige uur
    public static function saveResponse($offerId, $response)
    {
        $conn = Db::getConnection();
        $query = $conn->prepare('UPDATE call_offers SET response = :response, responded_at = NOW() WHERE offer_id = :offer_id AND response IS NULL');
        $query->bindValue(':response', $response);
        $query->bindValue(':offer_id', $offerId);
        return $query->execute();
    }

    // Geeft het open voorstel terug als het van deze pechverhelper is en nog loopt, anders een Exception.
    // Controleert ook dat de klant de oproep niet geannuleerd heeft.
    public static function getOfferToAnswer($offerId, $helperId)
    {
        $offer = Assignment::getOpenOffer($helperId);
        if (!$offer || $offer['offer_id'] != $offerId) {
            throw new Exception('Dit voorstel is verlopen of niet voor jou.');
        }

        $call = Assignment::getCallForAssignment($offer['call_id']);
        if (!$call || $call['status'] !== 'toegewezen') {
            throw new Exception('De klant heeft deze oproep geannuleerd.');
        }

        if ($offer['seconds_passed'] >= Assignment::getOfferSeconds()) {
            throw new Exception('Dit voorstel is verlopen.');
        }

        return $offer;
    }

    // Aanvaarden met één tik (PRD P3): het voorstel wordt 'aanvaard',
    // de oproep krijgt de pechverhelper, status 'onderweg' en accepted_at.
    public static function acceptOffer($offerId, $helperId)
    {
        // Eerst alle controles, pas daarna opslaan: zo staat een voorstel nooit op aanvaard voor een geannuleerde oproep
        $offer = Assignment::getOfferToAnswer($offerId, $helperId);

        Assignment::saveResponse($offer['offer_id'], 'aanvaard');

        $call = new Call();
        $call->setId($offer['call_id']);
        $call->setHelperId($helperId);
        return $call->accept();
    }

    // Weigeren (max. 3 per kalenderweek, PRD Toewijzing): het voorstel wordt 'geweigerd'
    // en de oproep gaat naar de volgende kandidaat (of terug naar 'wachten').
    public static function refuseOffer($offerId, $helperId)
    {
        $offer = Assignment::getOfferToAnswer($offerId, $helperId);

        if (!Helper::canRefuse(Assignment::countRefusalsThisWeek($helperId))) {
            throw new Exception('Je hebt deze week al ' . Helper::getMaxRefusalsPerWeek() . ' keer geweigerd. Je kan dit voorstel alleen nog aanvaarden.');
        }

        Assignment::saveResponse($offer['offer_id'], 'geweigerd');
        return Assignment::offerCall($offer['call_id']);
    }

    // Binnen deze afstand (0,1 km = ±100 m) is de pechverhelper bij de klant (PRD P3)
    public static function getArrivalDistanceKm()
    {
        return 0.1;
    }

    // Is de pechverhelper binnen ±100 m van zijn klant, dan wordt de oproep 'bezig' met arrived_at.
    // Loopt bij elke locatie-update (locatie-opslaan.php). Geeft true als de status nu veranderd is.
    public static function checkArrival($helperId, $lat, $lng)
    {
        $activeCall = Helper::getActiveCall($helperId);

        // Alleen een oproep die nog onderweg is: wie al bezig is, blijft bezig
        if (!$activeCall || $activeCall['status'] !== 'onderweg') {
            return false;
        }

        $distanceKm = Assignment::distanceKm($lat, $lng, $activeCall['latitude'], $activeCall['longitude']);
        if ($distanceKm > Assignment::getArrivalDistanceKm()) {
            return false;
        }

        $call = new Call();
        $call->setId($activeCall['call_id']);
        return $call->markArrived();
    }

    // Sluit het dossier af met 'opgelost' of 'garage' (PRD P3). Bij 'garage' is het probleem verplicht.
    // Was het een extra oproep (extra_fee > 0), dan komt er één factuur bij (T-07).
    // Geeft true als de oproep nu afgesloten is, false als ze al afgesloten was (bv. na een tweede klik).
    public static function closeCall($callId, $helperId, $status, $problem, $garage)
    {
        if ($status !== 'opgelost' && $status !== 'garage') {
            throw new Exception('Kies opgelost of doorverwezen naar garage.');
        }

        $problem = trim($problem);
        $garage = trim($garage);

        if ($status === 'garage' && $problem === '') {
            throw new Exception('Vul in wat het probleem is.');
        }

        // calls.garage is VARCHAR(150) in schema.sql
        if (mb_strlen($garage) > 150) {
            throw new Exception('De naam van de garage mag maximaal 150 tekens lang zijn.');
        }

        // Een leeg veld wordt NULL in de database. Bij opgelost is er geen garage.
        if ($problem === '') {
            $problem = null;
        }
        if ($garage === '' || $status === 'opgelost') {
            $garage = null;
        }

        $call = new Call();
        $call->setId($callId);
        $call->setStatus($status);
        $call->setProblem($problem);
        $call->setGarage($garage);

        // Alleen de klik die de oproep echt afsloot, mag een factuur maken: zo komt er nooit een tweede
        if (!$call->close($helperId)) {
            return false;
        }

        $closedCall = Call::getById($callId);
        if ($closedCall['extra_fee'] > 0) {
            $invoice = new Invoice();
            $invoice->setCallId($callId);
            $invoice->setAmount(Price::getExtraCallPrice());
            $invoice->setInvoiceDate(date('Y-m-d'));
            $invoice->setPaymentMethod('invoice');
            $invoice->save();
        }

        return true;
    }

    // ---- Toegevoegd door Admin (AD2, #91): een oproep manueel toewijzen ----

    // De pechverhelpers die deze oproep nu als voorstel mogen krijgen, met de afstand tot de klant, de dichtstbijzijnde eerst.
    // Dezelfde regels als findNearestHelper(): beschikbaar, recente locatie, juist voertuigtype,
    // geen lopende oproep of open voorstel, en deze oproep nog niet eerder gekregen.
    public static function getCandidatesForCall($callId)
    {
        $call = Assignment::getCallForAssignment($callId);
        if (!$call) {
            return [];
        }

        $candidates = [];
        foreach (Helper::getAvailableHelpers($call['vehicle_type']) as $helper) {
            if (Helper::hasActiveCall($helper['helper_id'])) {
                continue;
            }
            if (Assignment::hasOpenOffer($helper['helper_id'])) {
                continue;
            }
            if (Assignment::wasOffered($callId, $helper['helper_id'])) {
                continue;
            }

            $helperRow = Helper::getById($helper['helper_id']);
            $candidates[] = [
                'helper_id' => $helper['helper_id'],
                'name' => $helperRow['first_name'] . ' ' . $helperRow['last_name'],
                'distance_km' => Assignment::distanceKm($call['latitude'], $call['longitude'], $helper['current_lat'], $helper['current_lng']),
            ];
        }

        // De dichtstbijzijnde eerst
        usort($candidates, function ($first, $second) {
            if ($first['distance_km'] < $second['distance_km']) {
                return -1;
            }
            return 1;
        });
        return $candidates;
    }

    // De admin wijst een wachtende oproep toe: de gekozen pechverhelper krijgt een voorstel van 60 seconden (PRD A1)
    // en de oproep gaat op Toegewezen. Weigert hij of antwoordt hij niet, dan zoekt de automatische toewijzing verder.
    public static function assignManually($callId, $helperId)
    {
        $call = Assignment::getCallForAssignment($callId);
        if (!$call || $call['status'] !== 'wachten') {
            throw new Exception('Deze oproep wacht niet meer op hulp. Vernieuw de pagina.');
        }

        // Opnieuw controleren op de server: de lijst kan veranderd zijn sinds de dialoog openging
        $isCandidate = false;
        foreach (Assignment::getCandidatesForCall($callId) as $candidate) {
            if ($candidate['helper_id'] == $helperId) {
                $isCandidate = true;
            }
        }
        if (!$isCandidate) {
            throw new Exception('Deze pechverhelper kan deze oproep nu niet krijgen. Kies een andere.');
        }

        Assignment::createOffer($callId, $helperId);

        $callToUpdate = new Call();
        $callToUpdate->setId($callId);
        $callToUpdate->setStatus('toegewezen');
        $callToUpdate->updateStatus();
        return true;
    }

    // Het antwoord van de pechverhelper op een voorstel (PRD P3, ALG6 #64): aanvaard of geweigerd.
    // acceptOffer() en refuseOffer() controleren of het voorstel van hem is en nog loopt.
    public static function respondToOffer($offerId, $helperId, $response)
    {
        if ($response === 'aanvaard') {
            Assignment::acceptOffer($offerId, $helperId);
        } elseif ($response === 'geweigerd') {
            Assignment::refuseOffer($offerId, $helperId);
        } else {
            throw new Exception('Kies aanvaarden of weigeren.');
        }
    }
}
