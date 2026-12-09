<?php
require_once __DIR__ . '/../Db.php';

class Helper {

    // Geeft het profiel van één pechverhelper terug, of null als hij niet bestaat
    public function getProfile($helperId) {
        $conn = Db::getConnection();

        $statement = $conn->prepare(
            'SELECT employee_number, first_name, last_name, email, phone, region, is_active
             FROM helpers
             WHERE helper_id = :helper_id'
        );
        $statement->bindValue(':helper_id', $helperId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        // Geen rij gevonden: deze pechverhelper bestaat niet
        if ($row === false) {
            return null;
        }

        // Een personeelsnummer is niet verplicht in de database
        $employeeNumber = $row['employee_number'];
        if ($employeeNumber === null) {
            $employeeNumber = '-';
        }

        // Dezelfde sleutels als de nepdata in pechverhelper/profiel.php
        $profile = [
            'name' => $row['first_name'] . ' ' . $row['last_name'],
            'account' => $this->getAccountLabel($row['is_active']),
            'accountBadge' => $this->getAccountBadge($row['is_active']),
            'details' => [
                'Personeelsnummer' => $employeeNumber,
                'Bedrijfs-e-mail' => $row['email'],
                'Bedrijfstelefoon' => $row['phone'],
                'Werkregio' => $row['region'],
            ],
            'vehicleTypes' => $this->getVehicleTypes($helperId),
        ];

        return $profile;
    }

    // Geeft de codes van de voertuigtypes die de pechverhelper kan vervoeren
    private function getVehicleTypes($helperId) {
        $conn = Db::getConnection();

        $statement = $conn->prepare(
            'SELECT vehicle_type
             FROM helper_vehicle_types
             WHERE helper_id = :helper_id
             ORDER BY vehicle_type'
        );
        $statement->bindValue(':helper_id', $helperId, PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $vehicleTypes = [];
        foreach ($rows as $row) {
            $vehicleTypes[] = $row['vehicle_type'];
        }

        return $vehicleTypes;
    }

    // Zet is_active om naar de tekst op de badge
    private function getAccountLabel($isActive) {
        if ($isActive == 1) {
            return 'Actief';
        }
        return 'Gedeactiveerd';
    }

    // Zet is_active om naar de CSS-klasse van de badge (badge--actief of badge--gedeactiveerd)
    private function getAccountBadge($isActive) {
        if ($isActive == 1) {
            return 'actief';
        }
        return 'gedeactiveerd';
    }
}
