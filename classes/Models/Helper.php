<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

class Helper
{
    private $id;
    private $firstName;
    private $lastName;
    private $selectedVehicleTypes;
    private $shiftStatus;
    private $currentLat;
    private $currentLng;
    // Toegevoegd door Algemeen (ALG3, #79): alleen de hash, nooit het wachtwoord zelf
    private $passwordHash;
    // Toegevoegd door Admin (AD4, #89): voor een nieuw account en voor deactiveren
    private $email;
    private $phone;
    private $isActive;

    // Haalt één pechverhelper op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM helpers WHERE helper_id = :helper_id');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Geeft de codes van de voertuigtypes die de pechverhelper kan vervoeren, bv. ['bestelwagen', 'personenwagen']
    public static function getVehicleTypes($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT vehicle_type FROM helper_vehicle_types WHERE helper_id = :helper_id ORDER BY vehicle_type');
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $vehicleTypes = [];
        foreach ($rows as $row) {
            $vehicleTypes[] = $row['vehicle_type'];
        }
        return $vehicleTypes;
    }

    // Voertuigtypes die een pechverhelper kan vervoeren: code zoals vehicle_types.vehicle_type => label
    public static function getVehicleTypeLabels()
    {
        return [
            'motorfiets' => 'Motorfiets',
            'personenwagen' => 'Personenwagen',
            'bestelwagen' => 'Bestelwagen',
            'camper' => 'Camper',
        ];
    }

    // Shiftstatus zoals helpers.shift_status in database/schema.sql => tekst op de badge.
    // De code is ook de CSS-klasse van de badge (badge--pauze).
    public static function getShiftStatuses()
    {
        return [
            'beschikbaar' => 'Beschikbaar',
            'pauze' => 'Pauze',
            'offline' => 'Uitgeklokt',
        ];
    }

    public static function getShiftLabel($shiftStatus)
    {
        $shiftStatuses = Helper::getShiftStatuses();
        return $shiftStatuses[$shiftStatus];
    }

    // Pechverhelpers die een voorstel kunnen krijgen voor dit voertuigtype (PRD S1):
    // actief account, beschikbaar (niet in pauze of uitgeklokt) en met een recente locatie.
    // Recent = de laatste 2 minuten: wie zijn tabblad sluit zonder uit te klokken, stuurt geen locatie meer
    // en zou anders voorstellen krijgen die als geen-antwoord (= weigering) tellen.
    public static function getAvailableHelpers($vehicleType)
    {
        $conn = Db::getConnection();
        // Alleen de kolommen die de toewijzing nodig heeft (dus niet password_hash)
        $statement = $conn->prepare("SELECT helpers.helper_id, helpers.first_name, helpers.current_lat, helpers.current_lng FROM helpers
            JOIN helper_vehicle_types ON helper_vehicle_types.helper_id = helpers.helper_id
            WHERE helper_vehicle_types.vehicle_type = :vehicle_type
            AND helpers.is_active = 1
            AND helpers.shift_status = 'beschikbaar'
            AND helpers.current_lat IS NOT NULL
            AND helpers.current_lng IS NOT NULL
            AND helpers.location_updated_at >= NOW() - INTERVAL 2 MINUTE");
        $statement->bindValue(':vehicle_type', $vehicleType);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // true als de pechverhelper een oproep heeft die nog loopt (toegewezen, onderweg of bezig).
    // Leest alleen de tabel calls: de klasse Call hoort bij Klant B.
    public static function hasActiveCall($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT COUNT(*) AS active_calls FROM calls WHERE helper_id = :helper_id AND status IN ('toegewezen', 'onderweg', 'bezig')");
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['active_calls'] > 0;
    }

    // De lopende oproep van de pechverhelper (onderweg of bezig), of false (PRD P3).
    // Met de naam van de klant, het voertuigtype en het bouwjaar: via het abonnement naar het voertuig en de klant.
    // calls.license_plate is de nummerplaat op het moment van de oproep.
    public static function getActiveCall($helperId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT calls.*, customers.first_name AS customer_first_name, customers.last_name AS customer_last_name,
                vehicles.vehicle_type, vehicles.build_year
            FROM calls
            JOIN subscriptions ON subscriptions.subscription_id = calls.subscription_id
            JOIN vehicles ON vehicles.vehicle_id = subscriptions.vehicle_id
            JOIN customers ON customers.customer_id = vehicles.customer_id
            WHERE calls.helper_id = :helper_id AND calls.status IN ('onderweg', 'bezig')
            ORDER BY calls.accepted_at DESC
            LIMIT 1");
        $statement->bindValue(':helper_id', $helperId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Een pechverhelper mag max. 3 voorstellen per kalenderweek weigeren (PRD Toewijzing)
    public static function getMaxRefusalsPerWeek()
    {
        return 3;
    }

    // true als de pechverhelper deze week nog een voorstel mag weigeren
    public static function canRefuse($refusalsThisWeek)
    {
        return $refusalsThisWeek < Helper::getMaxRefusalsPerWeek();
    }

    // Zet is_active om naar de tekst op de badge
    public static function getAccountLabel($isActive)
    {
        if ($isActive == 1) {
            return 'Actief';
        }
        return 'Gedeactiveerd';
    }

    // Zet is_active om naar de CSS-klasse van de badge (badge--actief of badge--gedeactiveerd)
    public static function getAccountBadge($isActive)
    {
        if ($isActive == 1) {
            return 'actief';
        }
        return 'gedeactiveerd';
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

    public function getFirstName()
    {
        return $this->firstName;
    }

    public function setFirstName($firstName)
    {
        $firstName = trim($firstName);
        if (empty($firstName)) {
            throw new Exception('Vul je voornaam in.');
        }
        if (mb_strlen($firstName) > 100) {
            throw new Exception('Je voornaam mag maximaal 100 tekens hebben.');
        }
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName()
    {
        return $this->lastName;
    }

    public function setLastName($lastName)
    {
        $lastName = trim($lastName);
        if (empty($lastName)) {
            throw new Exception('Vul je familienaam in.');
        }
        if (mb_strlen($lastName) > 100) {
            throw new Exception('Je familienaam mag maximaal 100 tekens hebben.');
        }
        $this->lastName = $lastName;
        return $this;
    }

    public function getSelectedVehicleTypes()
    {
        return $this->selectedVehicleTypes;
    }

    // Verwacht een array met codes, bv. ['personenwagen', 'camper']
    public function setSelectedVehicleTypes($vehicleTypes)
    {
        if (!is_array($vehicleTypes) || empty($vehicleTypes)) {
            throw new Exception('Vink minstens één voertuigtype aan.');
        }

        // Alleen codes uit de vaste lijst, ook als iemand het formulier aanpast
        $vehicleTypeLabels = Helper::getVehicleTypeLabels();
        foreach ($vehicleTypes as $vehicleType) {
            if (!array_key_exists($vehicleType, $vehicleTypeLabels)) {
                throw new Exception('Kies alleen voertuigtypes uit de lijst.');
            }
        }

        $this->selectedVehicleTypes = $vehicleTypes;
        return $this;
    }

    // Slaat naam en voertuigtypes op. Roep eerst alle setters op.
    public function update()
    {
        $conn = Db::getConnection();

        $query = $conn->prepare('UPDATE helpers SET first_name = :first_name, last_name = :last_name WHERE helper_id = :helper_id');
        $query->bindValue(':first_name', $this->getFirstName());
        $query->bindValue(':last_name', $this->getLastName());
        $query->bindValue(':helper_id', $this->getId());
        $query->execute();

        // De oude voertuigtypes weg, daarna de aangevinkte opnieuw toevoegen
        $query = $conn->prepare('DELETE FROM helper_vehicle_types WHERE helper_id = :helper_id');
        $query->bindValue(':helper_id', $this->getId());
        $query->execute();

        foreach ($this->getSelectedVehicleTypes() as $vehicleType) {
            $query = $conn->prepare('INSERT INTO helper_vehicle_types (helper_id, vehicle_type) VALUES (:helper_id, :vehicle_type)');
            $query->bindValue(':helper_id', $this->getId());
            $query->bindValue(':vehicle_type', $vehicleType);
            $query->execute();
        }

        return true;
    }

    // Een code uit getShiftStatuses(), bv. 'pauze'
    public function getShiftStatus()
    {
        return $this->shiftStatus;
    }

    // Roep eerst setId() op: pauze en uitklokken mogen niet tijdens een actieve oproep of een open voorstel
    public function setShiftStatus($shiftStatus)
    {
        if (!array_key_exists($shiftStatus, Helper::getShiftStatuses())) {
            throw new Exception('Kies inklokken, pauze of uitklokken.');
        }
        if ($shiftStatus !== 'beschikbaar') {
            if (Helper::hasActiveCall($this->getId()) || Assignment::hasOpenOffer($this->getId())) {
                throw new Exception('Pauze en uitklokken kan pas als je oproep afgesloten is of je je voorstel beantwoord hebt.');
            }
        }
        $this->shiftStatus = $shiftStatus;
        return $this;
    }

    // Laatste locatie: breedtegraad (tussen -90 en 90)
    public function getCurrentLat()
    {
        return $this->currentLat;
    }

    public function setCurrentLat($currentLat)
    {
        if (!is_numeric($currentLat) || $currentLat < -90 || $currentLat > 90) {
            throw new Exception('Je locatie is niet geldig.');
        }
        $this->currentLat = $currentLat;
        return $this;
    }

    // Laatste locatie: lengtegraad (tussen -180 en 180)
    public function getCurrentLng()
    {
        return $this->currentLng;
    }

    public function setCurrentLng($currentLng)
    {
        if (!is_numeric($currentLng) || $currentLng < -180 || $currentLng > 180) {
            throw new Exception('Je locatie is niet geldig.');
        }
        $this->currentLng = $currentLng;
        return $this;
    }

    // Slaat de shiftstatus op. Bij uitklokken wordt ook de locatie gewist.
    public function updateShiftStatus()
    {
        $conn = Db::getConnection();

        if ($this->getShiftStatus() === 'offline') {
            $query = $conn->prepare('UPDATE helpers SET shift_status = :shift_status, current_lat = NULL, current_lng = NULL, location_updated_at = NULL WHERE helper_id = :helper_id');
        } else {
            $query = $conn->prepare('UPDATE helpers SET shift_status = :shift_status WHERE helper_id = :helper_id');
        }
        $query->bindValue(':shift_status', $this->getShiftStatus());
        $query->bindValue(':helper_id', $this->getId());
        return $query->execute();
    }

    // Slaat de locatie op met het huidige uur. Wie uitgeklokt is, deelt geen locatie:
    // dan verandert er niets (bv. een tabblad dat nog openstond).
    public function updateLocation()
    {
        $conn = Db::getConnection();
        $query = $conn->prepare("UPDATE helpers SET current_lat = :current_lat, current_lng = :current_lng, location_updated_at = NOW() WHERE helper_id = :helper_id AND shift_status <> 'offline'");
        $query->bindValue(':current_lat', $this->getCurrentLat());
        $query->bindValue(':current_lng', $this->getCurrentLng());
        $query->bindValue(':helper_id', $this->getId());
        return $query->execute();
    }

    // Haalt de pechverhelper met dit e-mailadres op (voor het aanmelden), of false.
    // Toegevoegd door Algemeen (ALG2, #66).
    public static function getByEmail($email)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM helpers WHERE email = :email');
        $statement->bindValue(':email', $email);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // true als er een pechverhelper met dit e-mailadres is en het wachtwoord klopt (zoals in de les).
    // Zegt bewust niet wat er fout is: zo kan niemand uitzoeken welke e-mailadressen bestaan.
    // Toegevoegd door Algemeen (ALG2, #66).
    public static function canLogin($email, $password)
    {
        $helper = Helper::getByEmail($email);
        if (!$helper) {
            return false;
        }
        return password_verify($password, $helper['password_hash']);
    }

    // Een wachtwoord heeft geen getter: de setter bewaart meteen de hash (bcrypt, cost 12).
    // Toegevoegd door Algemeen (ALG3, #79).
    public function setPassword($password)
    {
        if (strlen($password) < 8) {
            throw new Exception('Kies een wachtwoord van minstens 8 tekens.');
        }
        $options = [
            'cost' => 12,
        ];
        if (strlen($password) > 72) {
            throw new Exception('Kies een wachtwoord van maximaal 72 tekens.');
        }
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT, $options);
        return $this;
    }

    // Slaat het nieuwe wachtwoord op. Het tijdelijke wachtwoord van de admin is daarna niet meer nodig.
    // Roep eerst setId() en setPassword() op. Toegevoegd door Algemeen (ALG3, #79).
    public function updatePassword()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE helpers SET password_hash = :password_hash, must_change_password = 0 WHERE helper_id = :helper_id');
        $statement->bindValue(':password_hash', $this->passwordHash);
        $statement->bindValue(':helper_id', $this->getId());
        return $statement->execute();
    }

    // ---- Toegevoegd door Admin (AD1, #85): de lijst van de pechverhelpers met hun status ----

    // Alle pechverhelpers, met het aantal afgehandelde oproepen (opgelost of garage) en het aantal lopende oproepen
    public static function getAllForAdmin()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT helpers.helper_id, helpers.first_name, helpers.last_name, helpers.employee_number,
                helpers.region, helpers.is_active, helpers.shift_status,
                (SELECT COUNT(*) FROM calls WHERE calls.helper_id = helpers.helper_id AND calls.status IN ('opgelost', 'garage')) AS handled_calls,
                (SELECT COUNT(*) FROM calls WHERE calls.helper_id = helpers.helper_id AND calls.status IN ('toegewezen', 'onderweg', 'bezig')) AS active_calls
            FROM helpers
            ORDER BY helpers.first_name, helpers.last_name");
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Beschikbaarheid voor de badge (A-03): 'op-oproep' met een lopende oproep, anders de shift_status
    // ('beschikbaar', 'pauze' of 'offline'). De code is ook de CSS-klasse van de badge.
    public static function getAvailability($shiftStatus, $activeCalls)
    {
        if ($activeCalls > 0) {
            return 'op-oproep';
        }
        return $shiftStatus;
    }

    public static function getAvailabilityLabel($availability)
    {
        if ($availability === 'op-oproep') {
            return 'Op oproep';
        }
        return Helper::getShiftLabel($availability);
    }

    // ---- Toegevoegd door Admin (AD4, #89): pechverhelpers toevoegen, deactiveren en activeren ----

    public function getEmail()
    {
        return $this->email;
    }

    // Bedrijfs-e-mail: verplicht, geldig, en nog niet in gebruik bij een andere pechverhelper (A06b)
    public function setEmail($email)
    {
        $email = trim($email);
        if (empty($email)) {
            throw new Exception('Vul het bedrijfs-e-mailadres in.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Vul een geldig e-mailadres in, zoals naam@roadly.be.');
        }
        if (Helper::getByEmail($email)) {
            throw new Exception('Dit e-mailadres is al in gebruik. Kies een ander bedrijfs-e-mailadres.');
        }
        if (mb_strlen($email) > 255) {
            throw new Exception('Het e-mailadres mag maximaal 255 tekens hebben.');
        }
        $this->email = $email;
        return $this;
    }

    public function getPhone()
    {
        return $this->phone;
    }

    // "09 123 45 70" wordt "+3291234570", zoals Customer::setPhone()
    public function setPhone($phone)
    {
        $phone = str_replace([' ', '.', '/', '-'], '', $phone);
        if (empty($phone)) {
            throw new Exception('Vul het telefoonnummer in.');
        }
        if (substr($phone, 0, 2) === '00') {
            $phone = '+' . substr($phone, 2);
        } elseif (substr($phone, 0, 1) === '0') {
            $phone = '+32' . substr($phone, 1);
        }
        if (!preg_match('/^\+[0-9]{8,14}$/', $phone)) {
            throw new Exception('Vul een geldig telefoonnummer in, zoals 09 123 45 70.');
        }
        $this->phone = $phone;
        return $this;
    }

    // Het volgende personeelsnummer: V- en het hoogste bestaande nummer + 1, met 4 cijfers (bv. V-0158)
    public static function getNextEmployeeNumber()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare("SELECT CONCAT('V-', LPAD(COALESCE(MAX(CAST(SUBSTRING(employee_number, 3) AS UNSIGNED)), 0) + 1, 4, '0')) AS next_number
            FROM helpers WHERE employee_number LIKE 'V-%'");
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row['next_number'];
    }

    // Slaat een nieuwe pechverhelper op met een personeelsnummer en een tijdelijk wachtwoord dat hij bij de eerste
    // aanmelding moet wijzigen (ALG3). De werkregio blijft leeg: ze staat niet meer op het scherm (X-08).
    // Roep eerst setFirstName(), setLastName(), setEmail(), setPhone(), setSelectedVehicleTypes() en setPassword() op.
    // Geeft het personeelsnummer terug.
    public function save()
    {
        $conn = Db::getConnection();
        $employeeNumber = Helper::getNextEmployeeNumber();

        $statement = $conn->prepare("INSERT INTO helpers (employee_number, first_name, last_name, email, phone, password_hash, must_change_password, region)
            VALUES (:employee_number, :first_name, :last_name, :email, :phone, :password_hash, 1, '')");
        $statement->bindValue(':employee_number', $employeeNumber);
        $statement->bindValue(':first_name', $this->getFirstName());
        $statement->bindValue(':last_name', $this->getLastName());
        $statement->bindValue(':email', $this->getEmail());
        $statement->bindValue(':phone', $this->getPhone());
        $statement->bindValue(':password_hash', $this->passwordHash);
        $statement->execute();

        // De id van de nieuwe rij, nodig voor de voertuigtypes
        $this->setId($conn->lastInsertId());
        foreach ($this->getSelectedVehicleTypes() as $vehicleType) {
            $statement = $conn->prepare('INSERT INTO helper_vehicle_types (helper_id, vehicle_type) VALUES (:helper_id, :vehicle_type)');
            $statement->bindValue(':helper_id', $this->getId());
            $statement->bindValue(':vehicle_type', $vehicleType);
            $statement->execute();
        }
        return $employeeNumber;
    }

    public function getIsActive()
    {
        return $this->isActive;
    }

    // Roep eerst setId() op. Deactiveren kan niet tijdens een lopende oproep (A07b).
    public function setIsActive($isActive)
    {
        if (!$isActive && Helper::hasActiveCall($this->getId())) {
            throw new Exception('Deze pechverhelper heeft nog een lopende oproep. Deactiveer hem nadat die oproep is afgesloten.');
        }
        $this->isActive = $isActive;
        return $this;
    }

    // Slaat is_active op. Een gedeactiveerde pechverhelper wordt meteen uitgeklokt: zo krijgt hij geen voorstellen meer.
    public function updateIsActive()
    {
        $conn = Db::getConnection();
        if ($this->getIsActive()) {
            $statement = $conn->prepare('UPDATE helpers SET is_active = 1 WHERE helper_id = :helper_id');
        } else {
            $statement = $conn->prepare("UPDATE helpers SET is_active = 0, shift_status = 'offline', current_lat = NULL, current_lng = NULL, location_updated_at = NULL WHERE helper_id = :helper_id");
        }
        $statement->bindValue(':helper_id', $this->getId());
        return $statement->execute();
    }

    // De laatste locatie van de pechverhelper voor de kaart, of lege tekst als die er (nog) niet is (ALG6 #64).
    // $helper is een rij uit getById().
    public static function getMapLocation($helper)
    {
        if ($helper['current_lat'] !== null && $helper['current_lng'] !== null) {
            return ['lat' => $helper['current_lat'], 'lng' => $helper['current_lng']];
        }
        return ['lat' => '', 'lng' => ''];
    }

    // ---- Toegevoegd door Admin (#96): de status van een pechverhelper live op admin/pechverhelpers.php ----

    // Label en badge van de status in de lijst van de admin. $row is een rij uit getAllForAdmin().
    // Een gedeactiveerd account toont "Gedeactiveerd" in plaats van beschikbaar, pauze, op oproep of offline.
    public static function getAdminStatus($row)
    {
        if ($row['is_active'] != 1) {
            return ['label' => Helper::getAccountLabel($row['is_active']), 'badge' => Helper::getAccountBadge($row['is_active'])];
        }
        $availability = Helper::getAvailability($row['shift_status'], $row['active_calls']);
        return ['label' => Helper::getAvailabilityLabel($availability), 'badge' => $availability];
    }

    // De status van alle pechverhelpers, voor admin/nu-actief.php (AJAX)
    public static function getStatusListForAdmin()
    {
        $list = [];
        foreach (Helper::getAllForAdmin() as $row) {
            $status = Helper::getAdminStatus($row);
            $list[] = ['helperId' => $row['helper_id'], 'status' => $status['label'], 'badge' => $status['badge']];
        }
        return $list;
    }
}
