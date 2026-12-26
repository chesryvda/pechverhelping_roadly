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

    // Shiftstatus zoals helpers.shift_status => tekst op de badge
    public static function getShiftLabel($shiftStatus)
    {
        $labels = [
            'beschikbaar' => 'Beschikbaar',
            'pauze' => 'Pauze',
            'offline' => 'Uitgeklokt',
        ];
        return $labels[$shiftStatus];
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
}
