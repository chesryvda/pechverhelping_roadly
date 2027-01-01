<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Format;
use Roadly\Price;
use PDO;
use Exception;

// Eén pechoproep (tabel calls), met de labels en de opmaak op één plek voor alle pagina's.
// Dit is de basis uit issue #42. Een oproep maken, toewijzen, aanvaarden of afsluiten
// komt erbij in de issues van de klant (KB2, KB4, KB5), de pechverhelper (PV3–PV5) en de admin (AD1, AD2).
class Call
{
    private $id;
    private $subscriptionId;
    private $helperId;
    private $status;
    private $licensePlate;
    private $breakdownType;
    private $description;
    private $contactPhone;
    private $latitude;
    private $longitude;
    private $street;
    private $postalCode;
    private $city;
    private $locationDetail;
    private $extraFee = 0;
    private $problem;
    private $garage;
    private $acceptedAt;
    private $arrivedAt;
    private $closedAt;

    // Haalt één oproep op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($callId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM calls WHERE call_id = :call_id');
        $statement->bindValue(':call_id', $callId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Status zoals calls.status in database/schema.sql => tekst op de badge.
    // De code is ook de CSS-klasse van de badge (badge--onderweg).
    public static function getStatuses()
    {
        return [
            'wachten' => 'Wachten op hulp',
            'toegewezen' => 'Toegewezen',
            'onderweg' => 'Onderweg',
            'bezig' => 'Bezig',
            'opgelost' => 'Opgelost',
            'garage' => 'Doorverwezen naar garage',
            'geannuleerd' => 'Geannuleerd',
        ];
    }

    public static function getStatusLabel($status)
    {
        $statuses = Call::getStatuses();
        return $statuses[$status];
    }

    // Soort pech zoals calls.breakdown_type in database/schema.sql => tekst op het scherm
    public static function getBreakdownTypes()
    {
        return [
            'battery' => 'Batterij leeg',
            'tyre' => 'Lekke band',
            'engine' => 'Motorpanne',
            'other' => 'Iets anders',
        ];
    }

    public static function getBreakdownTypeLabel($breakdownType)
    {
        $breakdownTypes = Call::getBreakdownTypes();
        return $breakdownTypes[$breakdownType];
    }

    // 4.2 wordt "4,2 km"
    public static function formatDistance($distanceKm)
    {
        return number_format($distanceKm, 1, ',', '') . ' km';
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
        return $this;
    }

    // Het abonnement waarmee de oproep gedaan wordt (vast via het gekozen voertuig)
    public function getSubscriptionId()
    {
        return $this->subscriptionId;
    }

    public function setSubscriptionId($subscriptionId)
    {
        if (empty($subscriptionId)) {
            throw new Exception('Kies een voertuig met een geldig abonnement.');
        }
        $this->subscriptionId = $subscriptionId;
        return $this;
    }

    // De pechverhelper die de oproep aanvaardde, of null
    public function getHelperId()
    {
        return $this->helperId;
    }

    public function setHelperId($helperId)
    {
        $this->helperId = $helperId;
        return $this;
    }

    // Een code uit getStatuses(), bv. 'wachten'
    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus($status)
    {
        if (!array_key_exists($status, Call::getStatuses())) {
            throw new Exception('Onbekende status voor een oproep.');
        }
        $this->status = $status;
        return $this;
    }

    // Nummerplaat op het moment van de oproep
    public function getLicensePlate()
    {
        return $this->licensePlate;
    }

    public function setLicensePlate($licensePlate)
    {
        if (empty($licensePlate)) {
            throw new Exception('De oproep heeft een nummerplaat nodig.');
        }
        $this->licensePlate = $licensePlate;
        return $this;
    }

    // Een code uit getBreakdownTypes(), bv. 'battery'
    public function getBreakdownType()
    {
        return $this->breakdownType;
    }

    public function setBreakdownType($breakdownType)
    {
        if (!array_key_exists($breakdownType, Call::getBreakdownTypes())) {
            throw new Exception('Kies wat er aan de hand is.');
        }
        $this->breakdownType = $breakdownType;
        return $this;
    }

    // Korte beschrijving van het probleem (optioneel)
    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        // Een beschrijving is optioneel (K05): leeg of null mag
        if ($description !== null && mb_strlen($description) > 1000) {
            throw new Exception('Je beschrijving mag maximaal 1000 tekens hebben.');
        }
        $this->description = $description;
        return $this;
    }

    // Telefoon voor deze oproep (standaard die van de klant, aan te passen)
    public function getContactPhone()
    {
        return $this->contactPhone;
    }

    // "0478 12 34 56" wordt "+32478123456", zoals in de database
    public function setContactPhone($contactPhone)
    {
        $contactPhone = str_replace([' ', '.', '/', '-'], '', $contactPhone);
        if (empty($contactPhone)) {
            throw new Exception('Vul een telefoonnummer in waarop we je kunnen bereiken.');
        }
        if (substr($contactPhone, 0, 1) === '0') {
            $contactPhone = '+32' . substr($contactPhone, 1);
        }
        if (!preg_match('/^\+[0-9]{8,14}$/', $contactPhone)) {
            throw new Exception('Vul een geldig telefoonnummer in, zoals 0478 12 34 56.');
        }
        $this->contactPhone = $contactPhone;
        return $this;
    }

    // Locatie van de klant
    public function getLatitude()
    {
        return $this->latitude;
    }

    // Breedtegraad: een getal tussen -90 en 90
    public function setLatitude($latitude)
    {
        if (!is_numeric($latitude)) {
            throw new Exception('Zonder locatie kan je geen oproep doen.');
        }
        if ($latitude < -90 || $latitude > 90) {
            throw new Exception('Je locatie is ongeldig. Tik op Opnieuw zoeken.');
        }
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude()
    {
        return $this->longitude;
    }

    // Lengtegraad: een getal tussen -180 en 180
    public function setLongitude($longitude)
    {
        if (!is_numeric($longitude)) {
            throw new Exception('Zonder locatie kan je geen oproep doen.');
        }
        if ($longitude < -180 || $longitude > 180) {
            throw new Exception('Je locatie is ongeldig. Tik op Opnieuw zoeken.');
        }
        $this->longitude = $longitude;
        return $this;
    }

    // Bv. E17 richting Antwerpen (optioneel)
    public function getStreet()
    {
        return $this->street;
    }

    public function setStreet($street)
    {
        if ($street !== null && mb_strlen($street) > 150) {
            throw new Exception('De straat van je locatie is te lang. Tik op Opnieuw zoeken.');
        }
        $this->street = $street;
        return $this;
    }

    public function getPostalCode()
    {
        return $this->postalCode;
    }

    // Max. 15 tekens, zoals calls.postal_code in database/schema.sql
    public function setPostalCode($postalCode)
    {
        $postalCode = trim($postalCode);
        if (empty($postalCode)) {
            throw new Exception('De postcode van je locatie ontbreekt.');
        }
        if (strlen($postalCode) > 15) {
            throw new Exception('De postcode van je locatie is te lang. Tik op Opnieuw zoeken.');
        }
        $this->postalCode = $postalCode;
        return $this;
    }

    public function getCity()
    {
        return $this->city;
    }

    // Max. 100 tekens, zoals calls.city in database/schema.sql
    public function setCity($city)
    {
        $city = trim($city);
        if (empty($city)) {
            throw new Exception('De gemeente van je locatie ontbreekt.');
        }
        if (mb_strlen($city) > 100) {
            throw new Exception('De gemeente van je locatie is te lang. Tik op Opnieuw zoeken.');
        }
        $this->city = $city;
        return $this;
    }

    // Kilometerpaal of straat (optioneel)
    public function getLocationDetail()
    {
        return $this->locationDetail;
    }

    public function setLocationDetail($locationDetail)
    {
        if ($locationDetail !== null && mb_strlen($locationDetail) > 255) {
            throw new Exception('De extra uitleg over je locatie mag maximaal 255 tekens hebben.');
        }
        $this->locationDetail = $locationDetail;
        return $this;
    }

    // Prijs van een extra oproep zonder btw (Price::getExtraCallPrice()), of 0
    public function getExtraFee()
    {
        return $this->extraFee;
    }

    public function setExtraFee($extraFee)
    {
        if ($extraFee < 0) {
            throw new Exception('De prijs van een extra oproep kan niet negatief zijn.');
        }
        $this->extraFee = $extraFee;
        return $this;
    }

    // Wat het probleem was, bij het afsluiten
    public function getProblem()
    {
        return $this->problem;
    }

    public function setProblem($problem)
    {
        if ($problem !== null && mb_strlen($problem) > 1000) {
            throw new Exception('Het probleem mag maximaal 1000 tekens hebben.');
        }
        $this->problem = $problem;
        return $this;
    }

    // Naam van de garage, alleen bij status 'garage'
    public function getGarage()
    {
        return $this->garage;
    }

    public function setGarage($garage)
    {
        $this->garage = $garage;
        return $this;
    }

    // Datum en uur: aanvaard (onderweg), aangekomen (bezig) en afgesloten
    public function getAcceptedAt()
    {
        return $this->acceptedAt;
    }

    public function setAcceptedAt($acceptedAt)
    {
        $this->acceptedAt = $acceptedAt;
        return $this;
    }

    public function getArrivedAt()
    {
        return $this->arrivedAt;
    }

    public function setArrivedAt($arrivedAt)
    {
        $this->arrivedAt = $arrivedAt;
        return $this;
    }

    public function getClosedAt()
    {
        return $this->closedAt;
    }

    public function setClosedAt($closedAt)
    {
        $this->closedAt = $closedAt;
        return $this;
    }

    // Een nieuwe oproep: altijd 'wachten', zonder pechverhelper. extra_fee is 0, of de prijs van een extra oproep.
    public function save()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("INSERT INTO calls (subscription_id, status, license_plate, breakdown_type, description, contact_phone, latitude, longitude, street, postal_code, city, location_detail, extra_fee) VALUES (:subscription_id, 'wachten', :license_plate, :breakdown_type, :description, :contact_phone, :latitude, :longitude, :street, :postal_code, :city, :location_detail, :extra_fee)");
        $statement->bindValue(':subscription_id', $this->getSubscriptionId());
        $statement->bindValue(':license_plate', $this->getLicensePlate());
        $statement->bindValue(':breakdown_type', $this->getBreakdownType());
        $statement->bindValue(':description', $this->getDescription());
        $statement->bindValue(':contact_phone', $this->getContactPhone());
        $statement->bindValue(':latitude', $this->getLatitude());
        $statement->bindValue(':longitude', $this->getLongitude());
        $statement->bindValue(':street', $this->getStreet());
        $statement->bindValue(':postal_code', $this->getPostalCode());
        $statement->bindValue(':city', $this->getCity());
        $statement->bindValue(':location_detail', $this->getLocationDetail());
        $statement->bindValue(':extra_fee', $this->getExtraFee());
        return $statement->execute();
    }

    // Alle oproepen van de klant, nieuwste eerst, met de periode van het abonnement.
    // calls.license_plate is de nummerplaat op het moment van de oproep.
    public static function getByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT calls.*, subscriptions.start_date, subscriptions.end_date FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id INNER JOIN vehicles ON subscriptions.vehicle_id = vehicles.vehicle_id WHERE vehicles.customer_id = :customer_id ORDER BY calls.created_at DESC, calls.call_id DESC');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // De lopende oproep van één voertuig, of false.
    // LEFT JOIN: bij 'wachten' is er nog geen pechverhelper, dan zijn first_name en phone null.
    public static function getActiveByVehicleId($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT calls.*, helpers.first_name, helpers.phone FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id LEFT JOIN helpers ON calls.helper_id = helpers.helper_id WHERE subscriptions.vehicle_id = :vehicle_id AND calls.status IN ('wachten', 'toegewezen', 'onderweg', 'bezig') ORDER BY calls.created_at DESC LIMIT 1");
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // De laatst afgesloten oproep van de klant (opgelost, garage of geannuleerd), of false
    public static function getLastClosedByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT calls.* FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id INNER JOIN vehicles ON subscriptions.vehicle_id = vehicles.vehicle_id WHERE vehicles.customer_id = :customer_id AND calls.status IN ('opgelost', 'garage', 'geannuleerd') ORDER BY calls.closed_at DESC LIMIT 1");
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Hoeveel oproepen van dit abonnement gebruikt zijn. Geannuleerd telt niet mee.
    public static function countUsedBySubscriptionId($subscriptionId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) FROM calls WHERE subscription_id = :subscription_id AND status IN ('opgelost', 'garage')");
        $statement->bindValue(':subscription_id', $subscriptionId);
        $statement->execute();
        return $statement->fetchColumn();
    }

    // Locatie van een oproep als één tekst: "E40 richting Brussel, Kilometerpaal 52, 9050 Gentbrugge".
    // Straat en detail zijn optioneel; array_filter laat de lege weg.
    public static function getLocationText($call)
    {
        $parts = [$call['street'], $call['location_detail'], $call['postal_code'] . ' ' . $call['city']];
        return implode(', ', array_filter($parts));
    }

    // PRD: 3 gratis oproepen per abonnementsperiode
    public static function getFreeCallsPerPeriod()
    {
        return 3;
    }

    // Status => fase op het dashboard: lopend blijft de status, afgesloten wordt 'afgesloten', geannuleerd 'geen'
    public static function getPhase($status)
    {
        if (in_array($status, ['wachten', 'toegewezen', 'onderweg', 'bezig'])) {
            return $status;
        }
        if (in_array($status, ['opgelost', 'garage'])) {
            return 'afgesloten';
        }
        return 'geen';
    }

    // Aantal volle minuten tussen $dateTime en nu
    public static function getMinutesSince($dateTime)
    {
        return (int) floor((time() - strtotime($dateTime)) / 60);
    }

    // Welke versie van het dashboard de klant ziet, berekend uit zijn voertuigen en lopende oproepen
    public static function getDashboardState($vehicleCount, $activeCallCount, $firstCallStatus)
    {
        if ($vehicleCount == 2) {
            if ($activeCallCount == 2) {
                return 'twee-oproepen';
            }
            return 'twee-voertuigen';
        }

        if ($activeCallCount == 0) {
            return 'geen-oproep';
        }
        return $firstCallStatus;
    }

    // Waarom de klant voor dit voertuig nu geen oproep kan doen, of '' als het wel kan.
    // Zijn de gratis oproepen op, dan kan het wel: de klant bevestigt eerst de extra oproep (isExtraCall).
    public static function getBlockReason($vehicleId)
    {
        $subscription = Vehicle::getCurrentSubscription($vehicleId);
        if (!$subscription) {
            return 'Je hebt geen lopend abonnement voor dit voertuig. Verleng eerst je abonnement.';
        }

        if (Vehicle::hasActiveCall($vehicleId)) {
            return 'Er loopt al een oproep voor dit voertuig.';
        }

        return '';
    }

    // De hoeveelste oproep de nieuwe oproep wordt in deze periode: "oproep 2 van 3"
    public static function getCallNumber($subscriptionId)
    {
        return Call::countUsedBySubscriptionId($subscriptionId) + 1;
    }

    // Zijn de gratis oproepen van dit abonnement op? Dan is de nieuwe oproep een extra oproep.
    public static function isExtraCall($subscriptionId)
    {
        return Call::countUsedBySubscriptionId($subscriptionId) >= Call::getFreeCallsPerPeriod();
    }

    // Hoeveel extra oproepen er in deze periode al gebruikt zijn, bv. 1 bij de 5e oproep
    public static function getExtraCallsUsed($subscriptionId)
    {
        return max(0, Call::countUsedBySubscriptionId($subscriptionId) - Call::getFreeCallsPerPeriod());
    }

    // Eén oproep, alleen als ze van deze klant is, met de voornaam van de pechverhelper. Anders false.
    public static function getByIdForCustomer($callId, $customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT calls.*, helpers.first_name FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id INNER JOIN vehicles ON subscriptions.vehicle_id = vehicles.vehicle_id LEFT JOIN helpers ON calls.helper_id = helpers.helper_id WHERE calls.call_id = :call_id AND vehicles.customer_id = :customer_id');
        $statement->bindValue(':call_id', $callId);
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Annuleert de oproep met getId(), alleen als ze van deze klant is en nog niemand ze aannam.
    // De voorwaarde staat in de WHERE: aanvaardt een pechverhelper net op hetzelfde moment, dan verandert er niets.
    // Geeft true als de oproep geannuleerd is, false als het te laat was.
    public function cancel($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("UPDATE calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id INNER JOIN vehicles ON subscriptions.vehicle_id = vehicles.vehicle_id SET calls.status = 'geannuleerd', calls.closed_at = NOW() WHERE calls.call_id = :call_id AND vehicles.customer_id = :customer_id AND calls.status IN ('wachten', 'toegewezen')");
        $statement->bindValue(':call_id', $this->getId());
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->rowCount() === 1;
    }

    // Toegevoegd door Pechverhelper (PV3, #51) voor de toewijzing (Assignment).
    // Slaat alleen de status op. Roep eerst setId() en setStatus() op.
    public function updateStatus()
    {
        $conn = Db::getConnection();
        $query = $conn->prepare('UPDATE calls SET status = :status WHERE call_id = :call_id');
        $query->bindValue(':status', $this->getStatus());
        $query->bindValue(':call_id', $this->getId());
        return $query->execute();
    }

    // Toegevoegd door Pechverhelper (PV4, #57): de pechverhelper aanvaardt de oproep (PRD P3).
    // Roep eerst setId() en setHelperId() op. Alleen een oproep die nog toegewezen is, kan aanvaard worden.
    public function accept()
    {
        $conn = Db::getConnection();
        $query = $conn->prepare("UPDATE calls SET helper_id = :helper_id, status = 'onderweg', accepted_at = NOW() WHERE call_id = :call_id AND status = 'toegewezen'");
        $query->bindValue(':helper_id', $this->getHelperId());
        $query->bindValue(':call_id', $this->getId());
        return $query->execute();
    }

    // ---- Status live volgen (KB5, #60) ----

    // Na zoveel minuten wachten zonder pechverhelper ziet de klant de melding "nog geen pechverhelper vrij"
    public static function getLongWaitMinutes()
    {
        return 15;
    }

    // true als de oproep nog op een pechverhelper wacht en dat al lang duurt
    public static function isLongWait($status, $createdAt)
    {
        return $status === 'wachten' && Call::getMinutesSince($createdAt) >= Call::getLongWaitMinutes();
    }

    // PRD Aankomstuur: vogelvlucht × 1,3 (de weg is langer dan een rechte lijn), aan 60 km/u, + 10 minuten marge
    public static function getArrivalMinutes($distanceKm)
    {
        $hours = $distanceKm * 1.3 / 60;
        return (int) ceil($hours * 60) + 10;
    }

    // Het verwachte aankomstuur ("14:41"), of null als de pechverhelper geen locatie heeft.
    // $call is een rij uit getLiveByCustomerId(), met de locatie van de klant en van de pechverhelper.
    public static function getArrivalTime($call)
    {
        if ($call['current_lat'] === null || $call['current_lng'] === null) {
            return null;
        }

        $distanceKm = Assignment::distanceKm($call['latitude'], $call['longitude'], $call['current_lat'], $call['current_lng']);
        $arrivalTimestamp = time() + Call::getArrivalMinutes($distanceKm) * 60;
        return Format::time(date('Y-m-d H:i:s', $arrivalTimestamp));
    }

    // De zin bij de status van een lopende oproep. $call heeft status, accepted_at en first_name.
    public static function getStatusText($call)
    {
        if ($call['status'] === 'toegewezen') {
            return 'We hebben je oproep doorgegeven aan een pechverhelper in je buurt.';
        }
        if ($call['status'] === 'onderweg') {
            return $call['first_name'] . ' nam je oproep om ' . Format::time($call['accepted_at']) . ' aan en is onderweg.';
        }
        if ($call['status'] === 'bezig') {
            return $call['first_name'] . ' is bij je en werkt aan je auto.';
        }
        return 'We zoeken een pechverhelper in je buurt. Je ziet hier meteen wanneer iemand je oproep aanneemt.';
    }

    // De melding die even verschijnt als de status verandert
    public static function getNewStatusText($call)
    {
        if ($call['status'] === 'onderweg') {
            return 'Nieuwe status: ' . $call['first_name'] . ' heeft je oproep aangenomen.';
        }
        if ($call['status'] === 'bezig') {
            return 'Nieuwe status: ' . $call['first_name'] . ' is bij je.';
        }
        return 'Nieuwe status: ' . Call::getStatusLabel($call['status']) . '.';
    }

    // De 2 tellers op het dashboard tijdens een lopende oproep: value en label per teller
    public static function getCallCounters($call)
    {
        $minutesSinceCall = Call::getMinutesSince($call['created_at']);

        if ($call['status'] === 'onderweg') {
            return [
                ['value' => Format::elapsed($minutesSinceCall), 'label' => 'sinds je oproep'],
                ['value' => Format::time($call['accepted_at']), 'label' => 'aangenomen om'],
            ];
        }
        if ($call['status'] === 'bezig') {
            return [
                ['value' => Format::time($call['arrived_at']), 'label' => 'aangekomen om'],
                ['value' => Format::elapsed($minutesSinceCall), 'label' => 'sinds je oproep'],
            ];
        }
        return [
            ['value' => Format::elapsed($minutesSinceCall), 'label' => 'sinds je oproep'],
            ['value' => Format::time($call['created_at']), 'label' => 'gemeld om'],
        ];
    }

    // Alle lopende oproepen van de klant, met alleen wat het live volgen nodig heeft.
    // LEFT JOIN: zolang niemand aanvaardde, is er geen pechverhelper en zijn zijn kolommen null.
    public static function getLiveByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT calls.call_id, calls.status, calls.license_plate, calls.latitude, calls.longitude, calls.created_at, calls.accepted_at, calls.arrived_at, helpers.first_name, helpers.phone, helpers.current_lat, helpers.current_lng FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id INNER JOIN vehicles ON subscriptions.vehicle_id = vehicles.vehicle_id LEFT JOIN helpers ON calls.helper_id = helpers.helper_id WHERE vehicles.customer_id = :customer_id AND calls.status IN ('wachten', 'toegewezen', 'onderweg', 'bezig') ORDER BY calls.created_at");
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Wat klant/oproep-status.php als JSON teruggeeft: per lopende oproep de status, de teksten,
    // de tellers en (vanaf onderweg) de pechverhelper met zijn locatie en het aankomstuur.
    public static function getLiveStatus($customerId)
    {
        $liveCalls = [];

        foreach (Call::getLiveByCustomerId($customerId) as $call) {
            // Wie komt, ziet de klant pas als de pechverhelper aanvaard heeft (PRD K3.2)
            $helper = null;
            if (in_array($call['status'], ['onderweg', 'bezig'])) {
                $helperLat = null;
                $helperLng = null;
                if ($call['current_lat'] !== null && $call['current_lng'] !== null) {
                    $helperLat = (float) $call['current_lat'];
                    $helperLng = (float) $call['current_lng'];
                }

                // Bij 'bezig' is de pechverhelper er al: dan geen aankomstuur meer
                $arrivalTime = null;
                if ($call['status'] === 'onderweg') {
                    $arrivalTime = Call::getArrivalTime($call);
                }

                $helper = [
                    'firstName' => $call['first_name'],
                    'phone' => $call['phone'],
                    'lat' => $helperLat,
                    'lng' => $helperLng,
                    'arrivalTime' => $arrivalTime,
                ];
            }

            $liveCalls[] = [
                'callId' => (int) $call['call_id'],
                'licensePlate' => $call['license_plate'],
                'status' => $call['status'],
                'statusLabel' => Call::getStatusLabel($call['status']),
                'text' => Call::getStatusText($call),
                'newStatusText' => Call::getNewStatusText($call),
                'counters' => Call::getCallCounters($call),
                'isLongWait' => Call::isLongWait($call['status'], $call['created_at']),
                'customerLat' => (float) $call['latitude'],
                'customerLng' => (float) $call['longitude'],
                'helper' => $helper,
            ];
        }

        return [
            'updatedAt' => Format::time(date('Y-m-d H:i:s')),
            'calls' => $liveCalls,
        ];
    }

    // Toegevoegd door Pechverhelper (PV5, #61): binnen ±100 m van de klant wordt de oproep 'bezig' (PRD P3).
    // Roep eerst setId() op. Alleen een oproep die nog onderweg is, verandert: arrived_at wordt nooit overschreven.
    public function markArrived()
    {
        $conn = Db::getConnection();
        $query = $conn->prepare("UPDATE calls SET status = 'bezig', arrived_at = NOW() WHERE call_id = :call_id AND status = 'onderweg'");
        $query->bindValue(':call_id', $this->getId());
        return $query->execute();
    }

    // Toegevoegd door Pechverhelper (PV5, #61): de pechverhelper sluit het dossier af met 'opgelost' of 'garage'.
    // Roep eerst setId(), setStatus(), setProblem() en setGarage() op.
    // De voorwaarde staat in de WHERE: alleen zijn eigen oproep, en alleen als ze nog loopt.
    // Bij een tweede klik is ze al afgesloten, dan verandert er niets (ook closed_at blijft staan).
    // Geeft true als de oproep nu afgesloten is, false als ze al afgesloten was of niet van hem is.
    public function close($helperId)
    {
        $conn = Db::getConnection();
        $query = $conn->prepare("UPDATE calls SET status = :status, problem = :problem, garage = :garage, closed_at = NOW() WHERE call_id = :call_id AND helper_id = :helper_id AND status IN ('onderweg', 'bezig')");
        $query->bindValue(':status', $this->getStatus());
        $query->bindValue(':problem', $this->getProblem());
        $query->bindValue(':garage', $this->getGarage());
        $query->bindValue(':call_id', $this->getId());
        $query->bindValue(':helper_id', $helperId);
        $query->execute();

        // rowCount() geeft hoeveel rijen de UPDATE echt veranderde: 1 = nu afgesloten, 0 = er veranderde niets
        return $query->rowCount() === 1;
    }

    // ---- Toegevoegd door Admin (AD1, #85): de lijst van alle oproepen en "Nu actief" ----

    // Aantal oproepen per pagina in de lijst van de admin
    public static function getAdminPageSize()
    {
        return 20;
    }

    // Eén pagina van alle oproepen, de nieuwste eerst, met de naam van de klant en van de pechverhelper.
    // Bij 'toegewezen' is calls.helper_id nog leeg: dan is het de pechverhelper van het lopende voorstel (call_offers zonder antwoord).
    // $status is '' voor alle oproepen, of een code uit getStatuses(). $page begint bij 1.
    public static function getAllForAdmin($status, $page)
    {
        $conn = Db::getConnection();
        $sql = 'SELECT calls.*, customers.first_name AS customer_first_name, customers.last_name AS customer_last_name,
                helpers.first_name AS helper_first_name, helpers.last_name AS helper_last_name
            FROM calls
            JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            JOIN customers ON customers.customer_id = vehicles.customer_id
            LEFT JOIN call_offers ON call_offers.call_id = calls.call_id AND call_offers.response IS NULL
            LEFT JOIN helpers ON helpers.helper_id = COALESCE(calls.helper_id, call_offers.helper_id)';
        if ($status !== '') {
            $sql .= ' WHERE calls.status = :status';
        }
        $sql .= ' ORDER BY calls.created_at DESC, calls.call_id DESC LIMIT :limit OFFSET :offset';

        $statement = $conn->prepare($sql);
        if ($status !== '') {
            $statement->bindValue(':status', $status);
        }
        // LIMIT en OFFSET moeten een getal zijn, geen tekst
        $statement->bindValue(':limit', Call::getAdminPageSize(), PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * Call::getAdminPageSize(), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Hoeveel oproepen er zijn, voor alle statussen ('') of voor één status
    public static function countForAdmin($status)
    {
        $conn = Db::getConnection();
        if ($status === '') {
            $statement = $conn->prepare('SELECT COUNT(*) AS total FROM calls');
        } else {
            $statement = $conn->prepare('SELECT COUNT(*) AS total FROM calls WHERE status = :status');
            $statement->bindValue(':status', $status);
        }
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // "Nu actief": de oproepen die nog lopen, de oudste eerst, zodat geen oproep blijft liggen (PRD A1)
    public static function getActiveForAdmin()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT calls.*, customers.first_name AS customer_first_name, customers.last_name AS customer_last_name,
                helpers.first_name AS helper_first_name, helpers.last_name AS helper_last_name
            FROM calls
            JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            JOIN customers ON customers.customer_id = vehicles.customer_id
            LEFT JOIN call_offers ON call_offers.call_id = calls.call_id AND call_offers.response IS NULL
            LEFT JOIN helpers ON helpers.helper_id = COALESCE(calls.helper_id, call_offers.helper_id)
            WHERE calls.status IN ('wachten', 'toegewezen', 'onderweg', 'bezig')
            ORDER BY calls.created_at ASC");
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Wat een oproep Roadly kost: 100 euro als ze afgehandeld is (opgelost of garage), 0 als ze geannuleerd is,
    // en null zolang ze nog loopt (de pagina toont dan "–")
    public static function getCostForAdmin($status)
    {
        if ($status === 'opgelost' || $status === 'garage') {
            return Price::getCallCost();
        }
        if ($status === 'geannuleerd') {
            return 0;
        }
        return null;
    }

    // ---- Toegevoegd door Admin (AD3, #87) ----

    // Gebruikte oproepen van een abonnement als tekst: "2 van 3", of "3 + 1 extra" na de gratis oproepen (PRD A3)
    public static function getUsageText($subscriptionId)
    {
        $usedCalls = Call::countUsedBySubscriptionId($subscriptionId);
        $freeCalls = Call::getFreeCallsPerPeriod();
        if ($usedCalls <= $freeCalls) {
            return $usedCalls . ' van ' . $freeCalls;
        }
        return $freeCalls . ' + ' . ($usedCalls - $freeCalls) . ' extra';
    }

    // Wat het klantendashboard toont na een afgesloten oproep (K09, ALG6 #64): titel, uitleg, wat nu, en de tellers.
    // Alleen voor de status opgelost of garage, anders null.
    public static function getClosedCallSummary($closedCall, $callsCounter)
    {
        if (!$closedCall) {
            return null;
        }

        $closedAt = Format::time($closedCall['closed_at']);

        if ($closedCall['status'] === 'opgelost') {
            return [
                'title' => 'Je kunt weer verder',
                'text' => 'Je pech is om ' . $closedAt . ' ter plaatse opgelost: ' . $closedCall['problem'],
                'nextStep' => 'Is er toch nog een probleem? Meld dan opnieuw pech of bel Roadly.',
                'counters' => [
                    ['value' => $callsCounter, 'label' => 'oproepen over in deze periode'],
                    ['value' => $closedAt, 'label' => 'afgesloten om'],
                ],
            ];
        }

        if ($closedCall['status'] === 'garage') {
            return [
                'title' => 'Je auto gaat naar een garage',
                'text' => 'De auto kon niet ter plaatse hersteld worden: ' . $closedCall['problem'] . ' De auto gaat naar ' . $closedCall['garage'] . '.',
                'nextStep' => 'De garage neemt contact met je op over de herstelling. De garage stuurt je daarvoor zelf een factuur, los van Roadly.',
                'counters' => [
                    ['value' => $callsCounter, 'label' => 'oproepen over'],
                    ['value' => $closedAt, 'label' => 'afgesloten om'],
                ],
            ];
        }

        return null;
    }

    // De teller op de pagina van de lopende oproep van de pechverhelper (PRD P3, ALG6 #64):
    // bezig toont het uur van aankomst, anders het uur van aanvaarden
    public static function getHelperCounter($call)
    {
        if ($call['status'] === 'bezig' && $call['arrived_at'] !== null) {
            return ['label' => 'aangekomen om', 'dateTime' => $call['arrived_at']];
        }
        return ['label' => 'geaccepteerd om', 'dateTime' => $call['accepted_at']];
    }

    // De beschrijving van de klant, of een vaste tekst als hij er geen gaf (K05: een beschrijving is optioneel)
    public static function getDescriptionText($description)
    {
        if ($description === null || trim($description) === '') {
            return 'De klant gaf geen beschrijving.';
        }
        return $description;
    }

    // De gegevens van de auto bij een oproep, klaar voor de lijst op de pagina van de pechverhelper (ALG6 #64)
    public static function getVehicleDetails($call)
    {
        $vehicleTypeLabels = Helper::getVehicleTypeLabels();
        return [
            'Nummerplaat' => $call['license_plate'],
            'Soort' => $vehicleTypeLabels[$call['vehicle_type']],
            'Bouwjaar' => $call['build_year'],
        ];
    }

    // De lijst "Nu actief" voor de admin (AD1, live sinds #96): de lopende oproepen, de oudste eerst.
    // admin/dashboard.php en admin/nu-actief.php (AJAX) gebruiken dezelfde lijst.
    // callId is calls.call_id: het formulier Toewijzen stuurt die mee. canAssign: wacht nog en niemand kreeg ze.
    public static function getActiveListForAdmin()
    {
        $list = [];
        foreach (Call::getActiveForAdmin() as $row) {
            $helperName = 'nog niemand';
            if ($row['helper_first_name'] !== null) {
                $helperName = $row['helper_first_name'] . ' ' . $row['helper_last_name'];
            }

            $list[] = [
                'callId' => $row['call_id'],
                'customer' => $row['customer_first_name'] . ' ' . $row['customer_last_name'],
                'licensePlate' => $row['license_plate'],
                'location' => $row['postal_code'] . ' ' . $row['city'],
                'helper' => $helperName,
                'status' => Call::getStatusLabel($row['status']),
                'badge' => $row['status'],
                'canAssign' => $row['status'] === 'wachten' && $row['helper_first_name'] === null,
            ];
        }
        return $list;
    }
}
