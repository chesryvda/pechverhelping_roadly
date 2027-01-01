<?php
namespace Roadly\Models;

use Roadly\Db;
use Roadly\Format;
use PDO;
use Exception;

class Vehicle
{
    private $id;
    private $customerId;
    private $licensePlate;
    private $vehicleType;
    private $buildYear;

    // Haalt één voertuig van deze klant op als rij uit de database, of false
    public static function getById($vehicleId, $customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM vehicles WHERE vehicle_id = :vehicle_id AND customer_id = :customer_id');
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Haalt het eerste voertuig van de klant op, of false
    public static function getFirstByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM vehicles WHERE customer_id = :customer_id ORDER BY vehicle_id LIMIT 1');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Kiest welk voertuig de klant wil wijzigen: het gevraagde voertuig ($vehicleId),
    // of zijn eerste voertuig als er geen gevraagd is (null). Geeft de rij terug, of false.
    public static function getForCustomer($vehicleId, $customerId)
    {
        if ($vehicleId === null) {
            return Vehicle::getFirstByCustomerId($customerId);
        }
        return Vehicle::getById($vehicleId, $customerId);
    }

    // Haalt het abonnement op dat vandaag loopt voor dit voertuig, of false
    public static function getCurrentSubscription($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM subscriptions WHERE vehicle_id = :vehicle_id AND start_date <= CURDATE() AND end_date >= CURDATE() ORDER BY start_date DESC LIMIT 1');
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // true als er voor dit voertuig een oproep loopt
    public static function hasActiveCall($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) FROM calls INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id WHERE subscriptions.vehicle_id = :vehicle_id AND calls.status IN ('wachten', 'toegewezen', 'onderweg', 'bezig')");
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetchColumn() > 0;
    }

    // Waarom de klant dit voertuig nu niet mag wijzigen, of '' als het wel mag
    public static function getBlockReason($vehicleId)
    {
        $subscription = Vehicle::getCurrentSubscription($vehicleId);

        if (!$subscription) {
            return 'Je hebt geen lopend abonnement voor dit voertuig. Verleng eerst je abonnement.';
        }

        if ($subscription['vehicle_changed_at'] !== null) {
            $changedOn = Format::date($subscription['vehicle_changed_at']);
            return 'Je wijzigde je voertuig al op ' . $changedOn . '. Opnieuw mogelijk vanaf ' . Vehicle::getNextChangeDate($vehicleId) . '.';
        }

        if (Vehicle::hasActiveCall($vehicleId)) {
            return 'Kan niet zolang je oproep loopt. Daarna nog 1 keer mogelijk in deze periode.';
        }

        return '';
    }

    // Vanaf wanneer de klant dit voertuig opnieuw mag wijzigen (dd/mm/jjjj), of '' zonder lopend abonnement.
    // De volgende periode start de dag na de einddatum van het abonnement.
    public static function getNextChangeDate($vehicleId)
    {
        $subscription = Vehicle::getCurrentSubscription($vehicleId);
        if (!$subscription) {
            return '';
        }
        return Format::date($subscription['end_date'] . ' +1 day');
    }

    // De codes zoals in de database, met het label voor op het scherm
    public static function getVehicleTypes()
    {
        return [
            'personenwagen' => 'Personenwagen',
            'bestelwagen' => 'Bestelwagen tot 3,5 ton',
            'motorfiets' => 'Motorfiets',
            'camper' => 'Camper tot 3,5 ton',
        ];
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

    public function getCustomerId()
    {
        return $this->customerId;
    }

    public function setCustomerId($customerId)
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function getLicensePlate()
    {
        return $this->licensePlate;
    }

    // Bestaand voertuig: roep eerst setId() op, want de nummerplaat mag wel bij dit voertuig zelf horen.
    // Nieuw voertuig: er is nog geen id, dus (int) maakt er 0 van. Die id bestaat nooit, dus elk voertuig telt mee.
    public function setLicensePlate($licensePlate)
    {
        // "1abc 234" wordt "1ABC234"
        $licensePlate = strtoupper(str_replace(' ', '', $licensePlate));
        if (empty($licensePlate)) {
            throw new Exception('Vul je nummerplaat in.');
        }

        // "1ABC234" wordt "1-ABC-234"
        if (preg_match('/^[0-9][A-Z]{3}[0-9]{3}$/', $licensePlate)) {
            $licensePlate = substr($licensePlate, 0, 1) . '-' . substr($licensePlate, 1, 3) . '-' . substr($licensePlate, 4, 3);
        }
        if (!preg_match('/^[1-9]-[A-Z]{3}-[0-9]{3}$/', $licensePlate)) {
            throw new Exception('Gebruik de vorm 1-ABC-234.');
        }

        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT vehicle_id FROM vehicles WHERE license_plate = :license_plate AND vehicle_id != :vehicle_id');
        $statement->bindValue(':license_plate', $licensePlate);
        $statement->bindValue(':vehicle_id', (int)$this->getId());
        $statement->execute();
        if ($statement->fetch()) {
            throw new Exception('Deze nummerplaat hoort al bij een ander abonnement.');
        }

        $this->licensePlate = $licensePlate;
        return $this;
    }

    public function getVehicleType()
    {
        return $this->vehicleType;
    }

    public function setVehicleType($vehicleType)
    {
        if (!array_key_exists($vehicleType, Vehicle::getVehicleTypes())) {
            throw new Exception('Kies een type voertuig.');
        }
        $this->vehicleType = $vehicleType;
        return $this;
    }

    public function getBuildYear()
    {
        return $this->buildYear;
    }

    public function setBuildYear($buildYear)
    {
        $buildYear = trim($buildYear);
        if (empty($buildYear)) {
            throw new Exception('Vul het bouwjaar in.');
        }
        if (!preg_match('/^[0-9]{4}$/', $buildYear) || $buildYear < 1901 || $buildYear > date('Y') + 1) {
            throw new Exception('Vul een geldig bouwjaar in, bijvoorbeeld 2021.');
        }
        $this->buildYear = $buildYear;
        return $this;
    }

    // Slaat een nieuw voertuig op. Daarna geeft getId() de nieuwe id.
    public function save()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('INSERT INTO vehicles (customer_id, license_plate, vehicle_type, build_year) VALUES (:customer_id, :license_plate, :vehicle_type, :build_year)');
        $statement->bindValue(':customer_id', $this->getCustomerId());
        $statement->bindValue(':license_plate', $this->getLicensePlate());
        $statement->bindValue(':vehicle_type', $this->getVehicleType());
        $statement->bindValue(':build_year', $this->getBuildYear());
        $result = $statement->execute();

        // lastInsertId() geeft de id die de database net gemaakt heeft
        $this->setId($conn->lastInsertId());
        return $result;
    }

    public function update()
    {
        $subscription = Vehicle::getCurrentSubscription($this->getId());
        if (!$subscription) {
            throw new Exception('Je hebt geen lopend abonnement voor dit voertuig. Verleng eerst je abonnement.');
        }

        $conn = Db::getConnection();

        // Eerst noteren dat de klant deze periode zijn voertuig wijzigt.
        // "vehicle_changed_at IS NULL": wie twee keer tegelijk verstuurt, kan maar één keer wijzigen.
        $statement = $conn->prepare('UPDATE subscriptions SET vehicle_changed_at = CURDATE() WHERE subscription_id = :subscription_id AND vehicle_id = :vehicle_id AND vehicle_changed_at IS NULL');
        $statement->bindValue(':subscription_id', $subscription['subscription_id']);
        $statement->bindValue(':vehicle_id', $this->getId());
        $statement->execute();

        // rowCount() telt de gewijzigde rijen: 0 betekent dat het al gewijzigd was
        if ($statement->rowCount() === 0) {
            throw new Exception('Je hebt je voertuig in deze periode al gewijzigd.');
        }

        $statement = $conn->prepare('UPDATE vehicles SET license_plate = :license_plate, vehicle_type = :vehicle_type, build_year = :build_year WHERE vehicle_id = :vehicle_id AND customer_id = :customer_id');
        $statement->bindValue(':license_plate', $this->getLicensePlate());
        $statement->bindValue(':vehicle_type', $this->getVehicleType());
        $statement->bindValue(':build_year', $this->getBuildYear());
        $statement->bindValue(':vehicle_id', $this->getId());
        $statement->bindValue(':customer_id', $this->getCustomerId());
        return $statement->execute();
    }

    // Alle voertuigen van de klant (max. 2), in de volgorde waarin ze toegevoegd zijn
    public static function getByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM vehicles WHERE customer_id = :customer_id ORDER BY vehicle_id');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Een klant heeft hoogstens 2 voertuigen (PRD Lidmaatschap)
    public static function getMaxPerCustomer()
    {
        return 2;
    }

    // true als deze klant nog een voertuig mag toevoegen.
    // Een voertuig met een verlopen abonnement telt mee: dat abonnement kan de klant verlengen.
    public static function canAddForCustomer($customerId)
    {
        return count(Vehicle::getByCustomerId($customerId)) < Vehicle::getMaxPerCustomer();
    }

    // Haalt de volgende periode op, die na vandaag start, of false als er nog niet verlengd is
    public static function getNextSubscription($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM subscriptions WHERE vehicle_id = :vehicle_id AND start_date > CURDATE() ORDER BY start_date LIMIT 1');
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Haalt het laatste abonnement op, ook als het al verlopen is, of false als er nooit een was
    public static function getLastSubscription($vehicleId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM subscriptions WHERE vehicle_id = :vehicle_id ORDER BY end_date DESC LIMIT 1');
        $statement->bindValue(':vehicle_id', $vehicleId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // ---- Toegevoegd door Admin (AD3, #87) ----

    // Alle auto's met hun klant, voor de klantenlijst van de admin: één rij per auto, gesorteerd op naam.
    // $search zoekt in de voornaam, de familienaam, de volledige naam en de nummerplaat. Leeg = alle auto's.
    public static function getAllForAdmin($search)
    {
        $conn = Db::getConnection();
        $sql = 'SELECT vehicles.vehicle_id, vehicles.license_plate, customers.customer_id, customers.first_name, customers.last_name, customers.email
            FROM vehicles
            JOIN customers ON customers.customer_id = vehicles.customer_id';
        if ($search !== '') {
            $sql .= " WHERE CONCAT(customers.first_name, ' ', customers.last_name) LIKE :search_name OR vehicles.license_plate LIKE :search_plate";
        }
        $sql .= ' ORDER BY customers.first_name, customers.last_name, vehicles.vehicle_id';

        $statement = $conn->prepare($sql);
        if ($search !== '') {
            // De % voor en na de zoekterm: "pee" vindt ook "Sofie Peeters"
            $statement->bindValue(':search_name', '%' . $search . '%');
            $statement->bindValue(':search_plate', '%' . $search . '%');
        }
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // De kaarten van het klantendashboard (KB1, ALG6 #64): per voertuig het lopende abonnement,
    // de oproepen die nog over zijn, de melding om te verlengen en de lopende oproep. $vehicles komt uit getByCustomerId().
    public static function getDashboardCards($vehicles)
    {
        $vehicleTypes = Vehicle::getVehicleTypes();
        $callsIncluded = Call::getFreeCallsPerPeriod();
        $cards = [];

        foreach ($vehicles as $vehicle) {
            $subscription = Vehicle::getCurrentSubscription($vehicle['vehicle_id']);
            $callsLeft = 0;
            $subscriptionText = 'Geen lopend abonnement';
            if ($subscription) {
                // Na 3 oproepen betaalt de klant een extra oproep: nooit minder dan 0 over
                $callsLeft = max(0, $callsIncluded - Call::countUsedBySubscriptionId($subscription['subscription_id']));
                $subscriptionText = 'Abonnement tot ' . Format::date($subscription['end_date']) . ' · ' . $callsLeft . ' van ' . $callsIncluded . ' oproepen over';
            }

            $activeCall = Call::getActiveByVehicleId($vehicle['vehicle_id']);
            $call = null;
            if ($activeCall) {
                // Zolang niemand aanvaardde, is er geen pechverhelper: dan lege tekst (js/oproep-volgen.js vult ze later in)
                $helperFirstName = '';
                $helperPhone = '';
                if ($activeCall['first_name'] !== null) {
                    $helperFirstName = $activeCall['first_name'];
                    $helperPhone = $activeCall['phone'];
                }

                $call = [
                    'callId' => $activeCall['call_id'],
                    'phase' => Call::getPhase($activeCall['status']),
                    'text' => Call::getStatusText($activeCall),
                    'isLongWait' => Call::isLongWait($activeCall['status'], $activeCall['created_at']),
                    'helperFirstName' => $helperFirstName,
                    'helperPhone' => $helperPhone,
                ];
            }

            $cards[] = [
                'vehicleId' => $vehicle['vehicle_id'],
                // Melding voor het einde van het abonnement en de knop Verlengen (KA4)
                'renewal' => Subscription::getRenewalNotice($vehicle['vehicle_id']),
                'isRenewed' => (bool)Vehicle::getNextSubscription($vehicle['vehicle_id']),
                'licensePlate' => $vehicle['license_plate'],
                'type' => $vehicleTypes[$vehicle['vehicle_type']],
                'subscriptionText' => $subscriptionText,
                'subscription' => $subscription,
                'callsLeft' => $callsLeft,
                'activeCall' => $activeCall,
                'call' => $call,
            ];
        }

        return $cards;
    }
}
